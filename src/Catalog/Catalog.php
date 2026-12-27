<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Catalog;

use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use GoldenMarket\SyliusPuckEditorPlugin\Repository\PageRepository;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Core\Model\ProductInterface;
use Sylius\Component\Core\Model\ProductVariantInterface;
use Sylius\Component\Core\Model\TaxonInterface;
use Sylius\Component\Core\Repository\ProductRepositoryInterface;
use Sylius\Component\Locale\Context\LocaleContextInterface;
use Sylius\Component\Taxonomy\Repository\TaxonRepositoryInterface;
use Symfony\Component\Routing\RouterInterface;

/**
 * What the blocks show from the shop. Blocks store codes, never ids, and only products enabled
 * in the current channel, with an enabled variant in stock, come out.
 */
final class Catalog
{
    public const MAX_PRODUCTS = 24;

    private const SEARCH_RESULTS = 20;

    /**
     * @param ProductRepositoryInterface<ProductInterface> $products
     * @param TaxonRepositoryInterface<TaxonInterface> $taxons
     */
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly TaxonRepositoryInterface $taxons,
        private readonly PageRepository $pages,
        private readonly ChannelContextInterface $channelContext,
        private readonly LocaleContextInterface $localeContext,
        private readonly RouterInterface $router,
    ) {
    }

    /**
     * The products of a ProductGrid: chosen by hand, of a category (sub-categories included), or the newest.
     *
     * @param array<array-key, mixed> $props
     *
     * @return list<ProductInterface>
     */
    public function productsFor(array $props): array
    {
        $count = max(1, min(self::MAX_PRODUCTS, (int) (\is_scalar($props['count'] ?? null) ? $props['count'] : 4)));
        $source = $props['source'] ?? 'latest';
        $locale = $this->localeContext->getLocaleCode();

        if ('manual' === $source) {
            return $this->products($props['products'] ?? []);
        }

        if ('category' === $source) {
            $taxon = $this->taxon($props['category'] ?? null);
            if (null === $taxon) {
                return [];
            }
            $builder = $this->products->createShopListQueryBuilder($this->channel(), $taxon, $locale, [], true);
        } else {
            $repository = $this->products;
            \assert($repository instanceof EntityRepository);
            $builder = $repository->createQueryBuilder('o')
                ->addSelect('translation')
                ->innerJoin('o.translations', 'translation', 'WITH', 'translation.locale = :locale')
                ->andWhere(':channel MEMBER OF o.channels')
                ->andWhere('o.enabled = true')
                ->orderBy('o.createdAt', 'DESC')
                ->setParameter('channel', $this->channel())
                ->setParameter('locale', $locale);
        }
        // Asked from the database, so that a block is filled even when the newest are sold out.
        $query = $this->inStock($builder)->setMaxResults($count)->getQuery();
        /** @var list<ProductInterface> $found */
        $found = array_values(iterator_to_array(new Paginator($query)));

        return array_map($this->localise(...), array_values(array_filter($found, self::sellable(...))));
    }

    /** @return list<ProductInterface> in the order of the codes; unavailable ones are left out */
    public function products(mixed $codes): array
    {
        $found = [];
        foreach ($this->codes($codes) as $code) {
            $product = $this->findProduct($code);
            if (null !== $product) {
                $found[] = $this->localise($product);
            }
        }

        return $found;
    }

    /** @return list<TaxonInterface> enabled categories, in the order of the codes */
    public function taxons(mixed $codes): array
    {
        $found = [];
        foreach ($this->codes($codes) as $code) {
            $taxon = $this->taxon($code);
            if (null !== $taxon) {
                $found[] = $taxon;
            }
        }

        return $found;
    }

    /**
     * The codes a block refers to that the shop will not show.
     *
     * @param array<array-key, mixed> $props
     *
     * @return list<string>
     */
    public function unavailable(array $props): array
    {
        $products = array_merge($this->codes($props['products'] ?? []), $this->codes([$props['product'] ?? null]));
        foreach (\is_array($props['points'] ?? null) ? $props['points'] : [] as $point) {
            $products = array_merge($products, $this->codes([\is_array($point) ? $point['product'] ?? null : null]));
        }
        foreach (\is_array($props['rows'] ?? null) ? $props['rows'] : [] as $row) {
            $products = array_merge($products, $this->codes([\is_array($row) ? $row['product'] ?? null : null]));
        }
        $taxons = array_merge($this->codes($props['categories'] ?? []), $this->codes([$props['category'] ?? null]));

        return array_values(array_merge(
            array_filter($products, fn (string $code): bool => null === $this->findProduct($code)),
            array_filter($taxons, fn (string $code): bool => null === $this->taxon($code)),
        ));
    }

    /**
     * For the pickers of the editor.
     *
     * @return list<array{code: string, label: string, url: string}>
     */
    public function search(string $type, string $term): array
    {
        $locale = $this->localeContext->getLocaleCode();
        $like = '%' . addcslashes(trim($term), '%_') . '%';
        $repository = match ($type) {
            'product' => $this->products,
            'category' => $this->taxons,
            'page' => $this->pages,
            default => throw new \InvalidArgumentException('Unknown search type.'),
        };

        \assert($repository instanceof EntityRepository);

        $query = $repository->createQueryBuilder('o')
            ->innerJoin('o.translations', 'translation', 'WITH', 'translation.locale = :locale')
            ->andWhere('translation.name LIKE :term OR o.code LIKE :term')
            ->setParameter('locale', $locale)
            ->setParameter('term', $like)
            ->orderBy('translation.name', 'ASC')
            ->setMaxResults(self::SEARCH_RESULTS);

        $results = [];
        /** @var list<ProductInterface|TaxonInterface|\GoldenMarket\SyliusPuckEditorPlugin\Entity\PageInterface> $items */
        $items = $query->getQuery()->getResult();
        foreach ($items as $item) {
            $item->setCurrentLocale($locale);
            $results[] = [
                'code' => (string) $item->getCode(),
                'label' => (string) $item->getName(),
                'url' => $this->url(match ($type) {
                    'product' => 'sylius_shop_product_show',
                    'category' => 'sylius_shop_product_index',
                    default => 'golden_market_puck_editor_shop_page_show',
                }, (string) $item->getSlug()),
            ];
        }

        return $results;
    }

    /** The address of a shop screen; the locale is added only if the route of this shop has it. */
    public function url(string $route, string $slug): string
    {
        $parameters = ['slug' => $slug];
        $definition = $this->router->getRouteCollection()->get($route);
        if (null !== $definition && \in_array('_locale', $definition->compile()->getVariables(), true)) {
            $parameters['_locale'] = $this->localeContext->getLocaleCode();
        }

        return $this->router->generate($route, $parameters);
    }

    private function findProduct(string $code): ?ProductInterface
    {
        $product = $this->products->findOneByChannelAndCode($this->channel(), $code);

        return null !== $product && self::sellable($product) ? $product : null;
    }

    private function inStock(QueryBuilder $builder): QueryBuilder
    {
        $repository = $this->products;
        \assert($repository instanceof EntityRepository);

        return $builder->andWhere(sprintf(
            'EXISTS (SELECT stocked.id FROM %s stocked INNER JOIN stocked.variants stock WHERE stocked = o'
            . ' AND stock.enabled = true AND (stock.tracked = false OR stock.onHand > stock.onHold))',
            $repository->getClassName(),
        ));
    }

    /**
     * As Sylius's availability checker reads the stock. A product without a variant, on which the
     * product card of Sylius fails, is not sellable either.
     */
    private static function sellable(ProductInterface $product): bool
    {
        foreach ($product->getEnabledVariants() as $variant) {
            \assert($variant instanceof ProductVariantInterface);
            if (!$variant->isTracked() || $variant->getOnHand() - $variant->getOnHold() > 0) {
                return true;
            }
        }

        return false;
    }

    private function channel(): ChannelInterface
    {
        $channel = $this->channelContext->getChannel();
        \assert($channel instanceof ChannelInterface);

        return $channel;
    }

    private function taxon(mixed $code): ?TaxonInterface
    {
        $taxon = \is_string($code) && '' !== $code ? $this->taxons->findOneBy(['code' => $code, 'enabled' => true]) : null;
        $taxon?->setCurrentLocale($this->localeContext->getLocaleCode());

        return $taxon;
    }

    private function localise(ProductInterface $product): ProductInterface
    {
        $product->setCurrentLocale($this->localeContext->getLocaleCode());

        return $product;
    }

    /** @return list<string> */
    private function codes(mixed $codes): array
    {
        $codes = \is_array($codes) ? $codes : [];

        return \array_slice(array_values(array_filter($codes, static fn (mixed $code): bool => \is_string($code) && '' !== $code)), 0, self::MAX_PRODUCTS);
    }
}
