<?php

/*
 * Makes the logos for the top of the pages (SPEC.md, section 8) from the big one in
 * assets/logo. Visitors never run this. After a change of the logo, make them again:
 *
 * php resources/logo.php
 */

const BIG = __DIR__.'/../assets/logo/logo_2300by832.png';
const PAGES = __DIR__.'/../public';

// The part of the big one that isn't empty.
const LEFT = 80;
const TOP = 80;
const WIDTH = 2140;
const HEIGHT = 672;

// Sharp at 160 px on a phone that shows three pixels for each one.
const SMALL_WIDTH = 480;
const QUALITY = 90;

// The big one has faint specks around its lines. 127 is see-through and 0 is solid.
const SPECKS_FROM = 100;

// On a dark page, the black parts get the color of the text there. The arrow stays silver.
const LIGHT_INK = [0xF1, 0xF4, 0xF7];
const SILVER_FROM = 0x80;

$big = imagecreatefrompng(BIG);

foreach (['logo-for-light.webp' => false, 'logo-for-dark.webp' => true] as $name => $isForDark) {
    $logo = emptyPicture(WIDTH, HEIGHT);

    for ($x = 0; $x < WIDTH; $x++) {
        for ($y = 0; $y < HEIGHT; $y++) {
            $color = imagecolorsforindex($big, imagecolorat($big, LEFT + $x, TOP + $y));

            if ($color['alpha'] < SPECKS_FROM) {
                $rgb = [$color['red'], $color['green'], $color['blue']];
                imagesetpixel($logo, $x, $y, imagecolorallocatealpha($logo, ...($isForDark ? lighter($rgb) : $rgb), alpha: $color['alpha']));
            }
        }
    }

    $height = (int) round(SMALL_WIDTH * HEIGHT / WIDTH);
    $small = emptyPicture(SMALL_WIDTH, $height);
    imagecopyresampled($small, $logo, 0, 0, 0, 0, SMALL_WIDTH, $height, WIDTH, HEIGHT);
    imagewebp($small, PAGES."/{$name}", QUALITY);

    echo $name, ': ', SMALL_WIDTH, ' by ', $height, ' px, ', filesize(PAGES."/{$name}"), ' bytes', PHP_EOL;
}

function emptyPicture(int $width, int $height): GdImage
{
    $picture = imagecreatetruecolor($width, $height);
    // Keep the see-through parts. Without this, they turn black.
    imagealphablending($picture, false);
    imagesavealpha($picture, true);
    imagefill($picture, 0, 0, imagecolorallocatealpha($picture, 0, 0, 0, 127));

    return $picture;
}

/**
 * Black becomes light, silver stays, and the pixels where they meet still fade from one to
 * the other.
 *
 * @param  array{int, int, int}  $rgb
 * @return array{int, int, int}
 */
function lighter(array $rgb): array
{
    $silver = min(1, max($rgb) / SILVER_FROM);

    return array_map(
        fn (int $was, int $light): int => (int) round($light * (1 - $silver) + $was * $silver),
        $rgb,
        LIGHT_INK,
    );
}
