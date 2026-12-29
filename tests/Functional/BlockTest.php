<?php

declare(strict_types=1);

namespace Tests\GoldenMarket\SyliusPuckEditorPlugin\Functional;

use GoldenMarket\SyliusPuckEditorPlugin\Entity\Block;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Twig\Environment;

final class BlockTest extends AbstractAdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->entityManager()->createQuery('DELETE FROM ' . Block::class)->execute();
    }

    public function testABlockIsWrittenInTheAdminAndShownByItsCode(): void
    {
        $id = $this->createBlock('banner');
        $url = sprintf('/admin/puck-blocks/%d/content/en_US', $id);
        self::assertSame($url, $this->client->request('GET', sprintf('/admin/puck-blocks/%d/edit', $id))->filter('[data-test-puck-editor="en_US"]')->attr('href'));

        $options = $this->options($this->client->request('GET', $url));
        self::assertNull($options['revisionsUrl']);
        self::assertArrayNotHasKey('banner', (array) $options['sharedBlocks'], 'A block is not offered inside itself.');

        $this->send($options['saveUrl'], $options, 0, self::text('<p>Draft</p>'));
        self::assertResponseIsSuccessful();
        self::assertSame('', $this->shown('banner'), 'A draft is not shown.');

        $this->send($options['publishUrl'], $options, 1, self::text('<p>Free from {amount}</p>'));
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Free from {amount}', $this->shown('banner'));
        self::assertStringContainsString('Free from 49 &lt;€', $this->shown('banner', ['amount' => '49 <€']));
        self::assertSame('', $this->shown('banner', ['amount' => null]), 'Nothing to announce.');
        self::assertStringContainsString('Free from {amount}', $this->shown('banner', ['other' => null]));

        $this->send($options['saveUrl'], $options, 0, self::text('<p>Too late</p>'));
        self::assertResponseStatusCodeSame(409);

        $this->client->request('POST', $options['previewUrl'], ['_token' => $options['csrfToken'], 'content' => self::text('<p>Preview me</p>')]);
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Preview me', (string) $this->client->getResponse()->getContent());

        $block = $this->byCode('banner');
        $block->disable();
        $this->entityManager()->flush();
        self::assertSame('', $this->shown('banner'));
        self::assertSame('', $this->shown('unknown'));
    }

    public function testABlockHoldingItselfDoesNotLoop(): void
    {
        $id = $this->createBlock('loop');
        $options = $this->options($this->client->request('GET', sprintf('/admin/puck-blocks/%d/content/en_US', $id)));
        $this->send($options['publishUrl'], $options, 0, (string) json_encode(['content' => [
            ['type' => 'TextBlock', 'props' => ['content' => '<p>Once</p>']],
            ['type' => 'SharedBlock', 'props' => ['block' => 'loop']],
        ]]));

        self::assertSame(1, substr_count($this->shown('loop'), 'Once'));
    }

    public function testWritingIsProtected(): void
    {
        $url = sprintf('/admin/puck-blocks/%d/content/en_US', $this->createBlock('banner'));

        $this->client->request('POST', $url, [], [], ['HTTP_X_CSRF_TOKEN' => 'wrong'], '{"content":[]}');
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', str_replace('en_US', 'xx_XX', $url));
        self::assertResponseStatusCodeSame(404);

        $this->client->restart();
        $this->client->request('GET', $url);
        self::assertResponseRedirects();
    }

    private function createBlock(string $code): int
    {
        $crawler = $this->client->request('GET', '/admin/puck-blocks/new');
        self::assertResponseIsSuccessful();
        $form = $crawler->filter('form[name="golden_market_puck_block"]')->form();
        $form['golden_market_puck_block[code]'] = $code;
        $form['golden_market_puck_block[name]'] = $code;
        $form['golden_market_puck_block[channels][0]']->tick();
        $this->client->submit($form);
        self::assertResponseRedirects();

        return (int) $this->byCode($code)->getId();
    }

    private function byCode(string $code): Block
    {
        $block = $this->entityManager()->getRepository(Block::class)->findOneBy(['code' => $code]);
        self::assertInstanceOf(Block::class, $block);

        return $block;
    }

    /** @param array<string, string|null> $values */
    private function shown(string $code, array $values = []): string
    {
        $this->entityManager()->clear();
        /** @var RequestStack $requests */
        $requests = self::getContainer()->get('request_stack');
        $request = Request::create('/');
        $request->setSession(new Session(new MockArraySessionStorage()));
        $requests->push($request);
        /** @var Environment $twig */
        $twig = self::getContainer()->get('twig');

        try {
            return $twig->createTemplate('{{ puck_block(code, values) }}')->render(['code' => $code, 'values' => $values]);
        } finally {
            $requests->pop();
        }
    }

    private static function text(string $html): string
    {
        return (string) json_encode(['content' => [['type' => 'TextBlock', 'props' => ['content' => $html]]]]);
    }

    /** @return array<string, mixed> */
    private function options(Crawler $crawler): array
    {
        return json_decode((string) $crawler->filter('#puck-editor')->attr('data-options'), true, 512, \JSON_THROW_ON_ERROR);
    }

    /** @param array<string, mixed> $options */
    private function send(string $url, array $options, int $version, string $json): void
    {
        $this->client->request('POST', $url, [], [], ['HTTP_X_CSRF_TOKEN' => $options['csrfToken'], 'HTTP_X_DRAFT_VERSION' => (string) $version], $json);
    }
}
