<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Repository;

use Doctrine\ORM\QueryBuilder;
use GoldenMarket\SyliusPuckEditorPlugin\Entity\PageInterface;
use Sylius\Bundle\ResourceBundle\Doctrine\ORM\EntityRepository;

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
}
