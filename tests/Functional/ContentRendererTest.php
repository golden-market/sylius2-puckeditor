<?php

declare(strict_types=1);

namespace Tests\GoldenMarket\SyliusPuckEditorPlugin\Functional;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

/** The shop (Twig) and the editor (React) must render the same page: see assets/editor/test/parity.jsx. */
final class ContentRendererTest extends KernelTestCase
{
    public function testTwigRendersTheSamePageAsTheEditor(): void
    {
        $fixtures = \dirname(__DIR__) . '/fixtures';
        $content = json_decode((string) file_get_contents($fixtures . '/parity.json'), true, 512, \JSON_THROW_ON_ERROR);

        /** @var Environment $twig */
        $twig = self::getContainer()->get('twig');
        $html = $twig->render('@GoldenMarketSyliusPuckEditorPlugin/shop/page/content.html.twig', ['content' => $content]);

        self::assertSame(
            self::normalize((string) file_get_contents($fixtures . '/parity.html')),
            self::normalize($html),
        );
    }

    public function testUnknownBlocksAndUnsafeValuesAreDropped(): void
    {
        /** @var Environment $twig */
        $twig = self::getContainer()->get('twig');
        $html = $twig->render('@GoldenMarketSyliusPuckEditorPlugin/shop/page/content.html.twig', ['content' => ['content' => [
            ['type' => 'Nope', 'props' => ['text' => 'secret']],
            ['type' => 'Heading', 'props' => ['level' => 'script', 'text' => '<script>x</script>', 'color' => 'url(x)']],
            ['type' => 'Image', 'props' => ['src' => 'javascript:alert(1)']],
        ]]]);

        self::assertStringNotContainsString('secret', $html);
        self::assertStringNotContainsString('<script', $html);
        self::assertStringNotContainsString('javascript:', $html);
        self::assertStringNotContainsString('url(x)', $html);
        self::assertStringContainsString('<h2>&lt;script&gt;', $html);
    }

    public function testAShopCanAddItsOwnBlocks(): void
    {
        /** @var Environment $twig */
        $twig = self::getContainer()->get('twig');
        $html = $twig->render('@GoldenMarketSyliusPuckEditorPlugin/shop/page/content.html.twig', ['content' => ['content' => [
            ['type' => 'Notice', 'props' => ['text' => 'From the shop']],
        ]]]);

        self::assertStringContainsString('<div class="alert alert-info">From the shop</div>', $html);
    }

    /**
     * One line per element or text. Wrappers that change nothing are skipped: Puck's rich text
     * and slot divs on one side, the columns of the grid and .puck-richtext on the other.
     */
    private static function normalize(string $html): string
    {
        $document = new \DOMDocument();
        $document->loadHTML('<?xml encoding="utf-8"?><body>' . $html . '</body>', \LIBXML_NOERROR);
        $body = $document->getElementsByTagName('body')->item(0);
        self::assertNotNull($body);

        return implode("\n", self::lines($body, 0));
    }

    /** @return list<string> */
    private static function lines(\DOMNode $node, int $depth): array
    {
        $lines = [];
        foreach ($node->childNodes as $child) {
            if ($child instanceof \DOMText) {
                $text = trim((string) preg_replace('/\s+/u', ' ', $child->textContent));
                if ('' !== $text) {
                    $lines[] = str_repeat('  ', $depth) . $text;
                }

                continue;
            }
            if (!$child instanceof \DOMElement) {
                continue;
            }

            $class = $child->getAttribute('class');
            if ('div' === $child->tagName && !$child->hasAttribute('style') && 1 === preg_match('/^(|col|rich-text|puck-richtext|_RichTextEditor\S*)$/', $class)) {
                array_push($lines, ...self::lines($child, $depth));

                continue;
            }

            $attributes = [];
            foreach ($child->attributes ?? [] as $attribute) {
                $value = 'style' === $attribute->nodeName ? rtrim($attribute->nodeValue ?? '', ';') : $attribute->nodeValue;
                // HTML attribute names are not case sensitive (React writes srcSet, fetchPriority), and a boolean one may be empty.
                $value = \in_array($attribute->nodeName, ['download', 'open', 'allowfullscreen', 'controls'], true) ? '' : $value;
                $attributes[] = sprintf('%s="%s"', $attribute->nodeName, $value);
            }
            sort($attributes);
            $lines[] = str_repeat('  ', $depth) . '<' . $child->tagName . ' ' . implode(' ', $attributes) . '>';
            array_push($lines, ...self::lines($child, $depth + 1));
        }

        return $lines;
    }
}
