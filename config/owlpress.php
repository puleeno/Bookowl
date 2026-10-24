<?php

declare(strict_types=1);

return [
    'table_prefix' => getenv('OWLPRESS_TABLE_PREFIX') ?: (getenv('PW_TABLE_PREFIX') ?: 'pw_'),

    'route_prefix' => getenv('OWLPRESS_ROUTE_PREFIX') ?: '/owlpress',

    'theme' => [
        'default' => getenv('OWLPRESS_THEME_DEFAULT') ?: 'timeless',
        'allowed' => ['timeless', 'amber', 'blue', 'emerald', 'rose', 'dark'],
    ],

    'headless' => [
        'business_id' => getenv('OWLPRESS_HEADLESS_BUSINESS_ID') ?: '',
    ],
];
