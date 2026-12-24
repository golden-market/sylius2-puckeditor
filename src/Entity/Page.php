<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use GoldenMarket\SyliusPuckEditorPlugin\Repository\PageRepository;
use Sylius\Component\Channel\Model\ChannelInterface;
use Sylius\Resource\Model\TimestampableTrait;
use Sylius\Resource\Model\ToggleableTrait;
use Sylius\Resource\Model\TranslatableTrait;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * A CMS page. A mapped superclass so a shop can extend it (set its class on the
 * golden_market_puck_editor.puck_page resource).
 */
#[ORM\MappedSuperclass(repositoryClass: PageRepository::class)]
#[ORM\Table(name: 'golden_market_puck_page')]
#[ORM\HasLifecycleCallbacks]
#[UniqueEntity('code')]
class Page implements PageInterface
{
    use TimestampableTrait;
    use ToggleableTrait;
    use TranslatableTrait {
        __construct as private initializeTranslationsCollection;
        getTranslation as private doGetTranslation;
    }

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    protected ?int $id = null;

    #[ORM\Column(type: 'string', length: 191, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 191)]
    #[Assert\Regex('/^[\w-]+$/')]
    protected ?string $code = null;

    /** @var bool */
    #[ORM\Column(type: 'boolean')]
    protected $enabled = true;

    /** Deleting a parent leaves its children at the root. */
    #[ORM\ManyToOne(targetEntity: PageInterface::class)]
    #[ORM\JoinColumn(name: 'parent_id', nullable: true, onDelete: 'SET NULL')]
    protected ?PageInterface $parent = null;

    #[ORM\Column(type: 'integer')]
    protected int $position = 0;

    /** @var Collection<int, ChannelInterface> */
    #[ORM\ManyToMany(targetEntity: ChannelInterface::class)]
    #[ORM\JoinTable(name: 'golden_market_puck_page_channels')]
    #[ORM\JoinColumn(name: 'page_id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'channel_id', onDelete: 'CASCADE')]
    protected Collection $channels;

    /** @var \DateTimeInterface|null */
    #[ORM\Column(name: 'created_at', type: 'datetime')]
    protected $createdAt;

    /** @var \DateTimeInterface|null */
    #[ORM\Column(name: 'updated_at', type: 'datetime', nullable: true)]
    protected $updatedAt;

    public function __construct()
    {
        $this->initializeTranslationsCollection();
        $this->channels = new ArrayCollection();
        $this->createdAt = new \DateTime();
    }

    #[ORM\PreUpdate]
    public function touch(): void
    {
        $this->updatedAt = new \DateTime();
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

    public function getParent(): ?PageInterface
    {
        return $this->parent;
    }

    public function setParent(?PageInterface $parent): void
    {
        $this->parent = $parent;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(?int $position): void
    {
        $this->position = $position ?? 0;
    }

    public function getAncestors(): array
    {
        $ancestors = [];
        $current = $this->parent;
        // The seen check stops on a loop already in the data.
        while (null !== $current && $current !== $this && !in_array($current, $ancestors, true)) {
            $ancestors[] = $current;
            $current = $current->getParent();
        }

        return array_reverse($ancestors);
    }

    #[Assert\Callback]
    public function validateParent(ExecutionContextInterface $context): void
    {
        $current = $this->parent;
        $seen = [];
        while (null !== $current && !in_array($current, $seen, true)) {
            if ($current === $this) {
                $context->buildViolation('golden_market_puck_editor.page.parent_loop')->atPath('parent')->addViolation();

                return;
            }
            $seen[] = $current;
            $current = $current->getParent();
        }
    }

    public function getChannels(): Collection
    {
        return $this->channels;
    }

    public function hasChannel(ChannelInterface $channel): bool
    {
        return $this->channels->contains($channel);
    }

    public function addChannel(ChannelInterface $channel): void
    {
        if (!$this->hasChannel($channel)) {
            $this->channels->add($channel);
        }
    }

    public function removeChannel(ChannelInterface $channel): void
    {
        $this->channels->removeElement($channel);
    }

    public function getName(): ?string
    {
        return $this->getTranslation()->getName();
    }

    public function getSlug(): ?string
    {
        return $this->getTranslation()->getSlug();
    }

    public function getTranslation(?string $locale = null): PageTranslationInterface
    {
        /** @var PageTranslationInterface $translation */
        $translation = $this->doGetTranslation($locale);

        return $translation;
    }

    protected function createTranslation(): PageTranslationInterface
    {
        return new PageTranslation();
    }
}
