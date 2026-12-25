<?php

/*
 * The limits from SPEC.md, section 2. If you change one, change the matching
 * check on the confessions table too (section 10), or the database will refuse
 * what the site accepts.
 */

return [

    'name_max' => (int) (env('NAME_MAX') ?: 40),

    'confession_max' => (int) (env('CONFESSION_MAX') ?: 5000),

    // Pictures in one confession, from 0 (no pictures) to 10. PHP takes at most 20
    // files at once and drops the rest without a word.
    'pictures_max' => is_numeric(env('PICTURES_MAX')) ? min(10, max(0, (int) env('PICTURES_MAX'))) : 4,

    // Room for all pictures together. When it's full, people can still send words.
    // Supabase's free plan stops saving anything at 500 MB.
    'pictures_room_mb' => (int) (env('PICTURES_ROOM_MB') ?: 350),

];
