<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Entity;

use Doctrine\Common\Collections\Collection;
use Sylius\Component\Channel\Model\ChannelInterface;
use Sylius\Resource\Model\CodeAwareInterface;
use Sylius\Resource\Model\ResourceInterface;
use Sylius\Resource\Model\ToggleableInterface;

interface BlockInterface extends CodeAwareInterface, ResourceInterface, ToggleableInterface
{
    public function getName(): ?string;

    public function setName(?string $name): void;

    /** @return Collection<int, ChannelInterface> */
    public function getChannels(): Collection;

    public function addChannel(ChannelInterface $channel): void;

    public function removeChannel(ChannelInterface $channel): void;

    /** @return Collection<string, BlockContent> by locale code */
    public function getContents(): Collection;

    public function getContentFor(string $localeCode): ?BlockContent;
}
