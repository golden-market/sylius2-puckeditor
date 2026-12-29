<?php

declare(strict_types=1);

namespace Tests\GoldenMarket\SyliusPuckEditorPlugin\Functional;

use Sylius\Component\Core\Model\ProductInterface;

/** The blocks showing products and categories, against real Sylius entities. */
final class CatalogBlocksTest extends AbstractAdminTestCase
{
    private string $blockUrl;

    private string $searchUrl;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureCatalog();

        $id = $this->create('catalog', null);
        $editor = $this->client->request('GET', sprintf('/admin/puck-pages/%d/content/en_US', $id));
        $options = json_decode((string) $editor->filter('#puck-editor')->attr('data-options'), true, 512, \JSON_THROW_ON_ERROR);
        [$this->blockUrl, $this->searchUrl, $this->token] = [$options['blockUrl'], $options['searchUrl'], $options['csrfToken']];
    }

    public function testProductsAreShownByChoiceCategoryOrDate(): void
    {
        foreach ([
            ['source' => 'manual', 'products' => ['PUCK_HAT']],
            ['source' => 'category', 'category' => 'PUCK_HATS'],
            ['source' => 'latest', 'count' => 24, 'display' => 'carousel'],
        ] as $props) {
            $block = $this->block('ProductGrid', $props + ['title' => 'Picks']);
            self::assertStringContainsString('Puck hat', $block['html'], json_encode($props, \JSON_THROW_ON_ERROR));
            self::assertStringContainsString('/products/puck-hat', $block['html']);
            self::assertStringNotContainsString('Hidden hat', $block['html']);
            self::assertStringNotContainsString('Empty hat', $block['html']);
            self::assertStringContainsString('12.34', $block['html'], 'The price is shown.');
        }
    }

    public function testDisabledProductsAreLeftOutAndReported(): void
    {
        $block = $this->block('ProductGrid', ['source' => 'manual', 'products' => ['PUCK_HIDDEN', 'PUCK_NOPE', 'PUCK_EMPTY']]);

        self::assertStringNotContainsString('Hidden hat', $block['html']);
        self::assertSame(['PUCK_HIDDEN', 'PUCK_NOPE', 'PUCK_EMPTY'], $block['unavailable']);
    }

    public function testSoldOutProductsAreLeftOutAndReported(): void
    {
        $variant = self::getContainer()->get('sylius.repository.product_variant')->findOneBy(['code' => 'PUCK_CAP_V']);
        $variant->setTracked(true);
        $variant->setOnHand(0);
        $this->entityManager()->flush();

        try {
            foreach ([['source' => 'manual', 'products' => ['PUCK_HAT', 'PUCK_CAP']], ['source' => 'category', 'category' => 'PUCK_HATS'], ['source' => 'latest', 'count' => 24]] as $props) {
                $html = $this->block('ProductGrid', $props)['html'];
                self::assertStringContainsString('Puck hat', $html);
                self::assertStringNotContainsString('Puck cap', $html);
            }
            self::assertSame(['PUCK_CAP'], $this->block('ProductGrid', ['source' => 'manual', 'products' => ['PUCK_CAP']])['unavailable']);
        } finally {
            // Read again: the requests above may have detached the first object.
            $variant = self::getContainer()->get('sylius.repository.product_variant')->findOneBy(['code' => 'PUCK_CAP_V']);
            $variant->setTracked(false);
            $this->entityManager()->flush();
        }
    }

    public function testTheOtherCatalogBlocks(): void
    {
        self::assertStringContainsString('12.34', $this->block('FeaturedProduct', ['product' => 'PUCK_HAT'])['html']);
        self::assertStringContainsString('Puck hats', $this->block('CategoryTiles', ['categories' => ['PUCK_HATS']])['html']);
        $comparison = $this->block('Comparison', ['products' => ['PUCK_HAT', 'PUCK_CAP']])['html'];
        self::assertStringContainsString('Puck hat', $comparison);
        self::assertStringContainsString('Puck cap', $comparison);
        $shoppable = $this->block('ShoppableImage', ['src' => '/a.jpg', 'points' => [['product' => 'PUCK_HAT', 'x' => 150, 'y' => 20]]])['html'];
        self::assertStringContainsString('left:100%;top:20%', $shoppable);
    }

    public function testTheProductTableKeepsOnlyWhatTheShopShows(): void
    {
        $block = $this->block('ProductTable', ['productLabel' => 'Perfume', 'columns' => [['label' => 'Notes']], 'rows' => [
            ['product' => 'PUCK_HAT', 'cells' => [['text' => 'Felt']]],
            ['product' => 'PUCK_HIDDEN', 'label' => 'Never shown', 'cells' => [['text' => 'Secret']]],
            ['product' => '', 'label' => 'Not sold here', 'cells' => [['text' => '<b>Wool</b>']]],
        ]]);

        self::assertStringContainsString('/products/puck-hat', $block['html']);
        self::assertStringContainsString('data-label="Notes"', $block['html']);
        self::assertStringContainsString('Not sold here', $block['html']);
        self::assertStringContainsString('&lt;b&gt;Wool', $block['html']);
        self::assertStringNotContainsString('Secret', $block['html']);
        self::assertStringNotContainsString('Never shown', $block['html']);
        self::assertSame(['PUCK_HIDDEN'], $block['unavailable']);
    }

    public function testSearch(): void
    {
        foreach (['product' => ['hat', 'PUCK_HAT'], 'category' => ['hats', 'PUCK_HATS'], 'page' => ['catalog', 'catalog']] as $type => [$term, $code]) {
            $this->client->request('GET', $this->searchUrl, ['type' => $type, 'q' => $term]);
            self::assertResponseIsSuccessful();
            $results = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR)['results'];
            self::assertContains($code, array_column($results, 'code'), $type);
            self::assertStringStartsWith('/', $results[0]['url']);
        }
    }

    public function testABlockNeedsTheToken(): void
    {
        $this->client->request('POST', $this->blockUrl, [], [], ['HTTP_X_CSRF_TOKEN' => 'wrong'], '{}');
        self::assertResponseStatusCodeSame(403);
    }

    /**
     * @param array<string, mixed> $props
     *
     * @return array{html: string, unavailable: list<string>}
     */
    private function block(string $type, array $props): array
    {
        $this->client->request('POST', $this->blockUrl, [], [], ['HTTP_X_CSRF_TOKEN' => $this->token], json_encode(['type' => $type, 'props' => $props], \JSON_THROW_ON_ERROR));
        self::assertResponseIsSuccessful();

        return json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
    }

    private function ensureCatalog(): void
    {
        $container = self::getContainer();
        if (null !== $container->get('sylius.repository.product')->findOneBy(['code' => 'PUCK_HAT'])) {
            return;
        }
        $entityManager = $this->entityManager();
        $channel = $container->get('sylius.repository.channel')->findOneBy(['code' => 'PUCK']);

        $taxon = $container->get('sylius.factory.taxon')->createNew();
        $taxon->setCode('PUCK_HATS');
        $taxon->setCurrentLocale('en_US');
        $taxon->setFallbackLocale('en_US');
        $taxon->setName('Puck hats');
        $taxon->setSlug('puck-hats');
        $entityManager->persist($taxon);

        foreach (['PUCK_HAT' => ['Puck hat', true], 'PUCK_CAP' => ['Puck cap', true], 'PUCK_HIDDEN' => ['Hidden hat', false]] as $code => [$name, $enabled]) {
            /** @var ProductInterface $product */
            $product = $container->get('sylius.factory.product')->createNew();
            $product->setCode($code);
            $product->setCurrentLocale('en_US');
            $product->setFallbackLocale('en_US');
            $product->setName($name);
            $product->setSlug(str_replace(' ', '-', strtolower($name)));
            $product->setEnabled($enabled);
            $product->addChannel($channel);
            $productTaxon = $container->get('sylius.factory.product_taxon')->createNew();
            $productTaxon->setTaxon($taxon);
            $productTaxon->setProduct($product);
            $product->addProductTaxon($productTaxon);

            $variant = $container->get('sylius.factory.product_variant')->createNew();
            $variant->setCode($code . '_V');
            $variant->setCurrentLocale('en_US');
            $variant->setFallbackLocale('en_US');
            $variant->setName($name);
            $pricing = $container->get('sylius.factory.channel_pricing')->createNew();
            $pricing->setChannelCode('PUCK');
            $pricing->setPrice(1234);
            $variant->addChannelPricing($pricing);
            $product->addVariant($variant);
            $entityManager->persist($product);
        }
        // Enabled, but with nothing to sell.
        $empty = $container->get('sylius.factory.product')->createNew();
        $empty->setCode('PUCK_EMPTY');
        $empty->setCurrentLocale('en_US');
        $empty->setFallbackLocale('en_US');
        $empty->setName('Empty hat');
        $empty->setSlug('empty-hat');
        $empty->addChannel($channel);
        $entityManager->persist($empty);
        $entityManager->flush();
    }
}
