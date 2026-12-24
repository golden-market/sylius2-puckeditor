<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Twig;

use GoldenMarket\SyliusPuckEditorPlugin\Catalog\Catalog;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class CatalogExtension extends AbstractExtension
{
    public function __construct(private readonly Catalog $catalog)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('puck_products_for', $this->catalog->productsFor(...)),
            new TwigFunction('puck_products', $this->catalog->products(...)),
            new TwigFunction('puck_taxons', $this->catalog->taxons(...)),
        ];
    }
}
