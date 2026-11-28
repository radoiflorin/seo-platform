<?php

return [

    /*
    | Furnizorul de date SEO: "dataforseo" în producție, "fake" pentru
    | dezvoltare locală și teste (date inventate, cost 0).
    */
    'provider' => env('SEO_PROVIDER', 'fake'),

    /*
    | Plafonul global zilnic, în dolari, pe tot contul DataForSEO. Când e
    | atins, platforma răspunde doar din cache până a doua zi (UTC) și
    | trimite o alertă în log. Protejează soldul de o eroare de cod.
    */
    'daily_budget_usd' => (float) env('SEO_DAILY_BUDGET_USD', 5),

    /*
    | Cât timp păstrăm un răspuns în cache, pe funcție, în ore. Un răspuns
    | din cache nu costă nimic și nu consumă din limita utilizatorului.
    */
    'cache_ttl_hours' => [
        'keyword_lookups' => (int) env('SEO_CACHE_TTL_KEYWORDS', 24 * 30),
    ],

    /*
    | Piețele pe care le oferim la lansare. Codurile de locație sunt cele
    | din DataForSEO (GET /v3/dataforseo_labs/locations_and_languages).
    */
    'markets' => [
        'ro' => ['label' => 'România', 'location_code' => 2642, 'language_code' => 'ro'],
        'md' => ['label' => 'Moldova', 'location_code' => 2498, 'language_code' => 'ro'],
        'bg' => ['label' => 'Bulgaria', 'location_code' => 2100, 'language_code' => 'bg'],
        'hu' => ['label' => 'Ungaria', 'location_code' => 2348, 'language_code' => 'hu'],
        'us' => ['label' => 'SUA', 'location_code' => 2840, 'language_code' => 'en'],
        'gb' => ['label' => 'Marea Britanie', 'location_code' => 2826, 'language_code' => 'en'],
    ],

    'default_market' => 'ro',

    'dataforseo' => [
        'base_url' => env('DATAFORSEO_BASE_URL', 'https://api.dataforseo.com/v3'),
        'login' => env('DATAFORSEO_LOGIN'),
        'password' => env('DATAFORSEO_PASSWORD'),
        'timeout' => (int) env('DATAFORSEO_TIMEOUT', 60),
    ],

];
