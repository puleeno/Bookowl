<?php

declare(strict_types=1);

return [
    'sync' => [
        'app_id' => getenv('NHANH_SYNC_APP_ID') ?: '',
        'business_id' => getenv('NHANH_SYNC_BUSINESS_ID') ?: '',
        'access_token' => getenv('NHANH_SYNC_ACCESS_TOKEN') ?: '',
        'page_size' => (int) (getenv('NHANH_SYNC_PAGE_SIZE') ?: 100),
        'window_days' => 31,
        'max_pages' => 20,
    ],

    'webhooks' => [
        'path' => '/nhanh/webhooks',
        'verify_token' => getenv('NHANH_WEBHOOK_VERIFY_TOKEN') ?: '',
        'targets' => [],
        'max_attempts' => 3,
    ],
];