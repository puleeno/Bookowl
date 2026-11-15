<?php

declare(strict_types=1);

return [
    'table_prefix' => getenv('OWLROYALTY_TABLE_PREFIX') ?: (getenv('PW_TABLE_PREFIX') ?: 'pw_'),

    'headless' => [
        'business_id' => getenv('OWLROYALTY_HEADLESS_BUSINESS_ID') ?: (getenv('BOOKPRESS_HEADLESS_BUSINESS_ID') ?: ''),
    ],

    'route_prefix' => getenv('OWLROYALTY_ROUTE_PREFIX') ?: '/owlroyalty',

    'currency' => [
        'default_label' => getenv('OWLROYALTY_DEFAULT_CURRENCY_LABEL') ?: 'xu',
        'default_symbol' => getenv('OWLROYALTY_DEFAULT_CURRENCY_SYMBOL') ?: '🪙',
        'default_points_per_currency' => (int) (getenv('OWLROYALTY_DEFAULT_POINTS_PER_CURRENCY') ?: 1000),
    ],

    'redemption' => [
        'min_points_default' => (int) (getenv('OWLROYALTY_MIN_REDEMPTION_POINTS') ?: 1000),
        'auto_confirm_hours' => (int) (getenv('OWLROYALTY_AUTO_CONFIRM_HOURS') ?: 24),
        'auto_complete_days' => (int) (getenv('OWLROYALTY_AUTO_COMPLETE_DAYS') ?: 7),
    ],

    'tier' => [
        'thresholds' => [
            'bronze' => 0,
            'silver' => 10000,
            'gold' => 100000,
            'platinum' => 500000,
            'diamond' => 1000000,
        ],
    ],
];