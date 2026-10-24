<?php

declare(strict_types=1);

return [
    'table_prefix' => getenv('BOOK_AUCTION_TABLE_PREFIX') ?: (getenv('PW_TABLE_PREFIX') ?: 'pw_'),

    'headless' => [
        'business_id' => getenv('BOOK_AUCTION_HEADLESS_BUSINESS_ID') ?: '',
    ],

    'auction' => [
        'bid_step_min' => 10000,
        'auto_extend_minutes' => 5,
    ],
];
