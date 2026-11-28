<?php

/*
|--------------------------------------------------------------------------
| Abonamente și limite
|--------------------------------------------------------------------------
|
| Limitele vin din tabelul „Planuri și limite” din planul îmbunătățit.
| Fiecare limită lunară se resetează pe 1 ale lunii. O valoare null
| înseamnă „fără limită”. Prețurile sunt în euro, fără TVA.
|
| Cheile din „limits” corespund funcțiilor (features) din config/seo.php.
|
*/

return [

    'default' => 'free',

    'plans' => [

        'free' => [
            'name' => 'Gratuit',
            'price_eur' => 0,
            'limits' => [
                'projects' => 1,
                'tracked_keywords' => 0,
                'keyword_lookups' => 10,
                'backlink_reports' => 2,
                'audit_pages' => 100,
            ],
        ],

        'start' => [
            'name' => 'Start',
            'price_eur' => 9.99,
            'limits' => [
                'projects' => 1,
                'tracked_keywords' => 100,
                'keyword_lookups' => 50,
                'backlink_reports' => 10,
                'audit_pages' => 2000,
            ],
        ],

        'pro' => [
            'name' => 'Pro',
            'price_eur' => 19.99,
            'limits' => [
                'projects' => 3,
                'tracked_keywords' => 300,
                'keyword_lookups' => 150,
                'backlink_reports' => 30,
                'audit_pages' => 10000,
            ],
        ],

        'agency' => [
            'name' => 'Agenție',
            'price_eur' => 39.99,
            'limits' => [
                'projects' => 10,
                'tracked_keywords' => 1000,
                'keyword_lookups' => 300,
                'backlink_reports' => 60,
                'audit_pages' => 20000,
            ],
        ],

    ],

];
