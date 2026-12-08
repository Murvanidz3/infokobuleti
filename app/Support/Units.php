<?php

namespace App\Support;

use App\Services\PriceFormatter;

/**
 * Display units for measurements stored in a fixed base (square metres, metres).
 */
final class Units
{
    public static function area(?float $squareMetres): ?string
    {
        if ($squareMetres === null) {
            return null;
        }

        return app(PriceFormatter::class)->number($squareMetres).' '.__('units.sqm');
    }

    /**
     * Metres, or kilometres once the distance reaches 1 km (1 961 m is 1.96 km).
     */
    public static function distance(?int $meters): ?string
    {
        if ($meters === null) {
            return null;
        }

        $formatter = app(PriceFormatter::class);

        if ($meters >= 1000) {
            return $formatter->number($meters / 1000).' '.__('units.km');
        }

        return $formatter->number($meters).' '.__('units.m');
    }
}
