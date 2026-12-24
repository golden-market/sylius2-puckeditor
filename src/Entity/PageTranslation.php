<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Entity;

use Doctrine\ORM\Mapping as ORM;
use Sylius\Resource\Model\AbstractTranslation;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\MappedSuperclass]
#[ORM\Table(name: 'golden_market_puck_page_translation')]
#[ORM\UniqueConstraint(name: 'uniq_golden_market_puck_page_slug', columns: ['slug', 'locale'])]
#[UniqueEntity(['slug', 'locale'], errorPath: 'slug')]
class PageTranslation extends AbstractTranslation implements PageTranslationInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    protected ?int $id = null;

    #[ORM\Column(type: 'string', length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    protected ?string $name = null;

    #[ORM\Column(type: 'string', length: 191)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 191)]
    protected ?string $slug = null;

    #[ORM\Column(name: 'meta_description', type: 'string', length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    protected ?string $metaDescription = null;

    #[ORM\Column(name: 'meta_keywords', type: 'string', length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    protected ?string $metaKeywords = null;

    /** @var array<string, mixed>|null */
    #[ORM\Column(type: 'json', nullable: true)]
    protected ?array $content = null;

    /** @var array<string, mixed>|null saved in the editor, not yet published */
    #[ORM\Column(name: 'draft_content', type: 'json', nullable: true)]
    protected ?array $draftContent = null;

    #[ORM\Column(name: 'draft_version', type: 'integer', options: ['default' => 0])]
    protected int $draftVersion = 0;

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

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $this->name = $name;
    }

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(?string $slug): void
    {
        $this->slug = $slug;
    }

    public function getMetaDescription(): ?string
    {
        return $this->metaDescription;
    }

    public function setMetaDescription(?string $metaDescription): void
    {
        $this->metaDescription = $metaDescription;
    }

    public function getMetaKeywords(): ?string
    {
        return $this->metaKeywords;
    }

    public function setMetaKeywords(?string $metaKeywords): void
    {
        $this->metaKeywords = $metaKeywords;
    }

    public function getContent(): ?array
    {
        return $this->content;
    }

    public function setContent(?array $content): void
    {
        $this->content = $content;
    }
}
