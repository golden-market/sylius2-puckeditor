<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Entity;

use Doctrine\ORM\Mapping as ORM;

/** A published version of a page translation, kept so that it can be restored. */
#[ORM\Entity]
#[ORM\Table(name: 'golden_market_puck_page_revision')]
class PageRevision
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: PageTranslationInterface::class)]
    #[ORM\JoinColumn(name: 'translation_id', nullable: false, onDelete: 'CASCADE')]
    private PageTranslationInterface $translation;

    /** @var array<string, mixed> */
    #[ORM\Column(type: 'json')]
    private array $content;

    #[ORM\Column(type: 'string', length: 180, nullable: true)]
    private ?string $author;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    /** @param array<string, mixed> $content */
    public function __construct(PageTranslationInterface $translation, array $content, ?string $author)
    {
        $this->translation = $translation;
        $this->content = $content;
        $this->author = $author;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTranslation(): PageTranslationInterface
    {
        return $this->translation;
    }

    /** @return array<string, mixed> */
    public function getContent(): array
    {
        return $this->content;
    }

    public function getAuthor(): ?string
    {
        return $this->author;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
