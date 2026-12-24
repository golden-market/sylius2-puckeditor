<?php

declare(strict_types=1);

namespace Tests\GoldenMarket\SyliusPuckEditorPlugin\Functional;

use Doctrine\ORM\EntityManagerInterface;
use GoldenMarket\SyliusPuckEditorPlugin\Entity\Page;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Drives the screens. Needs a migrated test database and built assets (see README). */
abstract class AbstractAdminTestCase extends WebTestCase
{
    protected KernelBrowser $client;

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

    /** The admin forms need a locale and a channel. */
    protected function ensureShopBasics(): void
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

    protected function create(string $code, ?int $parent): int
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

    protected function page(string $code): Page
    {
        $page = $this->entityManager()->getRepository(Page::class)->findOneBy(['code' => $code]);
        self::assertInstanceOf(Page::class, $page);

        return $page;
    }

    protected function entityManager(): EntityManagerInterface
    {
        return self::getContainer()->get('doctrine.orm.entity_manager');
    }

    /** @return list<Page> */
    protected function pages(): array
    {
        return $this->entityManager()->getRepository(Page::class)->findAll();
    }
}
