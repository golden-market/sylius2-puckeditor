<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Content;

use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use GoldenMarket\SyliusPuckEditorPlugin\Entity\EditableContent;
use GoldenMarket\SyliusPuckEditorPlugin\Entity\PageRevision;
use GoldenMarket\SyliusPuckEditorPlugin\Entity\PageTranslationInterface;

/**
 * The draft is what the editor saves; the content is what the shop shows. Each save names the
 * version it started from, so that two people cannot silently overwrite each other.
 */
final class ContentPublisher
{
    private const KEPT_REVISIONS = 20;

    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /**
     * @param array<string, mixed> $content
     *
     * @return int the new version
     */
    public function saveDraft(EditableContent $translation, array $content, int $version): int
    {
        return $this->change($translation, $version, static function () use ($translation, $content): void {
            $translation->setDraftContent($content);
        });
    }

    /**
     * @param array<string, mixed> $content
     *
     * @return int the new version
     */
    public function publish(EditableContent $translation, array $content, int $version, ?string $author): int
    {
        $version = $this->change($translation, $version, function () use ($translation, $content, $author): void {
            $translation->setContent($content);
            $translation->setDraftContent(null);
            if ($translation instanceof PageTranslationInterface) {
                $this->entityManager->persist(new PageRevision($translation, $content, $author));
            }
        });
        if ($translation instanceof PageTranslationInterface) {
            $this->forgetOldRevisions($translation);
        }

        return $version;
    }

    /** @return list<PageRevision> newest first */
    public function revisions(PageTranslationInterface $translation): array
    {
        /** @var list<PageRevision> $revisions */
        $revisions = $this->entityManager->getRepository(PageRevision::class)->findBy(['translation' => $translation], ['id' => 'DESC']);

        return $revisions;
    }

    public function revision(PageTranslationInterface $translation, int $id): ?PageRevision
    {
        return $this->entityManager->getRepository(PageRevision::class)->findOneBy(['translation' => $translation, 'id' => $id]);
    }

    /** @param \Closure(): void $change */
    private function change(EditableContent $translation, int $version, \Closure $change): int
    {
        return $this->entityManager->wrapInTransaction(function () use ($translation, $version, $change): int {
            // Locks the row and reads it again: the version cannot move until the commit.
            $this->entityManager->refresh($translation, LockMode::PESSIMISTIC_WRITE);
            if ($translation->getDraftVersion() !== $version) {
                throw new EditConflictException();
            }

            $change();
            $translation->setDraftVersion($version + 1);

            return $version + 1;
        });
    }

    private function forgetOldRevisions(PageTranslationInterface $translation): void
    {
        foreach (\array_slice($this->revisions($translation), self::KEPT_REVISIONS) as $old) {
            $this->entityManager->remove($old);
        }
        $this->entityManager->flush();
    }
}
