<?php

declare(strict_types=1);

namespace Tests\GoldenMarket\SyliusPuckEditorPlugin\Functional;

use GoldenMarket\SyliusPuckEditorPlugin\Media\Thumbnailer;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/** Thumbnails and alternative texts, on the "uploads" directory of the test configuration. */
final class MediaDetailsTest extends AbstractAdminTestCase
{
    private string $uploads;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->uploads = self::$kernel?->getProjectDir() . '/public/media/puck-test';
        (new Filesystem())->remove([$this->uploads, $this->documents()]);
        (new Filesystem())->mkdir($this->uploads);
        $image = imagecreatetruecolor(1200, 600);
        imagepng($image, $this->uploads . '/wide.png');

        $id = $this->create('media-details', null);
        $editor = $this->client->request('GET', sprintf('/admin/puck-pages/%d/content/en_US', $id));
        $this->token = json_decode((string) $editor->filter('#puck-editor')->attr('data-options'), true, 512, \JSON_THROW_ON_ERROR)['mediaToken'];
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove([$this->uploads, $this->documents()]);
        parent::tearDown();
    }

    public function testAThumbnailIsMadeAndKept(): void
    {
        $this->client->request('GET', '/admin/puck-media/thumbnail', ['directory' => 'uploads', 'path' => 'wide.png']);
        self::assertResponseIsSuccessful();
        $response = $this->client->getResponse();
        self::assertInstanceOf(BinaryFileResponse::class, $response);
        self::assertSame('image/webp', $response->getFile()->getMimeType());
        $size = getimagesize($response->getFile()->getPathname());
        self::assertIsArray($size);
        self::assertSame([Thumbnailer::SIZE, Thumbnailer::SIZE / 2], [$size[0], $size[1]]);
    }

    public function testNoThumbnailOfAnythingElse(): void
    {
        foreach (['../../index.php', 'missing.png', '.hidden.png', 'sub/../../wide.png'] as $path) {
            $this->client->request('GET', '/admin/puck-media/thumbnail', ['directory' => 'uploads', 'path' => $path]);
            self::assertResponseStatusCodeSame(404, $path);
        }
    }

    public function testAnAlternativeTextIsKeptByLanguage(): void
    {
        $this->save('  A wide banner  ', 'en_US');
        self::assertResponseIsSuccessful();
        $this->save('Une large bannière', 'fr_FR');

        self::assertSame('A wide banner', $this->alt('en_US'));
        self::assertSame('Une large bannière', $this->alt('fr_FR'));

        $this->save('A banner', 'en_US');
        self::assertSame('A banner', $this->alt('en_US'));

        $this->save('', 'en_US');
        self::assertSame('', $this->alt('en_US'));
    }

    public function testSavingNeedsTheToken(): void
    {
        $this->client->request('POST', '/admin/puck-media/alt', ['directory' => 'uploads', 'path' => 'wide.png', 'locale' => 'en_US', 'alt' => 'x']);
        self::assertResponseStatusCodeSame(403);
    }

    public function testADocumentIsUploadedAndListedApartFromImages(): void
    {
        $response = $this->upload('documents', 'Fiche Produit.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
        self::assertResponseIsSuccessful();
        self::assertSame('/media/puck-doc-test/fiche-produit.pdf', $response['file']['url']);

        $this->client->request('GET', '/admin/puck-media', ['type' => 'documents']);
        $listing = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame(['documents'], array_column($listing['directories'], 'key'));
        self::assertSame(['fiche-produit.pdf'], array_column($listing['files'], 'name'));

        $this->client->request('GET', '/admin/puck-media');
        $images = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertNotContains('documents', array_column($images['directories'], 'key'));

        $this->client->request('GET', '/admin/puck-media/thumbnail', ['directory' => 'documents', 'path' => 'fiche-produit.pdf']);
        self::assertResponseStatusCodeSame(404);
    }

    public function testEachDirectoryOnlyTakesItsOwnKind(): void
    {
        foreach (['page.pdf' => '<!DOCTYPE html><html><script>alert(1)</script></html>', 'script.php' => '<?php phpinfo();', 'image.pdf' => (string) file_get_contents($this->uploads . '/wide.png')] as $name => $content) {
            $this->upload('documents', $name, $content);
            self::assertResponseStatusCodeSame(400, $name);
        }

        $this->upload('uploads', 'photo.png', "%PDF-1.4\n%%EOF\n");
        self::assertResponseStatusCodeSame(400);
    }

    private function documents(): string
    {
        return self::$kernel?->getProjectDir() . '/public/media/puck-doc-test';
    }

    /** @return array<string, mixed> */
    private function upload(string $directory, string $name, string $content): array
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'puck');
        file_put_contents($file, $content);
        $this->client->request('POST', '/admin/puck-media', ['directory' => $directory], ['file' => new UploadedFile($file, $name, null, null, true)], ['HTTP_X_CSRF_TOKEN' => $this->token]);

        return json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
    }

    private function save(string $alt, string $locale): void
    {
        $this->client->request('POST', '/admin/puck-media/alt', ['directory' => 'uploads', 'path' => 'wide.png', 'locale' => $locale, 'alt' => $alt], [], ['HTTP_X_CSRF_TOKEN' => $this->token]);
    }

    private function alt(string $locale): string
    {
        $this->client->request('GET', '/admin/puck-media', ['directory' => 'uploads', 'locale' => $locale]);

        return json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR)['files'][0]['alt'];
    }
}
