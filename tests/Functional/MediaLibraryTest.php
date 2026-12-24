<?php

declare(strict_types=1);

namespace Tests\GoldenMarket\SyliusPuckEditorPlugin\Functional;

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/** The image picker on the two directories of tests/TestApplication/config/config.yaml. */
final class MediaLibraryTest extends AbstractAdminTestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private string $uploads;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->uploads = self::$kernel?->getProjectDir() . '/public/media/puck-test';
        (new Filesystem())->remove($this->uploads);

        // The editor page gives the token.
        $id = $this->create('media', null);
        $editor = $this->client->request('GET', sprintf('/admin/puck-pages/%d/content/en_US', $id));
        $this->token = json_decode((string) $editor->filter('#puck-editor')->attr('data-options'), true, 512, \JSON_THROW_ON_ERROR)['mediaToken'];
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->uploads);
        parent::tearDown();
    }

    public function testAConfiguredDirectoryIsBrowsedAndSearched(): void
    {
        $root = $this->browse(['directory' => 'archive']);
        self::assertSame(['products'], $root['folders'], 'Hidden folders are not shown.');
        self::assertSame(['logo.png'], array_column($root['files'], 'name'), 'Only images are shown.');

        $found = $this->browse(['directory' => 'archive', 'q' => 'SHOE']);
        self::assertEqualsCanonicalizing(['red shoe.png', 'blue-shoe.png'], array_column($found['files'], 'name'));
        self::assertContains('/media/archive/products/red%20shoe.png', array_column($found['files'], 'url'));

        self::assertSame(['blue-shoe.png'], array_column($this->browse(['directory' => 'archive', 'q' => 'Blüe Shoe'])['files'], 'name'), 'Words find a file named like a slug.');
        self::assertSame(2, $this->browse(['directory' => 'archive', 'folder' => 'products'])['total']);
        self::assertSame(0, $this->browse(['directory' => 'archive', 'q' => 'secret'])['total']);
    }

    public function testAFlatDirectoryShowsEveryImageWithoutItsFolders(): void
    {
        $listing = $this->browse(['directory' => 'catalogue']);
        self::assertSame([], $listing['folders']);
        self::assertEqualsCanonicalizing(['logo.png', 'red shoe.png', 'blue-shoe.png'], array_column($listing['files'], 'name'));
    }

    public function testNothingOutsideTheDirectoriesIsReached(): void
    {
        foreach ([
            ['directory' => 'nope'],
            ['directory' => 'archive', 'folder' => '..'],
            ['directory' => 'archive', 'folder' => 'products/../..'],
            ['directory' => 'archive', 'folder' => '.hidden'],
        ] as $query) {
            $this->client->request('GET', '/admin/puck-media', $query);
            self::assertResponseStatusCodeSame(400, json_encode($query, \JSON_THROW_ON_ERROR));
        }

        // A link leading out of the directory is neither listed nor followed.
        (new Filesystem())->mkdir($this->uploads);
        symlink(\dirname(__DIR__) . '/fixtures', $this->uploads . '/escape');
        self::assertSame([], $this->browse(['directory' => 'uploads'])['folders']);
        self::assertSame(0, $this->browse(['directory' => 'uploads', 'q' => 'png'])['total']);
        $this->client->request('GET', '/admin/puck-media', ['directory' => 'uploads', 'folder' => 'escape']);
        self::assertResponseStatusCodeSame(400);
    }

    public function testAnImageIsUploaded(): void
    {
        $first = $this->upload('uploads', 'Photo d’été.PNG', (string) base64_decode(self::PNG, true));
        self::assertResponseIsSuccessful();
        self::assertSame('photo-d-ete.png', $first['file']['name']);
        self::assertSame('/media/puck-test/photo-d-ete.png', $first['file']['url']);
        self::assertFileExists($this->uploads . '/photo-d-ete.png');

        // The same name again does not overwrite, and the extension follows the content, not the name.
        $second = $this->upload('uploads', 'Photo d’été.php', (string) base64_decode(self::PNG, true));
        self::assertSame('photo-d-ete-2.png', $second['file']['name']);
        self::assertSame(2, $this->browse(['directory' => 'uploads'])['total']);
    }

    public function testOnlyImagesGoIntoWritableDirectories(): void
    {
        $png = (string) base64_decode(self::PNG, true);
        foreach ([
            'not_an_image' => ['uploads', 'script.png', '<?php echo 1;'],
            'too_large' => ['uploads', 'big.png', $png . str_repeat('x', 100_000)],
            'read_only' => ['archive', 'a.png', $png],
        ] as $error => [$directory, $name, $content]) {
            self::assertSame(['error' => $error], $this->upload($directory, $name, $content));
            self::assertResponseStatusCodeSame(400);
        }
        self::assertSame(['error' => 'not_an_image'], $this->upload('uploads', 'x.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'));
        self::assertSame(0, $this->browse(['directory' => 'uploads'])['total']);

        $this->upload('uploads', 'a.png', $png, 'wrong');
        self::assertResponseStatusCodeSame(403);

        $this->client->restart();
        $this->client->request('GET', '/admin/puck-media');
        self::assertResponseRedirects();
    }

    /**
     * @param array<string, string> $query
     *
     * @return array<string, mixed>
     */
    private function browse(array $query): array
    {
        $this->client->request('GET', '/admin/puck-media', $query);
        self::assertResponseIsSuccessful();

        return json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
    }

    /** @return array<string, mixed> */
    private function upload(string $directory, string $name, string $content, ?string $token = null): array
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'puck');
        file_put_contents($path, $content);
        $this->client->request(
            'POST',
            '/admin/puck-media',
            ['directory' => $directory],
            ['file' => new UploadedFile($path, $name, null, null, true)],
            ['HTTP_X_CSRF_TOKEN' => $token ?? $this->token],
        );
        @unlink($path);

        return 403 === $this->client->getResponse()->getStatusCode()
            ? []
            : json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
    }
}
