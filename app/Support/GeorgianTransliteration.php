<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Prepares Georgian text for {@see Str::slug()}.
 *
 * Laravel's ASCII map turns U+10E7 into "y". This project's slugs already romanize
 * U+10E5 as "q" (see SlugTest). The 2002 national romanization writes U+10E7 as q'.
 * Slugs drop the apostrophe, so new slugs use "q" for that letter as well. Only a
 * blank slug is generated; stored slugs are left as they are.
 */
final class GeorgianTransliteration
{
    public static function prepare(string $text): string
    {
        return str_replace("\u{10E7}", 'q', $text);
    }
}
