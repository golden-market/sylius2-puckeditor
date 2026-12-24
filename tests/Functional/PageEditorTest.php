<?php

declare(strict_types=1);

namespace Tests\GoldenMarket\SyliusPuckEditorPlugin\Functional;

use Symfony\Component\DomCrawler\Crawler;

final class PageEditorTest extends AbstractAdminTestCase
{
    public function testContentIsEditedPreviewedSavedAndShownInTheShop(): void
    {
        $id = $this->create('about', null);
        $url = sprintf('/admin/puck-pages/%d/content/en_US', $id);

        // The page form leads to the editor.
        $crawler = $this->client->request('GET', sprintf('/admin/puck-pages/%d/edit', $id));
        self::assertSame($url, $crawler->filter('[data-test-puck-editor="en_US"]')->attr('href'));

        $options = $this->options($this->client->request('GET', $url));
        $json = self::title('Saved title');

        // Preview renders the unsaved content.
        $this->client->request('POST', $options['previewUrl'], ['_token' => $options['csrfToken'], 'content' => $json]);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('h1', 'Saved title');
        self::assertNull($this->page('about')->getTranslation('en_US')->getContent());

        $this->post($options['publishUrl'], $options, 0, $json);
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/pages/about');
        self::assertResponseStatusCodeSame(404, 'A page published in no channel is not shown.');

        $this->publish('about', true);
        $this->client->request('GET', '/pages/about');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('h1', 'Saved title');

        $this->publish('about', false);
        $this->client->request('GET', '/pages/about');
        self::assertResponseStatusCodeSame(404);
    }

    public function testSavingIsProtected(): void
    {
        $url = sprintf('/admin/puck-pages/%d/content/en_US', $this->create('about', null));

        $this->client->request('POST', $url, [], [], ['HTTP_X_CSRF_TOKEN' => 'wrong'], '{"content":[]}');
        self::assertResponseStatusCodeSame(403);

        $token = $this->options($this->client->request('GET', $url))['csrfToken'];
        foreach (['not json', '{"content":{"a":1}}', '{"content":[{"type":"Heading"}]}'] as $invalid) {
            $this->client->request('POST', $url, [], [], ['HTTP_X_CSRF_TOKEN' => $token], $invalid);
            self::assertResponseStatusCodeSame(400, $invalid);
        }

        $this->client->request('GET', str_replace('en_US', 'xx_XX', $url));
        self::assertResponseStatusCodeSame(404);

        $this->client->restart();
        $this->client->request('GET', $url);
        self::assertResponseRedirects();
    }

    public function testADraftDoesNotChangeTheShopUntilItIsPublished(): void
    {
        $url = sprintf('/admin/puck-pages/%d/content/en_US', $this->create('about', null));
        $this->publish('about', true);
        $options = $this->options($this->client->request('GET', $url));

        $this->post($options['publishUrl'], $options, 0, self::title('First'));
        $this->post($options['saveUrl'], $options, 1, self::title('Second'));
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/pages/about');
        self::assertSelectorTextSame('h1', 'First');
        // The editor opens on the draft.
        $editor = $this->client->request('GET', $url);
        self::assertStringContainsString('Second', $editor->filter('#puck-data')->text());
        self::assertSame(2, $this->options($editor)['version']);

        // A save from an older version is refused and changes nothing.
        $this->post($options['saveUrl'], $options, 1, self::title('Too late'));
        self::assertResponseStatusCodeSame(409);

        $this->post($options['publishUrl'], $options, 2, self::title('Second'));
        $this->client->request('GET', '/pages/about');
        self::assertSelectorTextSame('h1', 'Second');

        $this->client->request('GET', $options['revisionsUrl']);
        $revisions = $this->json()['revisions'];
        self::assertCount(2, $revisions);
        $this->client->request('GET', $options['revisionsUrl'], ['revision' => $revisions[1]['id']]);
        self::assertSame('First', $this->json()['content']['content'][0]['props']['text']);
    }

    /** @return array<string, mixed> */
    private function json(): array
    {
        self::assertResponseIsSuccessful();

        return json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
    }

    private static function title(string $text): string
    {
        return json_encode(['content' => [['type' => 'Heading', 'props' => ['id' => 'Heading-1', 'text' => $text, 'level' => 'h1']]], 'root' => ['props' => []]], \JSON_THROW_ON_ERROR);
    }

    /** @param array<string, mixed> $options */
    private function post(string $url, array $options, int $version, string $json): void
    {
        $this->client->request('POST', $url, [], [], ['HTTP_X_CSRF_TOKEN' => $options['csrfToken'], 'HTTP_X_DRAFT_VERSION' => (string) $version], $json);
    }

    /** @return array<string, mixed> */
    private function options(Crawler $editor): array
    {
        self::assertResponseIsSuccessful();

        return json_decode((string) $editor->filter('#puck-editor')->attr('data-options'), true, 512, \JSON_THROW_ON_ERROR);
    }

    private function publish(string $code, bool $enabled): void
    {
        $page = $this->page($code);
        $page->setEnabled($enabled);
        $channel = self::getContainer()->get('sylius.repository.channel')->findOneBy(['code' => 'PUCK']);
        if (!$page->getChannels()->contains($channel)) {
            $page->addChannel($channel);
        }
        $this->entityManager()->flush();
    }
}
