<?php

declare(strict_types=1);

return [
    'table_prefix' => getenv('BOOK_CATALOG_TABLE_PREFIX') ?: (getenv('PW_TABLE_PREFIX') ?: 'pw_'),

    'headless' => [
        'business_id' => getenv('BOOK_CATALOG_HEADLESS_BUSINESS_ID') ?: '',
    ],

    /*
     * AI normalization via Groq.
     *
     * Worker scans records where ai_audit=false AND manual_audit=false and
     * calls Groq to standardize product info. When manual_audit=true the
     * record is excluded from AI tools and is reserved for manual editing
     * only (highest priority).
     *
     * Missing api_key disables the feature entirely.
     */
    'groq' => [
        'api_key' => getenv('GROQ_API_KEY') ?: '',
        'model' => getenv('GROQ_MODEL') ?: '',
        'base_url' => getenv('GROQ_BASE_URL') ?: '',
        'timeout' => (int) (getenv('GROQ_TIMEOUT') ?: 30),
    ],
];