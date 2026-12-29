<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Sylius\Component\Channel\Model\ChannelInterface;
use Sylius\Resource\Model\ToggleableTrait;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/** A piece of content a template calls by its code with puck_block(), or a page inserts. */
#[ORM\Entity]
#[ORM\Table(name: 'golden_market_puck_block')]
#[UniqueEntity(fields: ['code'])]
class Block implements BlockInterface
{
    use ToggleableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    protected ?int $id = null;

    #[ORM\Column(type: 'string', length: 191, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 191)]
    #[Assert\Regex('/^[\w-]+$/')]
    protected ?string $code = null;

    /** Shown in the admin only. */
    #[ORM\Column(type: 'string', length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    protected ?string $name = null;

    /** @var bool */
    #[ORM\Column(type: 'boolean')]
    protected $enabled = true;

    /** @var Collection<int, ChannelInterface> */
    #[ORM\ManyToMany(targetEntity: ChannelInterface::class)]
    #[ORM\JoinTable(name: 'golden_market_puck_block_channels')]
    #[ORM\JoinColumn(name: 'block_id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'channel_id', onDelete: 'CASCADE')]
    protected Collection $channels;

    /** @var Collection<string, BlockContent> */
    #[ORM\OneToMany(targetEntity: BlockContent::class, mappedBy: 'block', cascade: ['persist', 'remove'], orphanRemoval: true, indexBy: 'locale')]
    protected Collection $contents;

    public function __construct()
    {
        $this->channels = new ArrayCollection();
        $this->contents = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(?string $code): void
    {
        $this->code = $code;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $this->name = $name;
    }

    public function getChannels(): Collection
    {
        return $this->channels;
    }

    public function addChannel(ChannelInterface $channel): void
    {
        if (!$this->channels->contains($channel)) {
            $this->channels->add($channel);
        }
    }

    public function removeChannel(ChannelInterface $channel): void
    {
        $this->channels->removeElement($channel);
    }

    public function getContents(): Collection
    {
        return $this->contents;
    }

    public function getContentFor(string $localeCode): ?BlockContent
    {
        return $this->contents->get($localeCode);
    }
}
