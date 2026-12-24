<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Entity;

use Sylius\Resource\Model\ResourceInterface;
use Sylius\Resource\Model\TranslationInterface;

interface PageTranslationInterface extends ResourceInterface, TranslationInterface
{
    public function getName(): ?string;

    public function setName(?string $name): void;

    public function getSlug(): ?string;

    public function setSlug(?string $slug): void;

    public function getMetaDescription(): ?string;

    public function setMetaDescription(?string $metaDescription): void;

    public function getMetaKeywords(): ?string;

    public function setMetaKeywords(?string $metaKeywords): void;

    /** @return array<string, mixed>|null Puck page data */
    public function getContent(): ?array;

    /** @param array<string, mixed>|null $content */
    public function setContent(?array $content): void;

    /** @return array<string, mixed>|null */
    public function getDraftContent(): ?array;

    /** @param array<string, mixed>|null $draftContent */
    public function setDraftContent(?array $draftContent): void;

    public function getDraftVersion(): int;

    public function setDraftVersion(int $draftVersion): void;
}
