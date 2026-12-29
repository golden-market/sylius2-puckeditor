<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Twig;

use GoldenMarket\SyliusPuckEditorPlugin\Repository\BlockRepository;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Locale\Context\LocaleContextInterface;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * puck_block('code') shows the published content of a block in the current channel and language,
 * and nothing when the block is missing, disabled or not written yet.
 */
final class BlockExtension extends AbstractExtension
{
    /** @var array<string, true> blocks being rendered: one that holds itself must not loop */
    private array $rendering = [];

    public function __construct(
        private readonly BlockRepository $blockRepository,
        private readonly ChannelContextInterface $channelContext,
        private readonly LocaleContextInterface $localeContext,
        private readonly ContentExtension $renderer,
    ) {
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('puck_block', $this->render(...), ['needs_environment' => true, 'is_safe' => ['html']])];
    }

    /**
     * @param array<string, string|null> $values replace {name} in the text of the block. A block
     *                                           using a value that is null is not shown at all.
     */
    public function render(Environment $twig, mixed $code, array $values = []): string
    {
        if (!\is_string($code) || '' === $code || isset($this->rendering[$code])) {
            return '';
        }

        $block = $this->blockRepository->findOneForShop($code, $this->channelContext->getChannel());
        $content = $block?->getContentFor($this->localeContext->getLocaleCode())?->getContent();
        if (null === $content) {
            return '';
        }

        $this->rendering[$code] = true;

        try {
            $html = $this->renderer->render($twig, $content['content'] ?? []);
        } finally {
            unset($this->rendering[$code]);
        }

        foreach ($values as $name => $value) {
            $placeholder = '{' . $name . '}';
            if (!str_contains($html, $placeholder)) {
                continue;
            }
            if (null === $value) {
                return '';
            }
            $html = str_replace($placeholder, htmlspecialchars($value), $html);
        }

        return $html;
    }
}
