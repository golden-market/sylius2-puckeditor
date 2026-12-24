<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Media;

use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * The images of the directories the shop configured. Nothing outside a configured directory
 * can be listed or written, and only real images are uploaded.
 *
 * @phpstan-type Directory array{label: string, path: string, url: string, writable: bool}
 * @phpstan-type Image array{name: string, path: string, url: string, size: int, version: int}
 */
final class MediaLibrary
{
    public const PER_PAGE = 48;

    /** A search stops there, so that a huge tree cannot hang the request. */
    private const MAX_SCANNED = 50_000;

    private const LISTED = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'];

    /** Detected content type => extension of the saved file. No SVG: it can carry scripts. */
    private const UPLOADABLE = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];

    /** @param array<string, Directory> $directories */
    public function __construct(
        private readonly array $directories,
        private readonly int $maxUploadSize,
    ) {
    }

    /**
     * The folders and images of one folder; with a search term, the matching images of the folder
     * and everything below it. Newest first.
     *
     * @return array{directories: list<array{key: string, label: string, writable: bool}>, directory: string, folder: string, folders: list<string>, files: list<Image>, page: int, pages: int, total: int, truncated: bool}
     */
    public function browse(string $key = '', string $folder = '', string $search = '', int $page = 1): array
    {
        $key = '' === $key ? (string) array_key_first($this->directories) : $key;
        $directory = $this->directory($key);
        $folder = trim($folder, '/');
        $search = trim($search);

        $folders = [];
        $found = [];
        $truncated = false;
        $root = realpath($directory['path']);

        // A directory that does not exist yet (no upload so far) is simply empty.
        if (false !== $root) {
            $current = $this->resolve($root, $folder);
            $scanned = 0;
            foreach ($this->entries($current, '' !== $search) as $entry) {
                if (++$scanned > self::MAX_SCANNED) {
                    $truncated = true;

                    break;
                }

                $name = $entry->getFilename();
                if (str_starts_with($name, '.') || ($entry->isLink() && !$this->isInside($root, $entry->getPathname()))) {
                    continue;
                }
                if ($entry->isDir()) {
                    if ('' === $search) {
                        $folders[] = $name;
                    }

                    continue;
                }
                if (!\in_array(strtolower($entry->getExtension()), self::LISTED, true) || ('' !== $search && false === mb_stripos($name, $search))) {
                    continue;
                }

                $found[] = [substr($entry->getPathname(), \strlen($root) + 1), (int) $entry->getMTime(), (int) $entry->getSize()];
            }
        }

        natcasesort($folders);
        usort($found, static fn (array $a, array $b): int => [$b[1], $a[0]] <=> [$a[1], $b[0]]);

        $pages = max(1, (int) ceil(\count($found) / self::PER_PAGE));
        $page = max(1, min($pages, $page));

        $files = [];
        foreach (\array_slice($found, ($page - 1) * self::PER_PAGE, self::PER_PAGE) as [$path, $time, $size]) {
            $files[] = $this->image($directory, $path, $size, $time);
        }

        $list = [];
        foreach ($this->directories as $name => $configured) {
            $list[] = ['key' => (string) $name, 'label' => $configured['label'], 'writable' => $configured['writable']];
        }

        return [
            'directories' => $list,
            'directory' => $key,
            'folder' => $folder,
            'folders' => array_values($folders),
            'files' => $files,
            'page' => $page,
            'pages' => $pages,
            'total' => \count($found),
            'truncated' => $truncated,
        ];
    }

    /** @return Image */
    public function upload(string $key, string $folder, ?UploadedFile $file): array
    {
        $directory = $this->directory($key);
        if (!$directory['writable']) {
            throw new MediaException(MediaException::READ_ONLY);
        }
        if (null === $file) {
            throw new MediaException(MediaException::NO_FILE);
        }
        if (\in_array($file->getError(), [\UPLOAD_ERR_INI_SIZE, \UPLOAD_ERR_FORM_SIZE], true) || $file->getSize() > $this->maxUploadSize) {
            throw new MediaException(MediaException::TOO_LARGE);
        }
        if (!$file->isValid()) {
            throw new MediaException(MediaException::NO_FILE);
        }

        // The type comes from the content: the name and the type sent by the browser are not trusted.
        $extension = self::UPLOADABLE[(string) $file->getMimeType()] ?? null;
        if (null === $extension || false === @getimagesize($file->getPathname())) {
            throw new MediaException(MediaException::NOT_AN_IMAGE);
        }

        if (!is_dir($directory['path']) && !@mkdir($directory['path'], 0o775, true) && !is_dir($directory['path'])) {
            throw new MediaException(MediaException::NOT_WRITABLE);
        }
        $root = (string) realpath($directory['path']);
        $target = $this->resolve($root, trim($folder, '/'));
        if (!is_writable($target)) {
            throw new MediaException(MediaException::NOT_WRITABLE);
        }

        $base = self::slug(pathinfo($file->getClientOriginalName(), \PATHINFO_FILENAME));
        $name = $base . '.' . $extension;
        for ($i = 2; file_exists($target . '/' . $name); ++$i) {
            $name = sprintf('%s-%d.%s', $base, $i, $extension);
        }

        $size = (int) $file->getSize();
        $file->move($target, $name);

        return $this->image($directory, ltrim(substr($target . '/' . $name, \strlen($root)), '/'), $size, (int) filemtime($target . '/' . $name));
    }

    /**
     * One image of a directory, with the same restrictions as the listing.
     *
     * @return array{file: string, url: string}
     */
    public function find(string $key, string $path): array
    {
        $directory = $this->directory($key);
        $root = realpath($directory['path']);
        $name = basename($path);
        $folder = \dirname($path);
        if (false === $root || str_starts_with($name, '.') || !\in_array(strtolower(pathinfo($name, \PATHINFO_EXTENSION)), self::LISTED, true)) {
            throw new MediaException(MediaException::UNKNOWN_FILE);
        }

        $file = $this->resolve($root, '.' === $folder ? '' : $folder) . '/' . $name;
        if (!is_file($file) || !$this->isInside($root, $file)) {
            throw new MediaException(MediaException::UNKNOWN_FILE);
        }

        return ['file' => $file, 'url' => $this->image($directory, $path, 0, 0)['url']];
    }

    /** @return Directory */
    private function directory(string $key): array
    {
        return $this->directories[$key] ?? throw new MediaException(MediaException::UNKNOWN_DIRECTORY);
    }

    /** The real path of a folder of the directory; ".." , hidden folders and links leading out are refused. */
    private function resolve(string $root, string $folder): string
    {
        if ('' === $folder) {
            return $root;
        }
        foreach (explode('/', $folder) as $segment) {
            if ('' === $segment || str_starts_with($segment, '.') || str_contains($segment, "\0") || str_contains($segment, '\\')) {
                throw new MediaException(MediaException::UNKNOWN_DIRECTORY);
            }
        }

        $path = realpath($root . '/' . $folder);
        if (false === $path || !is_dir($path) || !$this->isInside($root, $path)) {
            throw new MediaException(MediaException::UNKNOWN_DIRECTORY);
        }

        return $path;
    }

    private function isInside(string $root, string $path): bool
    {
        $real = realpath($path);

        return false !== $real && str_starts_with($real, rtrim($root, '/') . '/');
    }

    /** @return iterable<\SplFileInfo> */
    private function entries(string $path, bool $recursive): iterable
    {
        $iterator = new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS);

        // Links to folders are not followed; unreadable folders are skipped.
        /** @var iterable<\SplFileInfo> $entries */
        $entries = $recursive
            ? new \RecursiveIteratorIterator(
                new \RecursiveCallbackFilterIterator($iterator, static fn (\SplFileInfo $entry): bool => !str_starts_with($entry->getFilename(), '.')),
                \RecursiveIteratorIterator::LEAVES_ONLY,
                \RecursiveIteratorIterator::CATCH_GET_CHILD,
            )
            : new \IteratorIterator($iterator);

        return $entries;
    }

    /**
     * @param Directory $directory
     *
     * @return Image
     */
    private function image(array $directory, string $path, int $size, int $version): array
    {
        return [
            'name' => basename($path),
            'path' => $path,
            'url' => rtrim($directory['url'], '/') . '/' . implode('/', array_map('rawurlencode', explode('/', $path))),
            'size' => $size,
            'version' => $version,
        ];
    }

    private static function slug(string $name): string
    {
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower((string) transliterator_transliterate('Any-Latin; Latin-ASCII', $name))), '-');

        return '' === $slug ? 'image' : substr($slug, 0, 100);
    }
}
