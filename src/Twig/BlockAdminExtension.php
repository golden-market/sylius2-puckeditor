<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Twig;

use Sylius\Resource\Doctrine\Persistence\RepositoryInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** What the block form needs: the places of the shop, and the languages to write. */
final class BlockAdminExtension extends AbstractExtension
{
    /**
     * @param RepositoryInterface<\Sylius\Component\Locale\Model\LocaleInterface> $localeRepository
     * @param array<string, string> $slots
     */
    public function __construct(private readonly RepositoryInterface $localeRepository, private readonly array $slots)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('puck_block_slots', fn (): array => $this->slots),
            new TwigFunction('puck_block_locales', fn (): array => array_map(
                static fn ($locale): string => (string) $locale->getCode(),
                $this->localeRepository->findAll(),
            )),
        ];
    }
}
