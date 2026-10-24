<?php

declare(strict_types=1);

return [
    'table_prefix' => getenv('BOOK_RENTAL_TABLE_PREFIX') ?: (getenv('PW_TABLE_PREFIX') ?: 'pw_'),

    'headless' => [
        'business_id' => getenv('BOOK_RENTAL_HEADLESS_BUSINESS_ID') ?: '',
    ],
];
