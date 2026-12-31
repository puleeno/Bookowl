<?php

declare(strict_types=1);

/**
 * SSL / web-proxy configuration.
 *
 * Driver selection (strategy pattern):
 *   - local / development / testing  => "openssl" (self-signed via openssl CLI)
 *   - everything else                => "letsencrypt" (certbot certificates)
 *
 * Override explicitly with SSL_DRIVER=openssl|letsencrypt.
 */
$appEnv = getenv('APP_ENV');
if ($appEnv === false || $appEnv === '') {
    $appEnv = defined('APP_ENV') ? (string) constant('APP_ENV') : 'local';
}
$appEnv = strtolower($appEnv);
$isLocalEnv = in_array($appEnv, ['local', 'development', 'dev', 'testing', 'test'], true);

$projectRoot = dirname(__DIR__);

return [
    'env' => $appEnv,
    'is_local' => $isLocalEnv,

    'driver' => getenv('SSL_DRIVER') ?: ($isLocalEnv ? 'openssl' : 'letsencrypt'),

    'local' => [
        'cert_dir' => getenv('SSL_LOCAL_CERT_DIR') ?: $projectRoot . '/storage/ssl/local',
        'common_name' => getenv('SSL_LOCAL_CN') ?: 'localhost',
        'days' => (int) (getenv('SSL_LOCAL_DAYS') ?: 365),
        'key_bits' => (int) (getenv('SSL_LOCAL_KEY_BITS') ?: 2048),
        // Extra SAN entries for the self-signed certificate.
        'domains' => array_values(array_filter(array_map(
            'trim',
            explode(',', getenv('SSL_LOCAL_DOMAINS') ?: 'localhost,*.bookowl.localhost,ocu.bookowl.localhost,ocu.bookpress.localhost,sachcugiare.localhost,chosachcu.localhost,cheephub.localhost,market.bookowl.localhost')
        ))),
    ],

    'letsencrypt' => [
        'live_dir' => getenv('SSL_LE_LIVE_DIR') ?: '/etc/letsencrypt/live',
        'webroot' => getenv('SSL_LE_WEBROOT') ?: '/var/www/certbot/webroot',
        'email' => getenv('SSL_LE_EMAIL') ?: 'admin@bookowl.org',
        'issue_if_missing' => filter_var(getenv('SSL_LE_ISSUE') ?: 'false', FILTER_VALIDATE_BOOLEAN),
    ],

    'nginx' => [
        'upstream' => getenv('NGINX_UPSTREAM') ?: '127.0.0.1:8080',

        // Local nginx (run with `nginx -c ...`; ports <1024 need sudo).
        'local_http_port' => (int) (getenv('NGINX_HTTP_PORT') ?: 80),
        'local_https_port' => (int) (getenv('NGINX_HTTPS_PORT') ?: 443),
        'local_output_dir' => getenv('NGINX_LOCAL_OUTPUT_DIR') ?: $projectRoot . '/storage/nginx/local',

        // Production nginx (system paths).
        'prod_output_dir' => getenv('NGINX_PROD_OUTPUT_DIR') ?: '/etc/nginx',
        'prod_live_source' => $projectRoot . '/deploy/nginx/live',
    ],
];
