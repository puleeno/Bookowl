<?php

declare(strict_types=1);

return [
    'enabled' => (bool) (getenv('NHANH_API_ENABLED') ?: true),

    'secret_key' => getenv('NHANH_API_SECRET_KEY') ?: '',

    'token_ttl' => (int) (getenv('NHANH_API_TOKEN_TTL') ?: 31536000),

    'rate_limit' => [
        'max' => (int) (getenv('NHANH_API_RATE_MAX') ?: 150),
        'window' => (int) (getenv('NHANH_API_RATE_WINDOW') ?: 30),
    ],

    'hosts' => [
        'pos' => [
            'prefix' => '/pos',
        ],
        'vpage' => [
            'prefix' => '/vpage',
        ],
        'ship' => [
            'prefix' => '/ship',
        ],
        'affiliate' => [
            'prefix' => '/affiliate',
        ],
    ],

    'affiliate' => [
        'share_base_url' => getenv('NHANH_AFFILIATE_SHARE_URL') ?: '',
    ],
];