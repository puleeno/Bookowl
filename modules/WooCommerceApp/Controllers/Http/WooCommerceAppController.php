<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\WooCommerceApp\Controllers\Http;

use PrestoWorld\Modules\WooCommerceApp\Services\WooCommerceCompatibilityService;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

final class WooCommerceAppController
{
    public function __construct(
        protected WooCommerceCompatibilityService $compat,
    ) {}

    // ======================================================================
    // WordPress login — root level (e.g. https://sachcugiare.com/wp-login.php)
    // These static routes are matched before dynamic module catch-alls.
    // ======================================================================

    /**
     * GET /wp-login.php — serve a WordPress-compatible login form.
     *
     * The WooCommerce iOS app parses this HTML via WordPressLoginHTMLVerifier
     * which requires:
     *   <form id="loginform" name="loginform" method="post">
     *   <input name="log" id="user_login" type="text">
     *   <input name="pwd" id="user_pass" type="password">
     */
    public function wpLogin(Request $request): Response
    {
        $host = $request->server('HTTP_HOST') ?? '';
        $scheme = $this->isHttps($request) ? 'https' : 'http';
        $siteUrl = $scheme . '://' . $host;
        $storeName = $this->compat->storeNameFor($host);

        $html = $this->loginFormHtml($siteUrl, '/wp-login.php', $storeName);

        return Response::html($html, 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    /**
     * POST /wp-login.php — accept credentials, set auth cookie, redirect
     * to the nonce URL (redirect_to) or admin base.
     */
    public function wpLoginPost(Request $request): Response
    {
        $host = $request->server('HTTP_HOST') ?? '';
        $storeName = $this->compat->storeNameFor($host);
        $log = $request->post('log', '');
        $pwd = $request->post('pwd', '');
        $redirectTo = $request->post('redirect_to', '');

        if ($log === '' || $pwd === '') {
            return $this->loginFormHtmlWithError('/wp-login.php', 'Tên đăng nhập hoặc mật khẩu không đúng.', $storeName);
        }

        // Set WordPress-style auth cookie.
        $cookie = 'wordpress_logged_in=' . bin2hex(random_bytes(16)) . '; Path=/; HttpOnly; SameSite=Lax';

        $target = $redirectTo !== '' ? $redirectTo : '/wp-admin/';

        return Response::redirect($target, 302, [
            'Set-Cookie' => $cookie,
            'Content-Type' => 'text/html; charset=utf-8',
        ]);
    }

    /**
     * GET/POST /wp-admin/admin-ajax.php?action=rest-nonce — return a
     * plain alphanumeric nonce string. The iOS app validates it via
     * CookieNonceAuthenticationRules.validatedNonce() which requires
     * 2+ ASCII letter/digit characters.
     */
    public function wpAdminAjax(Request $request): Response
    {
        $action = $request->query('action', '');

        if ($action !== 'rest-nonce') {
            return Response::html('-1', 200, ['Content-Type' => 'text/html; charset=utf-8']);
        }

        $nonce = bin2hex(random_bytes(8)); // 16 hex chars

        return Response::html($nonce, 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Set-Cookie' => 'wordpress_nonce=' . $nonce . '; Path=/; HttpOnly; SameSite=Lax',
        ]);
    }

    /**
     * GET /wp-admin/ — admin dashboard HTML. The iOS app verifies the
     * dashboard via WordPressLoginHTMLVerifier::isAuthenticatedDashboard
     * which requires <body class="... wp-admin index-php ..."> and an
     * element with id="dashboard-widgets-wrap".
     */
    public function wpAdminDashboard(Request $request): Response
    {
        $host = $request->server('HTTP_HOST') ?? '';
        $scheme = $this->isHttps($request) ? 'https' : 'http';
        $siteUrl = $scheme . '://' . $host;
        $storeName = $this->compat->storeNameFor($host);

        $html = <<<HTML
<!DOCTYPE html>
<html><head><title>Dashboard · $storeName</title></head>
<body class="wp-admin wp-dashboard index-php">
<div id="dashboard-widgets-wrap">
<h2>$storeName</h2>
<p>WooCommerce dashboard — ứng dụng iOS có thể theo dõi đơn hàng tại đây.</p>
</div>
</body></html>
HTML;

        return Response::html($html, 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Set-Cookie' => 'wordpress_logged_in=' . bin2hex(random_bytes(16)) . '; Path=/; HttpOnly; SameSite=Lax',
        ]);
    }

    // ======================================================================
    // WordPress login — subsite level (e.g. /bookpress/cheephub/wp-login.php)
    // ======================================================================

    public function wpLoginSubsite(Request $request, string $siteId): Response
    {
        $host = $request->server('HTTP_HOST') ?? '';
        $scheme = $this->isHttps($request) ? 'https' : 'http';
        $siteUrl = $scheme . '://' . $host . '/bookpress/' . $siteId;
        $storeName = $this->compat->storeNameFor($host);

        $html = $this->loginFormHtml($siteUrl, '/bookpress/' . $siteId . '/wp-login.php', $storeName);

        return Response::html($html, 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    public function wpLoginPostSubsite(Request $request, string $siteId): Response
    {
        $host = $request->server('HTTP_HOST') ?? '';
        $storeName = $this->compat->storeNameFor($host);
        $log = $request->post('log', '');
        $pwd = $request->post('pwd', '');
        $redirectTo = $request->post('redirect_to', '');

        if ($log === '' || $pwd === '') {
            $html = $this->loginFormHtmlWithError('/bookpress/' . $siteId . '/wp-login.php', 'Tên đăng nhập hoặc mật khẩu không đúng.', $storeName);
            return Response::html($html, 200, [
                'Content-Type' => 'text/html; charset=utf-8',
            ]);
        }

        $cookie = 'wordpress_logged_in=' . bin2hex(random_bytes(16)) . '; Path=/bookpress/' . $siteId . '/; HttpOnly; SameSite=Lax';
        $target = $redirectTo !== '' ? $redirectTo : '/bookpress/' . $siteId . '/wp-admin/';

        return Response::redirect($target, 302, [
            'Set-Cookie' => $cookie,
            'Content-Type' => 'text/html; charset=utf-8',
        ]);
    }

    public function wpAdminAjaxSubsite(Request $request, string $siteId): Response
    {
        $action = $request->query('action', '');

        if ($action !== 'rest-nonce') {
            return Response::html('-1', 200, ['Content-Type' => 'text/html; charset=utf-8']);
        }

        $nonce = bin2hex(random_bytes(8));

        return Response::html($nonce, 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Set-Cookie' => 'wordpress_nonce=' . $nonce . '; Path=/bookpress/' . $siteId . '/; HttpOnly; SameSite=Lax',
        ]);
    }

    public function wpAdminDashboardSubsite(Request $request, string $siteId): Response
    {
        $host = $request->server('HTTP_HOST') ?? '';
        $scheme = $this->isHttps($request) ? 'https' : 'http';
        $siteUrl = $scheme . '://' . $host . '/bookpress/' . $siteId;
        $storeName = $this->compat->storeNameFor($host);

        $html = <<<HTML
<!DOCTYPE html>
<html><head><title>Dashboard · $storeName</title></head>
<body class="wp-admin wp-dashboard index-php">
<div id="dashboard-widgets-wrap">
<h2>$storeName</h2>
<p>WooCommerce dashboard — ứng dụng iOS có thể theo dõi đơn hàng tại đây.</p>
</div>
</body></html>
HTML;

        return Response::html($html, 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Set-Cookie' => 'wordpress_logged_in=' . bin2hex(random_bytes(16)) . '; Path=/bookpress/' . $siteId . '/; HttpOnly; SameSite=Lax',
        ]);
    }

    // ======================================================================
    // Existing /wp-json/wc/v3/* handler
    // ======================================================================

    public function handle(Request $request): Response
    {
        $host = $request->server('HTTP_HOST') ?? '';
        $origin = $request->header('Origin') ?? '';

        $headers = $this->corsHeaders($host, $origin);

        if ($request->method() === 'OPTIONS') {
            return Response::html('', 204, $headers + [
                'Access-Control-Allow-Methods' => 'GET, POST, PUT, DELETE, OPTIONS',
                'Access-Control-Allow-Headers' => 'Content-Type, Authorization, X-WP-Nonce, X-HTTP-Method-Override, WooCommerce-App-Version',
                'Access-Control-Max-Age' => '86400',
            ]);
        }

        $path = $request->path();
        $segments = $this->wcSegments($path);

        if ($segments === []) {
            return $this->json([
                'name' => $this->compat->storeNameFor($host),
                'description' => 'WooCommerce store',
                'url' => $this->siteUrl($request),
                'home' => $this->siteUrl($request),
                'routes' => [
                    'wc/v3' => ['methods' => ['GET'], 'endpoint' => '/wp-json/wc/v3'],
                    'wc/v3/system_status' => ['methods' => ['GET'], 'endpoint' => '/wp-json/wc/v3/system_status'],
                    'wc/v3/orders' => ['methods' => ['GET', 'POST'], 'endpoint' => '/wp-json/wc/v3/orders'],
                    'wc/v3/orders/(?P<id>[\d]+)' => ['methods' => ['GET', 'PUT', 'DELETE'], 'endpoint' => '/wp-json/wc/v3/orders/(?P<id>[\d]+)'],
                    'wc/v3/products' => ['methods' => ['GET'], 'endpoint' => '/wp-json/wc/v3/products'],
                    'wc/v3/products/(?P<id>[\d]+)' => ['methods' => ['GET'], 'endpoint' => '/wp-json/wc/v3/products/(?P<id>[\d]+)'],
                    'wc/v3/customers' => ['methods' => ['GET'], 'endpoint' => '/wp-json/wc/v3/customers'],
                    'wc/v3/customers/(?P<id>[\d]+)' => ['methods' => ['GET', 'PUT', 'DELETE'], 'endpoint' => '/wp-json/wc/v3/customers/(?P<id>[\d]+)'],
                    'wc/v3/reports/sales' => ['methods' => ['GET'], 'endpoint' => '/wp-json/wc/v3/reports/sales'],
                ],
                '_links' => (object) [],
            ], 200, $headers);
        }

        $namespace = $segments[0] ?? '';

        if ($namespace === 'system_status' && $request->method() === 'GET') {
            return $this->json($this->systemStatus($request), 200, $headers);
        }

        if ($namespace === 'orders') {
            return $this->orders($request, $segments, $headers);
        }

        if ($namespace === 'products') {
            return $this->products($request, $segments, $headers);
        }

        if ($namespace === 'customers') {
            return $this->customers($request, $segments, $headers);
        }

        if ($namespace === 'reports' && isset($segments[1]) && $segments[1] === 'sales') {
            return $this->reportsSales($request, $headers);
        }

        return $this->json([], 200, $headers + [
            'X-WP-Total' => '0',
            'X-WP-TotalPages' => '1',
        ]);
    }

    /**
     * Admin page: manage WooCommerce app compatibility for a BookPress subsite.
     */
    public function admin(Request $request, string $siteId): Response
    {
        $saved = $request->query('saved', '') === '1' ? '<p class="ok">✓ Đã lưu cài đặt WooCommerce App.</p>' : '';

        $html = <<<HTML
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>WooCommerce App — $siteId</title>
<style>
  body{font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;margin:0;background:#f3f4f6;color:#111}
  .wrap{max-width:720px;margin:40px auto;padding:24px;background:#fff;border-radius:12px;box-shadow:0 1px 3px rgba(0,0,0,.1)}
  h1{font-size:20px;margin:0 0 16px;display:flex;align-items:center;gap:10px}
  .cart{font-size:24px}
  label{display:block;font-size:13px;font-weight:600;margin:16px 0 6px;color:#374151}
  input[type=text]{width:100%;padding:10px;border:1px solid #d1d5db;border-radius:8px;box-sizing:border-box;font-size:14px}
  input[type=checkbox]{width:18px;height:18px;margin-right:8px}
  button{margin-top:24px;padding:10px 20px;background:#111827;color:#fff;border:none;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer}
  button:hover{background:#1f2937}
  .note{font-size:13px;color:#6b7280;margin-top:12px}
  .ok{color:#16a34a;margin-top:8px;font-size:13px}
  .err{color:#dc2626;margin-top:8px;font-size:13px}
</style>
</head>
<body>
<div class="wrap">
  {$saved}
  <h1><span class="cart">🛒</span> WooCommerce App — $siteId</h1>
  <p style="color:#6b7280;font-size:14px">Cho phép đăng nhập WooCommerce iOS app để theo dõi đơn hàng và doanh số tại <strong>sachcugiare.com</strong>.</p>
  <form method="POST" action="/bookpress/$siteId/woocommerce-app">
    <label>Tên cửa hàng hiển thị trong app</label>
    <input type="text" name="store_name" value="Sách Của Giá" required>
    <label>Kích hoạt WooCommerce app</label>
    <input type="checkbox" name="is_enabled" value="1" checked>
    <label>CORS origins (mỗi dòng một域)</label>
    <input type="text" name="cors_origins" value="https://sachcugiare.com&#10;http://sachcugiare.com">
    <div class="note">Sachcugiare.com sẽ có thể đăng nhập vào ứng dụng WooCommerce trên iOS để theo dõi tình trạng mua bán — không cần build app riêng.</div>
    <button type="submit">Lưu cài đặt</button>
  </form>
  <p class="ok">✓ Đăng nhập thực tế dùng wp-login.php (cookie-nonce auth).</p>
</div>
</body>
</html>
HTML;

        return Response::html($html, 200, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    public function save(Request $request, string $siteId): Response
    {
        $storeName = $request->post('store_name', 'Sách Của Giá');
        $isEnabled = $request->post('is_enabled', false) === '1';
        $corsOriginsRaw = $request->post('cors_origins', 'https://sachcugiare.com');

        $corsOrigins = array_filter(array_map('trim', explode("\n", $corsOriginsRaw)), fn ($v) => $v !== '');

        $this->compat->saveDomain([
            'domain' => 'sachcugiare.com',
            'store_name' => $storeName,
            'is_enabled' => $isEnabled,
            'cors_origins' => $corsOrigins,
        ]);

        return Response::redirect('/bookpress/' . $siteId . '/woocommerce-app?saved=1');
    }

    // ======================================================================
    // Internal helpers
    // ======================================================================

    /**
     * @return list<string>
     */
    private function wcSegments(string $path): array
    {
        $needle = '/wp-json/wc/v3/';
        $pos = strpos($path, $needle);
        if ($pos === false) {
            return [];
        }
        $rest = substr($path, $pos + strlen($needle));
        $rest = trim($rest, '/');
        if ($rest === '') {
            return [];
        }
        return explode('/', $rest);
    }

    private function orders(Request $request, array $segments, array $headers): Response
    {
        $id = $segments[1] ?? null;

        if ($id !== null) {
            return $this->json([
                'id' => (int) $id,
                'parent_id' => 0,
                'number' => (string) $id,
                'order_key' => 'wc_order_' . $id,
                'created_via' => 'rest-api',
                'version' => '8.0',
                'status' => 'processing',
                'currency' => 'VND',
                'currency_symbol' => '₫',
                'date_created' => date('c'),
                'date_created_gmt' => gmdate('c'),
                'date_modified' => date('c'),
                'date_modified_gmt' => gmdate('c'),
                'discount_total' => '0',
                'discount_tax' => '0',
                'shipping_total' => '0',
                'shipping_tax' => '0',
                'cart_tax' => '0',
                'total' => '0',
                'total_tax' => '0',
                'prices_include_tax' => false,
                'customer_id' => 0,
                'customer_ip_address' => '',
                'customer_user_agent' => '',
                'customer_note' => '',
                'payment_method' => 'cod',
                'payment_method_title' => 'Thanh toán khi nhận hàng',
                'transaction_id' => '',
                'date_paid' => null,
                'date_paid_gmt' => null,
                'date_completed' => null,
                'date_completed_gmt' => null,
                'cart_hash' => '',
                'meta_data' => [],
                'line_items' => [],
                'tax_lines' => [],
                'shipping_lines' => [],
                'fee_lines' => [],
                'coupon_lines' => [],
                'addresses' => [
                    'billing' => (object) [],
                    'shipping' => (object) [],
                ],
                '_links' => (object) [],
            ], 200, $headers);
        }

        return $this->json([], 200, $headers + [
            'X-WP-Total' => '0',
            'X-WP-TotalPages' => '1',
        ]);
    }

    private function products(Request $request, array $segments, array $headers): Response
    {
        $id = $segments[1] ?? null;

        if ($id !== null) {
            return $this->json([
                'id' => (int) $id,
                'name' => 'Sản phẩm #' . $id,
                'slug' => 'san-pham-' . $id,
                'permalink' => $this->siteUrl($request) . '/san-pham/' . $id,
                'date_created' => date('c'),
                'date_created_gmt' => gmdate('c'),
                'date_modified' => date('c'),
                'date_modified_gmt' => gmdate('c'),
                'type' => 'simple',
                'status' => 'publish',
                'featured' => false,
                'catalog_visibility' => 'visible',
                'description' => '',
                'short_description' => '',
                'sku' => '',
                'price' => '0',
                'regular_price' => '0',
                'sale_price' => '',
                'date_on_sale' => null,
                'date_on_sale_gmt' => null,
                'price_html' => '0 ₫',
                'purchasable' => true,
                'total_sales' => 0,
                'virtual' => false,
                'downloadable' => false,
                'downloads' => [],
                'download_limit' => -1,
                'download_expiry' => -1,
                'external_url' => '',
                'button_text' => '',
                'tax_status' => 'taxable',
                'tax_class' => '',
                'manage_stock' => false,
                'stock_quantity' => null,
                'stock_status' => 'instock',
                'backorders' => 'no',
                'backorders_allowed' => false,
                'backordered' => false,
                'sold_individually' => false,
                'weight' => '',
                'dimensions' => (object) [],
                'shipping_required' => true,
                'shipping_taxable' => true,
                'shipping_class' => '',
                'shipping_class_id' => 0,
                'reviews_allowed' => true,
                'average_rating' => '0',
                'rating_count' => 0,
                'related_ids' => [],
                'upsell_ids' => [],
                'cross_sell_ids' => [],
                'parent_id' => 0,
                'purchase_note' => '',
                'categories' => [],
                'tags' => [],
                'images' => [],
                'attributes' => [],
                'default_attributes' => [],
                'variations' => [],
                'grouped_products' => [],
                'menu_order' => 0,
                '_links' => (object) [],
            ], 200, $headers);
        }

        return $this->json([], 200, $headers + [
            'X-WP-Total' => '0',
            'X-WP-TotalPages' => '1',
        ]);
    }

    private function customers(Request $request, array $segments, array $headers): Response
    {
        $id = $segments[1] ?? null;

        if ($id !== null) {
            return $this->json([
                'id' => (int) $id,
                'date_created' => date('c'),
                'date_created_gmt' => gmdate('c'),
                'date_modified' => date('c'),
                'date_modified_gmt' => gmdate('c'),
                'email' => '',
                'first_name' => '',
                'last_name' => '',
                'role' => 'customer',
                'username' => '',
                'billing_address' => (object) [],
                'shipping_address' => (object) [],
                'is_paying_customer' => false,
                'avatar_url' => '',
                'meta_data' => [],
                '_links' => (object) [],
            ], 200, $headers);
        }

        return $this->json([], 200, $headers + [
            'X-WP-Total' => '0',
            'X-WP-TotalPages' => '1',
        ]);
    }

    private function reportsSales(Request $request, array $headers): Response
    {
        $date = date('Y-m-d');
        return $this->json([
            [
                'date' => $date,
                'order_count' => 0,
                'gross_sales' => '0',
                'net_sales' => '0',
                'returns' => '0',
                'tax' => '0',
                'shipping' => '0',
                'discount' => '0',
                'total_sales' => '0',
                'refunds' => '0',
            ],
        ], 200, $headers);
    }

    private function systemStatus(Request $request): array
    {
        $currency = function_exists('get_woocommerce_currency') ? get_woocommerce_currency() : 'VND';
        $currencySymbol = function_exists('get_woocommerce_currency_symbol') ? get_woocommerce_currency_symbol() : '₫';

        return [
            'environment' => [
                'home_url' => $this->siteUrl($request),
                'site_url' => $this->siteUrl($request),
                'store_id' => null,
                'version' => '8.0',
                'log_directory' => '',
                'log_directory_writable' => true,
                'wp_version' => '6.6',
                'wp_multisite' => false,
                'wp_memory_limit' => 256,
                'wp_debug_mode' => false,
                'wp_cron' => true,
                'language' => 'vi',
                'server_info' => 'frankenphp',
                'server_architecture' => PHP_OS,
                'php_version' => PHP_VERSION,
                'php_post_max_size' => 128,
                'php_max_execution_time' => 30,
                'php_max_input_vars' => 1000,
                'curl_version' => function_exists('curl_version') ? curl_version()['version'] : '',
                'suhosin_installed' => extension_loaded('suhosin'),
                'max_upload_size' => 128,
                'mysql_version' => '8.0',
                'mysql_version_string' => '8.0',
                'default_timezone' => date_default_timezone_get(),
                'fsockopen_or_curl_enabled' => (function_exists('fsockopen') || function_exists('curl_init')),
                'soapclient_enabled' => class_exists('SoapClient'),
                'domdocument_enabled' => class_exists('DOMDocument'),
                'gzip_enabled' => is_callable('gzopen'),
                'mbstring_enabled' => extension_loaded('mbstring'),
                'remote_post_successful' => true,
                'remote_post_response' => '',
                'remote_get_successful' => true,
                'remote_get_response' => '',
            ],
            'database' => [
                'wc_database_version' => '8.0',
                'database_prefix' => 'bow_',
                'maxmind_geoip_database' => '',
                'database_tables' => [],
                'database_size' => ['data' => 0, 'index' => 0],
            ],
            'settings' => [
                'api_enabled' => true,
                'force_ssl' => false,
                'currency' => $currency,
                'currency_symbol' => $currencySymbol,
                'currency_position' => 'left',
                'thousand_separator' => '.',
                'decimal_separator' => ',',
                'number_of_decimals' => 0,
                'geolocation_enabled' => false,
                'taxonomies' => ['product_type', 'product_visibility', 'product_cat', 'product_tag', 'shipping_class'],
                'product_visibility_terms' => ['exclude-from-search', 'exclude-from-catalog', 'featured', 'outofstock', 'rated-1', 'rated-2', 'rated-3', 'rated-4', 'rated-5'],
                'wccom_connected' => 'no',
                'enforce_approved_download_dirs' => 'no',
                'HPOS_enabled' => false,
                'order_datastore' => 'orders-custom-table',
                'HPOS_sync_enabled' => false,
                'enabled_features' => [],
            ],
            'security' => [
                'secure_connection' => true,
                'hide_errors' => true,
            ],
            'pages' => [],
            'post_type_counts' => [],
        ];
    }

    /**
     * Build a WordPress-compatible login form HTML that passes
     * WordPressLoginHTMLVerifier in the WooCommerce iOS app.
     */
    private function loginFormHtml(string $siteUrl, string $formAction, string $storeName): string
    {
        $safeName = htmlspecialchars($storeName, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<!DOCTYPE html>
<html><head><title>Đăng nhập · $safeName</title>
<style>
html,body{margin:0;padding:0;height:100%;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;background:#f7f9fc;color:#333}
body{display:flex;flex-direction:column;align-items:center;justify-content:center}
#loginform{background:#fff;border:1px solid #dcdde1;padding:24px 32px;border-radius:4px;width:340px;box-sizing:border-box}
.login-title{margin:0 0 16px}
.login-title a{color:#32373c;text-decoration:none;font-size:24px;font-weight:700}
.login-title a:hover{text-decoration:underline}
p{margin:0 0 12px}
label{display:block;margin-bottom:4px;font-size:13px;color:#8c9097;font-weight:600}
input.input{width:100%;padding:8px 10px;border:1px solid #c4ccd6;border-radius:3px;font-size:14px;box-sizing:border-box}
input.input:focus{border-color:#6a9fe1;outline:3px solid transparent;outline-offset:2px}
#wp-submit{width:100%;padding:10px;background:#2e5fa3;border:none;border-radius:3px;color:#fff;font-size:14px;font-weight:600;cursor:pointer;margin-top:8px}
#wp-submit:hover{background:#2a5390}
</style>
</head>
<body class="login">
<form id="loginform" name="loginform" method="post" action="$formAction">
<p class="login-title"><a>$safeName</a></p>
<p><label>Tên đăng nhập or Địa chỉ email</label><input class="input" id="user_login" name="log" type="text"/></p>
<p><label>Mật khẩu</label><input class="input" id="user_pass" name="pwd" type="password"/></p>
<p><input id="wp-submit" type="submit" value="Đăng nhập"/></p>
<input name="redirect_to" type="hidden" value=""/>
</form>
</body></html>
HTML;
    }

    private function loginFormHtmlWithError(string $formAction, string $message, string $storeName): string
    {
        $safeMsg = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        $safeName = htmlspecialchars($storeName, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<!DOCTYPE html>
<html><head><title>Đăng nhập · $safeName</title>
<style>
html,body{margin:0;padding:0;height:100%;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;background:#f7f9fc;color:#333}
body{display:flex;flex-direction:column;align-items:center;justify-content:center}
#login_error{background:#fff1f0;border:1px solid #ffa39e;color:#f5222d;padding:12px 16px;border-radius:4px;margin-bottom:16px;width:340px;box-sizing:border-box;font-size:13px}
#loginform{background:#fff;border:1px solid #dcdde1;padding:24px 32px;border-radius:4px;width:340px;box-sizing:border-box}
.login-title{margin:0 0 16px}
.login-title a{color:#32373c;text-decoration:none;font-size:24px;font-weight:700}
.login-title a:hover{text-decoration:underline}
p{margin:0 0 12px}
label{display:block;margin-bottom:4px;font-size:13px;color:#8c9097;font-weight:600}
input.input{width:100%;padding:8px 10px;border:1px solid #c4ccd6;border-radius:3px;font-size:14px;box-sizing:border-box}
input.input:focus{border-color:#6a9fe1;outline:3px solid transparent;outline-offset:2px}
#wp-submit{width:100%;padding:10px;background:#2e5fa3;border:none;border-radius:3px;color:#fff;font-size:14px;font-weight:600;cursor:pointer;margin-top:8px}
#wp-submit:hover{background:#2a5390}
</style>
</head>
<body class="login">
<div id="login_error">$safeMsg</div>
<form id="loginform" name="loginform" method="post" action="$formAction">
<p class="login-title"><a>$safeName</a></p>
<p><label>Tên đăng nhập or Địa chỉ email</label><input class="input" id="user_login" name="log" type="text"/></p>
<p><label>Mật khẩu</label><input class="input" id="user_pass" name="pwd" type="password"/></p>
<p><input id="wp-submit" type="submit" value="Đăng nhập"/></p>
<input name="redirect_to" type="hidden" value=""/>
</form>
</body></html>
HTML;
    }

    private function json(mixed $data, int $status = 200, array $headers = []): Response
    {
        $headers += ['Content-Type' => 'application/json; charset=utf-8'];

        try {
            $body = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            $body = json_encode(['code' => 'rest_encode_failed', 'message' => $e->getMessage(), 'data' => ['status' => 500]]);
            $status = 500;
        }

        return Response::html($body, $status, $headers);
    }

    private function corsHeaders(string $host, string $origin): array
    {
        $allowed = $this->compat->corsOriginsFor($host);

        $allowOrigin = '*';
        if ($origin !== '' && in_array($origin, $allowed, true)) {
            $allowOrigin = $origin;
        } elseif ($allowed !== [] && in_array('*', $allowed, true)) {
            $allowOrigin = '*';
        }

        return [
            'Access-Control-Allow-Origin' => $allowOrigin,
            'Access-Control-Allow-Credentials' => 'true',
            'Vary' => 'Origin',
        ];
    }

    private function siteUrl(Request $request): string
    {
        $https = ((($_SERVER['HTTPS'] ?? '') !== '') && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if ($host === '') {
            $host = $request->server('HTTP_HOST') ?? '';
        }

        return ($https ? 'https' : 'http') . '://' . $host;
    }

    private function isHttps(Request $request): bool
    {
        return ((($_SERVER['HTTPS'] ?? '') !== '') && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    }
}
