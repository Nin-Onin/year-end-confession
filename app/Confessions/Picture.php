<?php

namespace App\Confessions;

use Illuminate\Http\UploadedFile;

/**
 * A picture that came with a confession.
 *
 * A photo file also hides where it was taken and on which phone. Drawing the
 * picture again leaves all of that out, so it's never saved (SPEC.md, section 5).
 */
final readonly class Picture
{
    /**
     * The page's script makes every picture this small before sending it.
     */
    public const MAX_PIXELS = 1_500_000;

    private const QUALITY = 80;

    private function __construct(
        public string $jpeg,
        public int $width,
        public int $height,
        /** Of the file as it was sent, to recognize it when it's sent again. */
        public string $fingerprint,
    ) {}

    /**
     * Null when the file isn't a picture that the page's script made.
     */
    public static function from(UploadedFile $file): ?self
    {
        $sent = $file->isValid() ? $file->getContent() : '';
        [$width, $height, $type] = @getimagesizefromstring($sent) ?: [0, 0, null];

        // Check this before opening it. A tiny file can unpack into a picture so big
        // that the server runs out of memory.
        if ($type !== IMAGETYPE_JPEG || $width * $height > self::MAX_PIXELS) {
            return null;
        }

        $picture = @imagecreatefromstring($sent);

        if ($picture === false) {
            return null;
        }

        ob_start();
        imagejpeg($picture, quality: self::QUALITY);

        return new self(ob_get_clean(), $width, $height, hash('sha256', $sent));
    }
}
