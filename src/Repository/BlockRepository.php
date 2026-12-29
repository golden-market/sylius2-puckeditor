<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Repository;

use GoldenMarket\SyliusPuckEditorPlugin\Entity\BlockInterface;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository;
use Sylius\Component\Channel\Model\ChannelInterface;

class BlockRepository extends EntityRepository
{
    public function findOneForShop(string $code, ChannelInterface $channel): ?BlockInterface
    {
        /** @var BlockInterface|null $block */
        $block = $this->createQueryBuilder('o')
            ->andWhere('o.code = :code')
            ->andWhere(':channel MEMBER OF o.channels')
            ->andWhere('o.enabled = true')
            ->setParameter('code', $code)
            ->setParameter('channel', $channel)
            ->getQuery()
            ->getOneOrNullResult();

        return $block;
    }

    /** @return array<string, string> name by code, for the editor */
    public function namesByCode(): array
    {
        $names = [];
        /** @var BlockInterface $block */
        foreach ($this->findBy([], ['name' => 'ASC']) as $block) {
            $names[(string) $block->getCode()] = (string) $block->getName();
        }

        return $names;
    }
}
