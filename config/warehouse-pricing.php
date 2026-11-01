<?php

declare(strict_types=1);

return [
    // Prefix bảng. PW_TABLE_PREFIX là prefix chung của app (bow_ trong .env).
    'table_prefix' => getenv('WAREHOUSE_PRICING_TABLE_PREFIX') ?: (getenv('PW_TABLE_PREFIX') ?: 'bow_'),

    // Business mặc định cho API public khi request không truyền business_id.
    'business_id' => getenv('WAREHOUSE_PRICING_BUSINESS_ID') ?: '',

    'currency' => getenv('WAREHOUSE_PRICING_CURRENCY') ?: 'VND',

    // Làm tròn khi tính giá theo công thức (khi không có quy tắc riêng):
    // none | nearest_1000 | nearest_5000 | nearest_10000
    'rounding' => getenv('WAREHOUSE_PRICING_ROUNDING') ?: 'nearest_1000',

    'export' => [
        'per_page_default' => 50,
        'per_page_max' => 200,
    ],

    'resolve' => [
        // Số query tối đa cho 1 lần POST /api/warehouse-pricing/resolve (bulk).
        'bulk_max' => 500,
    ],
];
