<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Entity;

use Sylius\Component\Channel\Model\ChannelsAwareInterface;
use Sylius\Resource\Model\CodeAwareInterface;
use Sylius\Resource\Model\ResourceInterface;
use Sylius\Resource\Model\TimestampableInterface;
use Sylius\Resource\Model\ToggleableInterface;
use Sylius\Resource\Model\TranslatableInterface;

interface PageInterface extends ResourceInterface, CodeAwareInterface, ToggleableInterface, TimestampableInterface, TranslatableInterface, ChannelsAwareInterface
{
    public function getParent(): ?self;

    public function setParent(?self $parent): void;

    public function getPosition(): int;

    public function setPosition(int $position): void;

    /** @return list<self> from the root down to the direct parent */
    public function getAncestors(): array;

    public function getName(): ?string;

    public function getSlug(): ?string;
}
