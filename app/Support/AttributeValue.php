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
    public static function text(mixed $value, ?string $unit = null, ?string $key = null): string
    {
        $text = self::isYearKey($key)
            ? self::plain($value)
            : (is_numeric($value) ? app(PriceFormatter::class)->number((float) $value) : (string) $value);

        if ($unit === null || $unit === '') {
            return $text;
        }

        $unitKey = 'units.'.$unit;

        return $text.' '.(Lang::has($unitKey) ? __($unitKey) : $unit);
    }

    /**
     * Year, build year, and the same shape of attribute. These are calendar years, so a
     * thousands separator ("2 016", "2,016") is wrong in every locale.
     */
    public static function isYearKey(?string $key): bool
    {
        $key = strtolower(trim((string) $key));

        return $key === 'year' || str_ends_with($key, '_year') || str_starts_with($key, 'year_');
    }

    public static function plain(mixed $value): string
    {
        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            return (string) (int) $value;
        }

        if (is_string($value)) {
            $stripped = str_replace([' ', "\u{00A0}", "\u{202F}", ','], '', trim($value));

            if (preg_match('/^\d+$/', $stripped) === 1) {
                return $stripped;
            }
        }

        return (string) $value;
    }

    /**
     * Show year attributes as plain digits. Accepts the stored map or Filament's key-value rows.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    public static function present(array $values): array
    {
        if (self::isKeyValueRows($values)) {
            return array_map(function (mixed $row): mixed {
                if (! is_array($row) || ! is_string($row['key'] ?? null) || ! self::isYearKey($row['key'])) {
                    return $row;
                }

                $row['value'] = self::plain($row['value'] ?? null);

                return $row;
            }, $values);
        }

        foreach ($values as $key => $value) {
            if (is_string($key) && self::isYearKey($key)) {
                $values[$key] = self::plain($value);
            }
        }

        return $values;
    }

    /**
     * Persist a year as an integer so attribute filters keep matching jsonb numbers.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    public static function store(array $values): array
    {
        if (self::isKeyValueRows($values)) {
            return array_map(function (mixed $row): mixed {
                if (! is_array($row) || ! is_string($row['key'] ?? null) || ! self::isYearKey($row['key'])) {
                    return $row;
                }

                $plain = self::plain($row['value'] ?? null);
                $row['value'] = preg_match('/^\d+$/', $plain) === 1 ? (int) $plain : $row['value'];

                return $row;
            }, $values);
        }

        foreach ($values as $key => $value) {
            if (! is_string($key) || ! self::isYearKey($key)) {
                continue;
            }

            $plain = self::plain($value);

            if (preg_match('/^\d+$/', $plain) === 1) {
                $values[$key] = (int) $plain;
            }
        }

        return $values;
    }

    /**
     * @param  array<array-key, mixed>  $values
     */
    private static function isKeyValueRows(array $values): bool
    {
        $first = reset($values);

        return is_array($first) && array_key_exists('key', $first) && array_key_exists('value', $first);
    }
}
