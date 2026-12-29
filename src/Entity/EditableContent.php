<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Entity;

/** Content written with the editor: a draft, and what the shop shows once published. */
interface EditableContent
{
    /** @return array<string, mixed>|null Puck data */
    public function getContent(): ?array;

    /** @param array<string, mixed>|null $content */
    public function setContent(?array $content): void;

    /** @return array<string, mixed>|null saved in the editor, not yet published */
    public function getDraftContent(): ?array;

    /** @param array<string, mixed>|null $draftContent */
    public function setDraftContent(?array $draftContent): void;

    public function getDraftVersion(): int;

    public function setDraftVersion(int $draftVersion): void;
}
