<?php

namespace Tests;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A picture that came with a confession. Nobody can send one anymore, but the ones from
 * before still show, so the tests put them in the table themselves.
 */
final class OldPicture
{
    /**
     * Returns the picture's address.
     */
    public static function add(int $confession, int $width = 40, int $height = 30): string
    {
        ob_start();
        imagejpeg(imagecreatetruecolor($width, $height));
        $jpeg = ob_get_clean();

        DB::table('pictures')->insert([
            'id' => $id = (string) Str::uuid(),
            'confession_id' => $confession,
            'position' => DB::table('pictures')->where('confession_id', $confession)->count() + 1,
            'width' => $width,
            'height' => $height,
            'jpeg' => '\x'.bin2hex($jpeg),
        ]);

        return "/pictures/{$id}";
    }
}
