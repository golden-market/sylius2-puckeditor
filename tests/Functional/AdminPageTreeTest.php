<?php

declare(strict_types=1);

namespace Tests\GoldenMarket\SyliusPuckEditorPlugin\Functional;

use Doctrine\ORM\EntityManagerInterface;
use GoldenMarket\SyliusPuckEditorPlugin\Entity\Page;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Drives the admin screens. Needs a migrated test database and built assets (see README). */
final class AdminPageTreeTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->client->disableReboot();
        $entityManager = $this->entityManager();
        $entityManager->createQuery('DELETE FROM ' . Page::class)->execute();

        $admin = self::getContainer()->get('sylius.repository.admin_user')->findOneBy(['email' => 'puck@example.com']);
        if (null === $admin) {
            $admin = self::getContainer()->get('sylius.factory.admin_user')->createNew();
            $admin->setEmail('puck@example.com');
            $admin->setUsername('puck');
            $admin->setPlainPassword(bin2hex(random_bytes(12)));
            $admin->setEnabled(true);
            $admin->setLocaleCode('en_US');
            $entityManager->persist($admin);
            $entityManager->flush();
        }
        $this->client->loginUser($admin, 'admin');
        $this->ensureShopBasics();
    }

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

    /** The admin forms need a locale and a channel. */
    private function ensureShopBasics(): void
    {
        $entityManager = $this->entityManager();
        if (null !== self::getContainer()->get('sylius.repository.channel')->findOneBy(['code' => 'PUCK'])) {
            return;
        }

        $locale = self::getContainer()->get('sylius.factory.locale')->createNew();
        $locale->setCode('en_US');
        $currency = self::getContainer()->get('sylius.factory.currency')->createNew();
        $currency->setCode('EUR');
        $channel = self::getContainer()->get('sylius.factory.channel')->createNew();
        $channel->setCode('PUCK');
        $channel->setName('Puck');
        $channel->setDefaultLocale($locale);
        $channel->addLocale($locale);
        $channel->setBaseCurrency($currency);
        $channel->addCurrency($currency);
        $channel->setTaxCalculationStrategy('order_items_based');
        $entityManager->persist($locale);
        $entityManager->persist($currency);
        $entityManager->persist($channel);
        $entityManager->flush();
    }

    private function create(string $code, ?int $parent): int
    {
        $crawler = $this->client->request('GET', '/admin/puck-pages/new');
        self::assertResponseIsSuccessful();
        $form = $crawler->filter('form[name="golden_market_puck_page"]')->form();
        $form['golden_market_puck_page[code]'] = $code;
        $form['golden_market_puck_page[parent]'] = (string) $parent;
        $form['golden_market_puck_page[position]'] = (string) (null === $parent ? 0 : \count($this->pages()));
        $form['golden_market_puck_page[translations][en_US][name]'] = $code;
        $form['golden_market_puck_page[translations][en_US][slug]'] = $code;
        $this->client->submit($form);
        self::assertResponseRedirects();

        return (int) $this->page($code)->getId();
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

    private function page(string $code): Page
    {
        $page = $this->entityManager()->getRepository(Page::class)->findOneBy(['code' => $code]);
        self::assertInstanceOf(Page::class, $page);

        return $page;
    }

    /** @return list<Page> */
    private function pages(): array
    {
        return $this->entityManager()->getRepository(Page::class)->findAll();
    }

    private function entityManager(): EntityManagerInterface
    {
        return self::getContainer()->get('doctrine.orm.entity_manager');
    }
}
