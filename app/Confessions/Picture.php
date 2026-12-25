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

        // Check this before opening it. A tiny file can unpack into a picture so big
        // that the server runs out of memory.
        if ((@getimagesizefromstring($sent)[2] ?? null) !== IMAGETYPE_JPEG || self::mostPixels($sent) > self::MAX_PIXELS) {
            return null;
        }

        $picture = @imagecreatefromstring($sent);

        if ($picture === false) {
            return null;
        }

        ob_start();
        imagejpeg($picture, quality: self::QUALITY);

        return new self(ob_get_clean(), imagesx($picture), imagesy($picture), hash('sha256', $sent));
    }

    /**
     * The most pixels that this JPEG could unpack into. One that was made to do harm can
     * give several sizes, and the one that getimagesize() finds isn't always the one that
     * counts when it's opened. So this looks at every size in the file.
     */
    private static function mostPixels(string $jpeg): int
    {
        // A marker, the length of this part, bits per color, height, width and the number of
        // colors. The lookahead finds the ones that overlap too.
        preg_match_all('/\xFF[\xC0-\xC3\xC5-\xC7\xC9-\xCB\xCD-\xCF](?=(..).(....)(.))/s', $jpeg, $found, PREG_SET_ORDER);
        $most = 0;

        foreach ($found as [, $length, $size, $colors]) {
            // In a real one the length fits the colors. The same bytes can turn up by
            // accident, for example in a phone's color profile.
            if (unpack('n', $length)[1] === 8 + 3 * ord($colors)) {
                $most = max($most, array_product(unpack('n2', $size)));
            }
        }

        return $most;
    }
}
