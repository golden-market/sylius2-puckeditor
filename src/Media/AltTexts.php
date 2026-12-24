<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Media;

use Doctrine\ORM\EntityManagerInterface;
use GoldenMarket\SyliusPuckEditorPlugin\Entity\MediaAlt;

final class AltTexts
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /**
     * @param list<string> $urls
     *
     * @return array<string, string> url => alternative text
     */
    public function find(array $urls, string $locale): array
    {
        if ([] === $urls || '' === $locale) {
            return [];
        }

        $hashes = [];
        foreach ($urls as $url) {
            $hashes[hash('sha256', $url)] = $url;
        }

        $found = [];
        foreach ($this->entityManager->getRepository(MediaAlt::class)->findBy(['urlHash' => array_keys($hashes), 'locale' => $locale]) as $alt) {
            $found[$hashes[$alt->getUrlHash()]] = $alt->getAlt();
        }

        return $found;
    }

    /** An empty text removes the entry. Returns what was kept. */
    public function save(string $url, string $locale, string $alt): string
    {
        if (1 !== preg_match('/^[A-Za-z]{2,3}([_-][A-Za-z0-9]{2,8})?$/', $locale)) {
            throw new MediaException(MediaException::UNKNOWN_FILE);
        }

        $alt = mb_substr(trim($alt), 0, 255);
        $hash = hash('sha256', $url);
        $entry = $this->entityManager->getRepository(MediaAlt::class)->findOneBy(['urlHash' => $hash, 'locale' => $locale]);
        if (null === $entry && '' !== $alt) {
            $this->entityManager->persist(new MediaAlt($hash, $locale, $alt));
        } elseif (null !== $entry) {
            '' === $alt ? $this->entityManager->remove($entry) : $entry->setAlt($alt);
        }
        $this->entityManager->flush();

        return $alt;
    }
}
