<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Media;

/** Small copies of the images for the library, made once and kept in the cache of the application. */
final class Thumbnailer
{
    public const SIZE = 320;

    /** Above that, decoding could exhaust the memory of PHP (about 5 bytes a pixel). */
    private const MAX_PIXELS = 24_000_000;

    public function __construct(private readonly string $directory)
    {
    }

    /** The path of the thumbnail, or null when the original should be shown instead. */
    public function thumbnail(string $file): ?string
    {
        if (!\function_exists('imagewebp')) {
            return null;
        }

        $target = sprintf('%s/%s.webp', $this->directory, hash('sha256', $file . '|' . filemtime($file) . '|' . filesize($file)));
        if (is_file($target)) {
            return $target;
        }

        $size = @getimagesize($file);
        if (false === $size || $size[0] < 1 || $size[1] < 1 || $size[0] * $size[1] > self::MAX_PIXELS) {
            return null;
        }
        // Small images are already light enough.
        if (max($size[0], $size[1]) <= self::SIZE) {
            return null;
        }

        $source = @imagecreatefromstring((string) file_get_contents($file));
        if (false === $source) {
            return null;
        }
        if (\IMAGETYPE_JPEG === $size[2]) {
            $source = self::upright($source, $file);
        }

        $ratio = self::SIZE / max(imagesx($source), imagesy($source));
        $width = max(1, (int) round(imagesx($source) * $ratio));
        $height = max(1, (int) round(imagesy($source) * $ratio));
        $small = imagecreatetruecolor($width, $height);
        imagealphablending($small, false);
        imagesavealpha($small, true);
        imagecopyresampled($small, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

        if (!is_dir($this->directory) && !@mkdir($this->directory, 0o775, true) && !is_dir($this->directory)) {
            return null;
        }
        // Written aside then renamed, so that another request never reads half a file.
        $temporary = $target . '.' . bin2hex(random_bytes(6));
        if (!@imagewebp($small, $temporary, 80)) {
            return null;
        }

        return rename($temporary, $target) ? $target : null;
    }

    /** Phones record a sideways photo with an instruction to turn it. */
    private static function upright(\GdImage $image, string $file): \GdImage
    {
        if (!\function_exists('exif_read_data')) {
            return $image;
        }
        $exif = @exif_read_data($file);
        $angle = match ($exif['Orientation'] ?? 1) {
            3 => 180,
            6 => 270,
            8 => 90,
            default => 0,
        };
        $turned = 0 === $angle ? false : imagerotate($image, $angle, 0);

        return false === $turned ? $image : $turned;
    }
}
