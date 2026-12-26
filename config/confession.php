<?php

/*
 * The limits from SPEC.md, section 2. If you change one, change the matching
 * check on the confessions table too (section 10), or the database will refuse
 * what the site accepts.
 */

return [

    'name_max' => (int) (env('NAME_MAX') ?: 40),

    'confession_max' => (int) (env('CONFESSION_MAX') ?: 5000),

];
