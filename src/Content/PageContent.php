<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Content;

/** Checks the shape of the JSON the editor sends: {content: [{type, props}], root, zones}. */
final class PageContent
{
    public const MAX_BYTES = 2_000_000;

    private const MAX_DEPTH = 64;

    /**
     * @return array<string, mixed>
     *
     * @throws \InvalidArgumentException
     */
    public static function fromJson(string $json): array
    {
        if (\strlen($json) > self::MAX_BYTES) {
            throw new \InvalidArgumentException('The page content is too large.');
        }

        $data = json_decode($json, true, self::MAX_DEPTH);
        if (!\is_array($data) || !isset($data['content']) || !\is_array($data['content']) || !array_is_list($data['content'])) {
            throw new \InvalidArgumentException('This is not page content.');
        }

        foreach ($data['content'] as $block) {
            if (!\is_array($block) || !\is_string($block['type'] ?? null) || !\is_array($block['props'] ?? null)) {
                throw new \InvalidArgumentException('A block has no type or no properties.');
            }
        }

        /** @var array<string, mixed> $content */
        $content = $data;

        return $content;
    }
}
