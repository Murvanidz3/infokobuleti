<?php

return [
    /*
    | Address search on the add-listing map. "nominatim" (OpenStreetMap, free, max 1 request per
    | second) or "fake" (fixed addresses, for local work and tests).
    */
    'geocoder' => [
        'driver' => env('GEOCODER_DRIVER', 'nominatim'),
        'url' => env('NOMINATIM_URL', 'https://nominatim.openstreetmap.org/search'),
        'user_agent' => env('NOMINATIM_USER_AGENT', 'infokobuleti.com (contact@infokobuleti.com)'),
        // west, north, east, south: Kobuleti municipality.
        'viewbox' => [41.62, 41.95, 42.15, 41.62],
    ],
];
