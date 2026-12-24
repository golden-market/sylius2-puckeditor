<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Repository;

use Doctrine\ORM\QueryBuilder;
use GoldenMarket\SyliusPuckEditorPlugin\Entity\PageInterface;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository;
use Sylius\Component\Channel\Model\ChannelInterface;

class PageRepository extends EntityRepository
{
    public function createListQueryBuilder(string $localeCode): QueryBuilder
    {
        return $this->createQueryBuilder('o')
            ->leftJoin('o.translations', 'translation', 'WITH', 'translation.locale = :locale')
            ->setParameter('locale', $localeCode);
    }

    /** @return list<PageInterface> every page, siblings in display order */
    public function findAllOrdered(): array
    {
        /** @var list<PageInterface> $pages */
        $pages = $this->createQueryBuilder('o')
            ->addSelect('translation')
            ->leftJoin('o.translations', 'translation')
            ->orderBy('o.position', 'ASC')
            ->addOrderBy('o.id', 'ASC')
            ->getQuery()
            ->getResult();

        return $pages;
    }

    public function findOneForShop(string $slug, string $localeCode, ChannelInterface $channel): ?PageInterface
    {
        /** @var PageInterface|null $page */
        $page = $this->createQueryBuilder('o')
            ->innerJoin('o.translations', 'translation', 'WITH', 'translation.locale = :locale AND translation.slug = :slug')
            ->andWhere(':channel MEMBER OF o.channels')
            ->andWhere('o.enabled = true')
            ->setParameter('locale', $localeCode)
            ->setParameter('slug', $slug)
            ->setParameter('channel', $channel)
            ->getQuery()
            ->getOneOrNullResult();

        return $page;
    }
}
