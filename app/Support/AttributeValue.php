<?php

namespace App\Support;

use App\Services\PriceFormatter;
use Illuminate\Support\Facades\Lang;

/**
 * A classified attribute as shown on the public detail page: a locale-formatted number
 * and a translated unit when the category schema names one (km, m2, ...).
 */
final class AttributeValue
{
    public static function text(mixed $value, ?string $unit): string
    {
        $text = is_numeric($value)
            ? app(PriceFormatter::class)->number((float) $value)
            : (string) $value;

        if ($unit === null || $unit === '') {
            return $text;
        }

        $key = 'units.'.$unit;

        return $text.' '.(Lang::has($key) ? __($key) : $unit);
    }
}
