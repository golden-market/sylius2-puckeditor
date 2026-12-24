<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Entity;

use Doctrine\ORM\Mapping as ORM;

/** The alternative text of an image of the library, by address and language. */
#[ORM\Entity]
#[ORM\Table(name: 'golden_market_puck_media_alt')]
#[ORM\UniqueConstraint(name: 'UNIQ_PUCK_MEDIA_ALT', columns: ['url_hash', 'locale'])]
class MediaAlt
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    /** Addresses can be longer than a unique index accepts. */
    #[ORM\Column(name: 'url_hash', type: 'string', length: 64)]
    private string $urlHash;

    #[ORM\Column(type: 'string', length: 12)]
    private string $locale;

    #[ORM\Column(type: 'string', length: 255)]
    private string $alt;

    public function __construct(string $urlHash, string $locale, string $alt)
    {
        $this->urlHash = $urlHash;
        $this->locale = $locale;
        $this->alt = $alt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUrlHash(): string
    {
        return $this->urlHash;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function getAlt(): string
    {
        return $this->alt;
    }

    public function setAlt(string $alt): void
    {
        $this->alt = $alt;
    }
}
