<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusPuckEditorPlugin\Media;

/** A refused request; the message is a code the editor translates. */
final class MediaException extends \RuntimeException
{
    public const UNKNOWN_DIRECTORY = 'unknown_directory';

    public const READ_ONLY = 'read_only';

    public const NO_FILE = 'no_file';

    public const TOO_LARGE = 'too_large';

    public const NOT_AN_IMAGE = 'not_an_image';

    public const NOT_WRITABLE = 'not_writable';

    public const UNKNOWN_FILE = 'unknown_file';

    public const NOT_A_DOCUMENT = 'not_a_document';
}
