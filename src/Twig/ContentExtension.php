<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Twig;

use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

/** puck_blocks(items) renders a list of blocks, each with the template registered for its type. */
final class ContentExtension extends AbstractExtension
{
    /** @param array<string, string> $templates block type => template */
    public function __construct(private readonly array $templates)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('puck_blocks', $this->render(...), ['needs_environment' => true, 'is_safe' => ['html']]),
            new TwigFunction('puck_color', self::color(...)),
            new TwigFunction('puck_url', self::url(...)),
            new TwigFunction('puck_video', self::video(...)),
        ];
    }

    /**
     * Blocks of an unknown type are skipped.
     *
     * @param string $wrapperClass wraps each block in a div of this class (the columns of a grid)
     */
    public function render(Environment $twig, mixed $blocks, string $wrapperClass = ''): string
    {
        $html = '';
        foreach (\is_array($blocks) ? $blocks : [] as $block) {
            if (!\is_array($block) || !\is_string($block['type'] ?? null) || !isset($this->templates[$block['type']])) {
                continue;
            }

            $props = \is_array($block['props'] ?? null) ? $block['props'] : [];
            $rendered = $twig->render($this->templates[$block['type']], ['props' => $props]);
            $html .= '' === $wrapperClass ? $rendered : sprintf('<div class="%s">%s</div>', htmlspecialchars($wrapperClass), $rendered);
        }

        return $html;
    }

    public function getFilters(): array
    {
        return [new TwigFilter('puck_nowrap', self::nowrap(...))];
    }

    /** An amount stays on one line with its sign: "< 49 €" never breaks before "€". */
    public static function nowrap(mixed $value): string
    {
        $value = \is_scalar($value) ? (string) $value : '';

        return preg_replace('/(?<=\d) (?=[€%£$])|(?<=[<>≤≥]) (?=\d)/u', "\u{00A0}", $value) ?? $value;
    }

    /**
     * The player of a video address: YouTube, Vimeo, or an MP4/WebM file.
     *
     * @return array{type: string, src: string}|null
     */
    public static function video(mixed $value): ?array
    {
        $address = self::url($value);
        if (1 === preg_match('#^https?://(?:(?:www\.|m\.)?youtube(?:-nocookie)?\.com/(?:watch\?(?:[^\#]*&)?v=|v/|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})#i', $address, $match)) {
            return ['type' => 'frame', 'src' => sprintf('https://www.youtube-nocookie.com/embed/%s?rel=0', $match[1])];
        }
        if (1 === preg_match('#^https?://(?:www\.|player\.)?vimeo\.com/(?:video/)?(\d+)#i', $address, $match)) {
            return ['type' => 'frame', 'src' => 'https://player.vimeo.com/video/' . $match[1]];
        }

        return 1 === preg_match('#\.(mp4|webm)(\?.*)?$#i', $address) ? ['type' => 'file', 'src' => $address] : null;
    }

    public static function color(mixed $value): ?string
    {
        return \is_string($value) && 1 === preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $value) ? $value : null;
    }

    /** http(s), mailto, tel, or a path of the site: never "javascript:" and the like. */
    public static function url(mixed $value): string
    {
        $value = \is_string($value) ? trim($value) : '';

        return 1 === preg_match('#^(https?://|mailto:|tel:|/|\#)#i', $value) ? $value : '';
    }
}
