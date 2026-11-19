<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | WooCommerce iOS app compatibility
    |--------------------------------------------------------------------------
    |
    | When enabled, the module exposes /wp-json/wc/v3 REST endpoints and
    | cookie-nonce authentication so the official WooCommerce iOS app can
    | log in to this store and track orders / sales without a custom app.
    |
    */

    'enabled' => env('WOOCOMMERCE_APP_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Domains that are allowed to use the WooCommerce app
    |--------------------------------------------------------------------------
    |
    | List of hostnames (without scheme) that are approved for WooCommerce
    | app login. Leave empty to allow all domains.
    |
    | Example: ['sachcugiare.com', 'www.sachcugiare.com']
    |
    */

    'enabled_domains' => [],

    /*
    |--------------------------------------------------------------------------
    | Table prefix
    |--------------------------------------------------------------------------
    */

    'table_prefix' => env('PW_TABLE_PREFIX', 'pw_'),

    /*
    |--------------------------------------------------------------------------
    | CORS origins allowed for the WooCommerce app
    |--------------------------------------------------------------------------
    */

    'cors_origins' => [
        'https://sachcugiare.com',
        'http://sachcugiare.com',
    ],

    /*
    |--------------------------------------------------------------------------
    | Store name displayed in the WooCommerce app
    |--------------------------------------------------------------------------
    */

    'store_name' => env('WOOCOMMERCE_APP_STORE_NAME', 'Sách Của Giá'),

];
