<?php

declare(strict_types=1);

return [
    // Prefix bảng. PW_TABLE_PREFIX là prefix chung của app (bow_ trong .env).
    'table_prefix' => getenv('BOOK_POSITION_TABLE_PREFIX') ?: (getenv('PW_TABLE_PREFIX') ?: 'bp_'),

    // Business mặc định cho API khi request không truyền business_id.
    'business_id' => getenv('BOOK_POSITION_BUSINESS_ID') ?: '',

    // Trang mặc định / tối đa khi phân trang danh sách.
    'per_page_default' => 100,
    'per_page_max' => 1000,
];
