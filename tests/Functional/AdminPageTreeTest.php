<?php

declare(strict_types=1);

namespace Tests\GoldenMarket\SyliusPuckEditorPlugin\Functional;

use GoldenMarket\SyliusPuckEditorPlugin\Entity\Page;

/** Drives the admin screens. Needs a migrated test database and built assets (see README). */
final class AdminPageTreeTest extends AbstractAdminTestCase
{
    public function testPagesAreCreatedOnThreeLevelsAndMoved(): void
    {
        $root = $this->create('root', null);
        $child = $this->create('child', $root);
        $this->create('grandchild', $child);
        $this->create('second', $root);

        $crawler = $this->client->request('GET', '/admin/puck-pages/tree');
        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('li[data-page="root"] li[data-page="child"] li[data-page="grandchild"]'));
        self::assertSame(['child', 'second'], $this->childrenOf('root'));

        // Move "second" above its sibling.
        $this->client->submit($crawler->filter('li[data-page="second"] form[action$="/move/up"]')->form());
        self::assertResponseRedirects('/admin/puck-pages/tree');
        self::assertSame(['second', 'child'], $this->childrenOf('root'));

        // Move "child" (and what it holds) under "second".
        $second = $this->page('second')->getId();
        $this->edit('child', (string) $second);
        $crawler = $this->client->request('GET', '/admin/puck-pages/tree');
        self::assertCount(1, $crawler->filter('li[data-page="second"] li[data-page="child"] li[data-page="grandchild"]'));
    }

    public function testAPageCannotBePlacedUnderItsOwnSubPage(): void
    {
        $root = $this->create('root', null);
        $this->create('child', $root);

        $crawler = $this->client->request('GET', sprintf('/admin/puck-pages/%d/edit', $root));
        $choices = $crawler->filter('#golden_market_puck_page_parent option')->each(static fn ($option): string => $option->attr('value'));

        self::assertSame([''], $choices);
    }

    public function testListAndMoveProtection(): void
    {
        $root = $this->create('root', null);

        $this->client->request('GET', '/admin/puck-pages/');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('table', 'root');

        $this->client->request('POST', sprintf('/admin/puck-pages/%d/move/up', $root), ['_token' => 'wrong']);
        self::assertResponseStatusCodeSame(403);

        $this->client->restart();
        $this->client->request('GET', '/admin/puck-pages/tree');
        self::assertResponseRedirects();
    }

    private function edit(string $code, string $parent): void
    {
        $crawler = $this->client->request('GET', sprintf('/admin/puck-pages/%d/edit', $this->page($code)->getId()));
        $form = $crawler->filter('form[name="golden_market_puck_page"]')->form();
        $form['golden_market_puck_page[parent]'] = $parent;
        $this->client->submit($form);
        self::assertResponseRedirects();
    }

    /** @return list<string> codes, in display order */
    private function childrenOf(string $code): array
    {
        $this->entityManager()->clear();
        $parent = $this->page($code);

        return array_values(array_map(
            static fn (Page $page): string => (string) $page->getCode(),
            $this->entityManager()->getRepository(Page::class)->findBy(['parent' => $parent], ['position' => 'ASC', 'id' => 'ASC']),
        ));
    }
}
