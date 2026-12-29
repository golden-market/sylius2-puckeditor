<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Entity;

use Doctrine\ORM\Mapping as ORM;

/** The content of a block in one language, created when it is first written. */
#[ORM\Entity]
#[ORM\Table(name: 'golden_market_puck_block_content')]
#[ORM\UniqueConstraint(name: 'uniq_golden_market_puck_block_locale', columns: ['block_id', 'locale'])]
class BlockContent implements EditableContent
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Block::class, inversedBy: 'contents')]
    #[ORM\JoinColumn(name: 'block_id', nullable: false, onDelete: 'CASCADE')]
    private Block $block;

    #[ORM\Column(type: 'string', length: 12)]
    private string $locale;

    /** @var array<string, mixed>|null */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $content = null;

    /** @var array<string, mixed>|null */
    #[ORM\Column(name: 'draft_content', type: 'json', nullable: true)]
    private ?array $draftContent = null;

    #[ORM\Column(name: 'draft_version', type: 'integer', options: ['default' => 0])]
    private int $draftVersion = 0;

    public function __construct(Block $block, string $locale)
    {
        $this->block = $block;
        $this->locale = $locale;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBlock(): Block
    {
        return $this->block;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function getContent(): ?array
    {
        return $this->content;
    }

    public function setContent(?array $content): void
    {
        $this->content = $content;
    }

    public function getDraftContent(): ?array
    {
        return $this->draftContent;
    }

    public function setDraftContent(?array $draftContent): void
    {
        $this->draftContent = $draftContent;
    }

    public function getDraftVersion(): int
    {
        return $this->draftVersion;
    }

    public function setDraftVersion(int $draftVersion): void
    {
        $this->draftVersion = $draftVersion;
    }
}
