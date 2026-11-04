<?php

declare(strict_types=1);

return [
    'table_prefix' => getenv('OWLPRESS_TABLE_PREFIX') ?: (getenv('PW_TABLE_PREFIX') ?: 'pw_'),

    'headless' => [
        'business_id' => getenv('OWLPRESS_HEADLESS_BUSINESS_ID') ?: '',
    ],

    'route_prefix' => getenv('OWLPRESS_ROUTE_PREFIX') ?: '/owlpress',

    'domain' => [
        'suffix' => getenv('OWLPRESS_DOMAIN_SUFFIX') ?: 'owlpress.vn',
        'custom_domain_allowed' => filter_var(getenv('OWLPRESS_CUSTOM_DOMAIN_ALLOWED'), FILTER_VALIDATE_BOOLEAN) ?: false,
    ],

    'theme' => [
        'default' => getenv('OWLPRESS_THEME_DEFAULT') ?: 'timeless',
        'allowed' => ['timeless', 'amber', 'blue', 'emerald', 'rose', 'dark'],
    ],

    'ssl' => [
        'enabled' => filter_var(getenv('OWLPRESS_SSL_ENABLED'), FILTER_VALIDATE_BOOLEAN) ?: true,
        'provider' => getenv('OWLPRESS_SSL_PROVIDER') ?: 'letsencrypt',
    ],

    'store' => [
        'default_per_page' => (int) (getenv('OWLPRESS_STORE_PER_PAGE') ?: 20),
        'max_per_page' => (int) (getenv('OWLPRESS_STORE_MAX_PER_PAGE') ?: 100),
    ],
];
