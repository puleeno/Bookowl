<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use PrestoWorld\Modules\BookPress\Service\StorefrontUrl;
use Witals\Framework\Application;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Controller xử lý routing cho BookPress sub-sites.
 *
 * URL pattern: /bookpress/<site_id>/[page_type]/[slug]
 *
 * Controller này resolve site_id từ URL, tải store + subsite data,
 * sau đó render theme thông qua ContextLoader.
 */
final class SubsiteController
{
    public function __construct(
        private Application $app,
    ) {}

    public function handle(Request $request, string $siteId, string $pageType = 'home', string $slug = ''): Response
    {
        $canonicalHost = \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::canonicalHost($this->requestHost($request));
        if (($siteId === 'open' || $canonicalHost === 'open.bookowl.org' || $canonicalHost === 'open.bookowl.vn') && $pageType === 'home' && $slug === '') {
            return $this->openLandingPage($request, $siteId);
        }

        // Set the framework-level multi-site context for this request so every
        // layer that scopes data by site (layouts, caches, context names) can
        // resolve it from the container instead of reaching into BookPress.
        $this->setSiteContext($siteId);

        $subsite = $this->resolveSubsite($siteId);

        if ($subsite === null) {
            return $this->notFoundPage($request, $siteId, 'subsite');
        }

        $store = $this->resolveStore($siteId, $subsite);

        if ($store === null) {
            return $this->notFoundPage($request, $siteId, 'store');
        }

        // The /bookpress/{siteId} root path is internal system routing
        // only: on the main host, permanently redirect it to the site's
        // canonical tenant origin — its custom domain when configured
        // with SSL active, otherwise its default {siteId}.bookowl.org
        // subdomain — so the prefixed format never appears on the
        // frontend. PageCache bypasses /bookpress/ entirely, so this
        // redirect is never masked by a cached 200. Requests already on
        // a tenant host arrive with the prefixed URI after the
        // nginx/Module rewrite and are excluded via isCleanHost().
        if (($redirect = $this->tenantOriginRedirect($request, $subsite, $pageType, $slug)) !== null) {
            return $redirect;
        }

        $pageData = $this->buildPageData($subsite, $store, $pageType, $slug, $request);

        // Storefront product listing: replace the theme's hardcoded demo
        // products / categories / sort with the sub-site's real catalog.
        if ($pageType === 'catalog' || $pageType === 'home') {
            $pageData = array_merge($pageData, $this->catalogData($subsite, $pageType, $request));
        }

        // Product detail page: fetch the product by slug (or `<slug>-<id>.html`),
        // scoped to the sub-site. Unknown / inactive products → 404.
        // Redirect non-canonical URLs (e.g. /product/40111) to `<slug>-<id>.html`.
        if ($pageType === 'product') {
            $decodedSlug = rawurldecode($slug);
            $productData = $this->productData($subsite, $decodedSlug, $request);

            if (($productData['not_found'] ?? false) === true) {
                return Response::json(['error' => 'Product not found'], 404);
            }

            $canonicalSlug = (string) ($productData['canonical_slug'] ?? '');
            if ($canonicalSlug !== '' && $decodedSlug !== $canonicalSlug) {
                // On a custom-domain host the canonical URL is the clean
                // shape (/product/…) — nginx maps it back to this route.
                $targetUrl = StorefrontUrl::path(
                    $subsite,
                    'product/' . rawurlencode($canonicalSlug),
                    $this->requestHost($request),
                    $this->domainMap(),
                );

                return Response::redirect($targetUrl, 301);
            }

            $pageData = array_merge($pageData, $productData);
        }

        $html = $this->renderPage($request, $subsite, $store, $pageType, $pageData);

        // No frontend URL may expose the internal /bookpress/{siteId} prefix
        // (sachcugiare.vn/cart, not …/bookpress/cheephub/cart), including API,
        // dashboard, editor and REST URLs. Theme templates and DB layouts
        // hardcode the prefixed shape, so strip it from the final HTML.
        $html = StorefrontUrl::rewriteHtml($html, $subsite, $this->requestHost($request), $this->domainMap());

        return Response::html($html);
    }

    /**
     * Build the SSR product detail data for a single product page.
     *
     * @param array<string, mixed> $subsite
     *
     * @return array<string, mixed>
     */
    private function productData(array $subsite, string $slug, ?Request $request = null): array
    {
        $providerClass = \PrestoWorld\Modules\BookPress\Service\ProductCatalogProvider::class;
        if (!$this->app->has($providerClass)) {
            return ['not_found' => true];
        }

        /** @var \PrestoWorld\Modules\BookPress\Service\ProductCatalogProvider $provider */
        $provider = $this->app->make($providerClass);

        $subsiteId  = (string) ($subsite['subsite_id'] ?? '');
        $businessId = (string) ($subsite['business_id'] ?? $this->app->config('bookpress.headless.business_id', ''));

        return $provider->productDetail($subsiteId, $businessId, $slug, $subsite, $this->requestHost($request));
    }

    /**
     * Build the SSR catalog fragments (product grid, category filter, sort,
     * search, pagination) for the home / catalog storefront pages.
     *
     * @param array<string, mixed> $subsite
     *
     * @return array<string, mixed>
     */
    private function catalogData(array $subsite, string $pageType, Request $request): array
    {
        $providerClass = \PrestoWorld\Modules\BookPress\Service\ProductCatalogProvider::class;
        if (!$this->app->has($providerClass)) {
            return [];
        }

        /** @var \PrestoWorld\Modules\BookPress\Service\ProductCatalogProvider $provider */
        $provider = $this->app->make($providerClass);

        $subsiteId = (string) ($subsite['subsite_id'] ?? '');
        $businessId = (string) ($subsite['business_id'] ?? $this->app->config('bookpress.headless.business_id', ''));

        if ($pageType === 'catalog') {
            return $provider->catalog($subsiteId, $businessId, $request->query(), $subsite, $this->requestHost($request));
        }

        return $provider->home($subsiteId, $businessId, $subsite, $this->requestHost($request));
    }

    /**
     * Serve static sub-site assets referenced by rendered pages
     * (/bookpress/assets/index.js|css from modules/BookPress/public).
     */
    public function asset(Request $request, string $path): Response
    {
        // Reject path traversal — only basename files under public/.
        $safe = basename($path);
        $file = dirname(__DIR__, 2) . '/public/' . $safe;

        if ($safe === '' || !is_file($file)) {
            return Response::json(['error' => 'Asset not found'], 404);
        }

        $type = str_ends_with($safe, '.css') ? 'text/css' : (str_ends_with($safe, '.js') ? 'application/javascript' : 'application/octet-stream');

        return Response::html((string) file_get_contents($file), 200, [
            'Content-Type' => $type,
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

private function setSiteContext(string $siteId): void
    {
        if ($siteId === '') {
            return;
        }

        $contextClass = \PrestoWorld\Site\Contracts\SiteContextInterface::class;
        if (!$this->app->has($contextClass)) {
            return;
        }

        /** @var \PrestoWorld\Site\Contracts\SiteContextInterface $ctx */
        $ctx = $this->app->make($contextClass);
        $ctx->set(new \PrestoWorld\Site\Site(0, $siteId, (string) ($this->app->config('bookpress.headless.business_id', ''))));
    }

    /**
     * Friendly 404 page for a sub-domain with no BookPress site yet.
     *
     * A wildcard DNS record points every unknown <label>.bookowl.org at the
     * app; instead of a raw JSON error the visitor gets a branded page that
     * explains the situation and invites them to create a BookPress store.
     */
    private function notFoundPage(Request $request, string $siteId, string $reason = 'subsite'): Response
    {
        $host = (string) ($request->header('host') ?? '');
        $host = preg_replace('/:\d+$/', '', $host) ?? $host;
        if ($host === '') {
            $host = 'tên miền này';
        }

        $safeHost = htmlspecialchars($host, ENT_QUOTES, 'UTF-8');
        $safeSite = htmlspecialchars($siteId, ENT_QUOTES, 'UTF-8');
        $year = date('Y');

        // Login URL respects the host shape: clean /login on tenant hosts
        // (custom domain / subdomain), absolute https://bookowl.org/login on
        // the main host. No subsite is resolved here (that's why it's 404),
        // so we classify purely by host.
        $canonicalHost = StorefrontUrl::canonicalHost($host);
        $mainHost = StorefrontUrl::canonicalHost(
            \App\Services\Url\UrlManager::make()->getMainHost()
        );
        $loginUrl = ($canonicalHost !== null && $canonicalHost !== $mainHost)
            ? '/login'
            : \App\Services\Url\UrlManager::make()->getMainUrl() . '/login';

        $isOpenLanding = in_array($canonicalHost, ['open.bookowl.org', 'open.bookowl.vn'], true)
            || $siteId === 'open';

        $headline = $isOpenLanding
            ? 'Mở bookstore của bạn trên BookOwl'
            : ($reason === 'store'
                ? 'Cửa hàng đang được hoàn thiện'
                : 'Cửa hàng sách này chưa được mở');

        $description = $isOpenLanding
            ? "Tạo tài khoản BookOwl, đăng ký cửa hàng BookPress và bắt đầu bán sách online với tên miền riêng, catalog, giỏ hàng, đơn hàng và đồng bộ dữ liệu."
            : ($reason === 'store'
                ? "Địa chỉ <strong>{$safeHost}</strong> đã được đăng ký nhưng cửa hàng chưa hoàn tất thiết lập. Vui lòng quay lại sau ít phút."
                : "Chúng tôi chưa tìm thấy website bán sách nào cho <strong>{$safeHost}</strong>. Nếu đây là địa chỉ bạn muốn dùng, bạn có thể tạo cửa hàng BookPress ngay hôm nay.");

        $pageTitle = $isOpenLanding ? "{$headline} — BookOwl" : "{$headline} — BookPress";
        $chipLabel = $isOpenLanding ? 'open.bookowl.org' : "https://<b>{$safeSite}</b>.bookowl.org";
        $chipHtml = $isOpenLanding
            ? '<span class="chip"><b>open.bookowl.org</b> · BookPress onboarding</span>'
            : "<span class=\"chip\">https://<b>{$safeSite}</b>.bookowl.org</span>";
        $ctaHeading = $isOpenLanding ? 'Bắt đầu bán sách cùng BookPress' : 'Bạn muốn sở hữu địa chỉ này?';
        $ctaBody = $isOpenLanding
            ? 'Đăng nhập hoặc tạo tài khoản BookOwl, sau đó mở BookPress Site Dashboard để tạo subsite, chọn domain và cấu hình cửa hàng của bạn.'
            : 'Tạo website bán sách của riêng bạn với BookPress — catalog, giỏ hàng, đơn hàng, vận chuyển và đồng bộ Blogger. Bắt đầu miễn phí.';
        $primaryLabel = $isOpenLanding ? 'Đăng nhập & tạo bookstore' : 'Tạo website bán sách';
        $mainUrl = \App\Services\Url\UrlManager::make()->getMainUrl();
        $primaryHref = $mainUrl . '/login?redirect=' . rawurlencode($mainUrl . '/dashboard/bookpress-site-dashboard');
        $secondaryLabel = $isOpenLanding ? 'Tìm hiểu BookOwl' : 'Khám phá BookOwl';
        $secondaryHref = $mainUrl . '/';

        $html = <<<HTML
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="robots" content="noindex, nofollow" />
    <title>{$pageTitle}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600;700&family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;0,6..72,600;1,6..72,400&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #FAF9F5;
            --ink: #1C1C1E;
            --muted: #6B6B70;
            --accent: #E05A38;
            --accent-dark: #C6472A;
            --line: #E7E3DA;
            --card: #FFFFFF;
            --soft: #F3EFE6;
        }
        * { box-sizing: border-box; }
        html, body { min-height: 100%; }
        body {
            margin: 0;
            padding: 32px 20px;
            background:
                radial-gradient(1100px 520px at 50% -12%, #F6E4D8 0%, rgba(246, 228, 216, 0) 62%),
                var(--bg);
            color: var(--ink);
            font-family: "Be Vietnam Pro", system-ui, -apple-system, "Segoe UI", sans-serif;
            font-size: 16px;
            line-height: 1.65;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 22px;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            font-family: "Newsreader", Georgia, serif;
            font-size: 26px;
            font-weight: 600;
            letter-spacing: -0.02em;
            color: var(--ink);
            text-decoration: none;
        }
        .brand .dot { color: var(--accent); }
        .badge {
            font-family: "Be Vietnam Pro", sans-serif;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--accent);
            background: rgba(224, 90, 56, 0.10);
            border: 1px solid rgba(224, 90, 56, 0.22);
            border-radius: 999px;
            padding: 4px 9px;
            transform: translateY(-2px);
        }
        .card {
            width: 100%;
            max-width: 660px;
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 26px;
            padding: 52px 48px 44px;
            box-shadow: 0 30px 70px -34px rgba(28, 28, 30, 0.25);
        }
        .art {
            width: 132px;
            height: 132px;
            margin: 0 auto 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--soft);
            border: 1px solid var(--line);
            border-radius: 32px;
        }
        .art svg { width: 68px; height: 68px; }
        h1 {
            margin: 0 0 12px;
            font-family: "Newsreader", Georgia, serif;
            font-size: clamp(28px, 4.4vw, 38px);
            font-weight: 600;
            line-height: 1.16;
            letter-spacing: -0.025em;
            text-align: center;
        }
        .lead {
            margin: 0 auto 26px;
            max-width: 47ch;
            text-align: center;
            color: var(--muted);
            font-size: 15.5px;
        }
        .lead strong { color: var(--ink); font-weight: 600; }
        .chip {
            display: block;
            width: fit-content;
            max-width: 100%;
            margin: 0 auto 26px;
            padding: 7px 14px;
            border-radius: 999px;
            background: var(--soft);
            border: 1px solid var(--line);
            color: var(--muted);
            font-size: 12.5px;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            overflow-wrap: anywhere;
        }
        .chip b { color: var(--accent); font-weight: 600; }
        .cta-box {
            background: linear-gradient(180deg, #FFF7F2 0%, #FFFDFB 100%);
            border: 1px solid #F2DACF;
            border-radius: 18px;
            padding: 24px 24px 22px;
            text-align: center;
        }
        .cta-box h2 {
            margin: 0 0 8px;
            font-family: "Newsreader", Georgia, serif;
            font-size: 21px;
            font-weight: 600;
            letter-spacing: -0.01em;
        }
        .cta-box p { margin: 0 0 18px; color: var(--muted); font-size: 14px; }
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 22px;
            border-radius: 12px;
            font-size: 14.5px;
            font-weight: 600;
            text-decoration: none;
            transition: transform .15s ease, box-shadow .15s ease, background .15s ease;
            border: 1px solid transparent;
        }
        .btn-primary {
            background: var(--accent);
            color: #fff;
            box-shadow: 0 12px 24px -12px rgba(224, 90, 56, 0.75);
        }
        .btn-primary:hover { background: var(--accent-dark); transform: translateY(-1px); }
        .btn-ghost {
            background: #fff;
            color: var(--ink);
            border-color: var(--line);
        }
        .btn-ghost:hover { background: var(--soft); transform: translateY(-1px); }
        .foot {
            margin: 22px 0 0;
            text-align: center;
            font-size: 12.5px;
            color: var(--muted);
        }
        .foot a { color: var(--accent); text-decoration: none; font-weight: 500; }
        .foot a:hover { text-decoration: underline; }
        .meta {
            font-size: 12px;
            color: var(--muted);
            text-align: center;
            max-width: 660px;
        }
        @media (max-width: 560px) {
            .card { padding: 38px 24px 32px; border-radius: 20px; }
            .art { width: 104px; height: 104px; border-radius: 24px; }
            .actions { flex-direction: column; }
            .btn { width: 100%; }
        }
    </style>
</head>
<body>
    <a class="brand" href="{$mainUrl}/">
        BookOwl<span class="dot">.</span><span class="badge">BookPress</span>
    </a>

    <main class="card">
        <div class="art" aria-hidden="true">
            <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M8 14.5C8 12.57 9.57 11 11.5 11H27V53H11.5C9.57 53 8 51.43 8 49.5V14.5Z" fill="#FFFFFF" stroke="#1C1C1E" stroke-width="2.4" stroke-linejoin="round"/>
                <path d="M56 14.5C56 12.57 54.43 11 52.5 11H37V53H52.5C54.43 53 56 51.43 56 49.5V14.5Z" fill="#FFFFFF" stroke="#1C1C1E" stroke-width="2.4" stroke-linejoin="round"/>
                <path d="M27 11V53" stroke="#E05A38" stroke-width="2.4" stroke-linecap="round"/>
                <path d="M37 11V53" stroke="#E05A38" stroke-width="2.4" stroke-linecap="round"/>
                <path d="M15 21H21M15 28H21M43 21H49M43 28H49" stroke="#E7E3DA" stroke-width="2.4" stroke-linecap="round"/>
                <path d="M32 11V23" stroke="#E05A38" stroke-width="3" stroke-linecap="round"/>
            </svg>
        </div>

        <h1>{$headline}</h1>
        <p class="lead">{$description}</p>
        {$chipHtml}

        <section class="cta-box">
            <h2>{$ctaHeading}</h2>
            <p>{$ctaBody}</p>
            <div class="actions">
                <a class="btn btn-primary" href="{$primaryHref}">{$primaryLabel}</a>
                <a class="btn btn-ghost" href="{$secondaryHref}">{$secondaryLabel}</a>
            </div>
        </section>

        <p class="foot">Đã có cửa hàng? <a href="{$loginUrl}">Đăng nhập để quản lý</a></p>
    </main>

    <p class="meta">© {$year} BookOwl · BookPress — nền tảng website bán sách cho cộng đồng đọc sách Việt Nam.</p>
</body>
</html>
HTML;

        return Response::html($html, $isOpenLanding ? 200 : 404);
    }

    private function resolveSubsite(string $siteId): ?array
    {
        $resolver = $this->app->make(\PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface::class);

        return $resolver->resolveBySiteId($siteId);
    }

    private function resolveStore(string $siteId, array $subsite): ?array
    {
        $storeId = $subsite['store_id'] ?? '';
        if ($storeId === '') {
            return null;
        }

        $repo = $this->app->make(\PrestoWorld\Modules\BookPress\Contracts\StoreRepositoryInterface::class);

        // Use the subsite's own business_id (multi-tenancy: each store owner
        // has their own business scope), falling back to config headless id.
        $businessId = (string) ($subsite['business_id'] ?? $this->app->config('bookpress.headless.business_id', ''));

        // StoreRepository::findById() looks up by external_id, but the subsite
        // keeps the owner row's internal id in store_id (1:1, migration010).
        // Query bow_bookpress_owners by that internal id.
        $row = $this->app->make(\Cycle\Database\DatabaseInterface::class)
            ->select('*')
            ->from($this->table('bookpress_owners'))
            ->where('business_id', $businessId)
            ->where('id', $storeId)
            ->run()
            ->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Resolve the prefixed table name for BookPress tables.
     */
    private function table(string $name): string
    {
        $prefix = (string) $this->app->config('bookpress.table_prefix', 'pw_');

        return $prefix . $name;
    }

    private function openLandingPage(Request $request, string $siteId): Response
    {
        $user = $this->currentUser();
        $isLoggedIn = $user !== null;
        $email = htmlspecialchars((string) ($user['email'] ?? ''), ENT_QUOTES, 'UTF-8');
        $displayName = htmlspecialchars((string) ($user['display_name'] ?? $user['username'] ?? $email), ENT_QUOTES, 'UTF-8');
        $mainUrl = \App\Services\Url\UrlManager::make()->getMainUrl();
        $redirect = 'https://open.bookowl.org/';
        $loginUrl = $mainUrl . '/login?redirect=' . rawurlencode($redirect);
        $message = '';
        $error = '';
        $siteNameValue = htmlspecialchars(trim((string) $request->post('site_name', '')), ENT_QUOTES, 'UTF-8');
        $siteIdValue = htmlspecialchars(trim((string) $request->post('site_id', '')), ENT_QUOTES, 'UTF-8');
        $phoneValue = htmlspecialchars(trim((string) $request->post('phone', '')), ENT_QUOTES, 'UTF-8');

        if ($request->method() === 'POST') {
            $action = (string) $request->post('action', '');
            try {
                if ($action === 'register') {
                    if ($isLoggedIn) {
                        $message = 'Bạn đã đăng nhập.';
                    } else {
                        $user = $this->registerUser($request);
                        $this->loginUserSession($user);
                        $isLoggedIn = true;
                        $email = htmlspecialchars((string) ($user['email'] ?? ''), ENT_QUOTES, 'UTF-8');
                        $displayName = htmlspecialchars((string) ($user['display_name'] ?? $user['username'] ?? $email), ENT_QUOTES, 'UTF-8');
                        $message = 'Tạo tài khoản thành công. Bạn có thể tạo bookstore ngay bên dưới.';
                    }
                } elseif ($action === 'login') {
                    if ($isLoggedIn) {
                        $message = 'Bạn đã đăng nhập.';
                    } else {
                        $user = $this->authenticateLocalUser(trim((string) $request->post('email', '')), (string) $request->post('password', ''));
                        if ($user === null) {
                            throw new \RuntimeException('Email hoặc mật khẩu không đúng.');
                        }
                        $this->loginUserSession($user);
                        $isLoggedIn = true;
                        $email = htmlspecialchars((string) ($user['email'] ?? ''), ENT_QUOTES, 'UTF-8');
                        $displayName = htmlspecialchars((string) ($user['display_name'] ?? $user['username'] ?? $email), ENT_QUOTES, 'UTF-8');
                        $message = 'Đăng nhập thành công. Bạn có thể tạo bookstore ngay bên dưới.';
                    }
                } elseif ($action === 'create_bookpress') {
                    if (!$isLoggedIn) {
                        throw new \RuntimeException('Vui lòng đăng nhập hoặc tạo tài khoản trước.');
                    }
                    $result = $this->createBookPressForUser($user, $request);
                    $createdSiteId = rawurlencode((string) ($result['subsite']['subsite_id'] ?? ''));
                    $dashboard = 'https://' . ($createdSiteId ?: 'bookowl') . '.bookowl.org/dashboard';
                    $message = 'Đã tạo bookstore <strong>' . htmlspecialchars((string) ($result['subsite']['title'] ?? $createdSiteId), ENT_QUOTES, 'UTF-8') . '</strong>. <a href="' . $dashboard . '" style="color:#c94a2f;font-weight:700">Mở dashboard</a> · <a href="https://' . $createdSiteId . '.bookowl.org/" style="color:#c94a2f;font-weight:700">Xem storefront</a>';
                    $siteNameValue = '';
                    $siteIdValue = '';
                    $phoneValue = '';
                }
            } catch (\Throwable $e) {
                $error = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            }
        }

        $registerName = htmlspecialchars(trim((string) $request->post('name', '')), ENT_QUOTES, 'UTF-8');
        $registerEmail = htmlspecialchars(trim((string) $request->post('email', '')), ENT_QUOTES, 'UTF-8');

        $alert = '';
        if ($error !== '') {
            $alert = '<p style="color:#b91c1c;background:#fef2f2;border:1px solid #fecaca;padding:10px 12px;border-radius:10px;margin:0 0 14px">' . $error . '</p>';
        } elseif ($message !== '') {
            $alert = '<p style="color:#166534;background:#ecfdf3;border:1px solid #bbf7d0;padding:10px 12px;border-radius:10px;margin:0 0 14px">' . $message . '</p>';
        }

        $bookpressForm =
              '<div class="cta-box" style="margin-top:16px"><h2>Thông tin BookPress</h2><p>Điền thông tin để tạo website bán sách của bạn.</p>'
              . '<form method="POST" action="https://open.bookowl.org/" style="display:grid;gap:12px;text-align:left;margin-top:14px">'
              . '<input type="hidden" name="action" value="create_bookpress">'
              . '<label style="font-size:13px;color:#5b5b60;font-weight:600">Tên bookstore<input name="site_name" value="' . $siteNameValue . '" required placeholder="Nhà sách của bạn" style="margin-top:6px;width:100%;padding:12px 14px;border:1px solid #e5e0d8;border-radius:12px;font:inherit"></label>'
              . '<label style="font-size:13px;color:#5b5b60;font-weight:600">Subdomain (site id)<input name="site_id" value="' . $siteIdValue . '" required placeholder="ten-cua-hang" pattern="[a-z0-9-]{3,40}" style="margin-top:6px;width:100%;padding:12px 14px;border:1px solid #e5e0d8;border-radius:12px;font:inherit"><span style="display:block;margin-top:6px;color:#7a766f;font-weight:400">Chỉ chữ thường, số, dấu gạch ngang. URL: https://&lt;site-id&gt;.bookowl.org</span></label>'
              . '<label style="font-size:13px;color:#5b5b60;font-weight:600">Số điện thoại (tuỳ chọn)<input name="phone" value="' . $phoneValue . '" placeholder="09xxxxxxxx" style="margin-top:6px;width:100%;padding:12px 14px;border:1px solid #e5e0d8;border-radius:12px;font:inherit"></label>'
              . '<button class="btn btn-primary" type="submit" style="border:none;cursor:pointer">Tạo BookPress</button>'
              . '</form></div>';

        if ($isLoggedIn) {
            $accountBlock = '<div class="cta-box"><h2>Tài khoản của bạn (Owner)</h2><p>Đang đăng nhập: <strong>' . $displayName . '</strong> (' . $email . '). Tài khoản này sẽ là chủ sở hữu BookPress.</p>'
              . $alert
              . '</div>' . $bookpressForm
              . '<p class="foot" style="margin-top:14px">Muốn dùng tài khoản khác? <a href="https://bookowl.org/logout" style="color:#c94a2f">Đăng xuất</a></p>';
        } else {
            $accountBlock = '<div class="cta-box"><h2>Bước 1 — Đăng nhập / Tạo tài khoản</h2><p>Chỉ cần 1 tài khoản duy nhất. Đăng nhập (hoặc tạo tài khoản nếu chưa có), tài khoản đó sẽ là owner của BookPress bạn tạo.</p>'
              . $alert
              . '<div class="grid" style="grid-template-columns:1fr 1fr;gap:16px;margin-top:14px">'
              . '<div style="background:#fff;border:1px solid #ece7dd;border-radius:14px;padding:16px"><h3 style="margin:0 0 8px;font-size:18px;font-family:Newsreader,Georgia,serif">Đăng nhập</h3>'
              . '<form method="POST" action="https://open.bookowl.org/" style="display:grid;gap:10px;text-align:left">'
              . '<input type="hidden" name="action" value="login">'
              . '<label style="font-size:13px;color:#5b5b60;font-weight:600">Email<input name="email" type="email" value="' . $registerEmail . '" required style="margin-top:6px;width:100%;padding:12px 14px;border:1px solid #e5e0d8;border-radius:12px;font:inherit"></label>'
              . '<label style="font-size:13px;color:#5b5b60;font-weight:600">Mật khẩu<input name="password" type="password" required style="margin-top:6px;width:100%;padding:12px 14px;border:1px solid #e5e0d8;border-radius:12px;font:inherit"></label>'
              . '<button class="btn btn-primary" type="submit" style="border:none;cursor:pointer">Đăng nhập</button></form></div>'
              . '<div style="background:#fff;border:1px solid #ece7dd;border-radius:14px;padding:16px"><h3 style="margin:0 0 8px;font-size:18px;font-family:Newsreader,Georgia,serif">Tạo tài khoản BookOwl</h3>'
              . '<form method="POST" action="https://open.bookowl.org/" style="display:grid;gap:10px;text-align:left">'
              . '<input type="hidden" name="action" value="register">'
              . '<label style="font-size:13px;color:#5b5b60;font-weight:600">Họ tên<input name="name" value="' . $registerName . '" required style="margin-top:6px;width:100%;padding:12px 14px;border:1px solid #e5e0d8;border-radius:12px;font:inherit"></label>'
              . '<label style="font-size:13px;color:#5b5b60;font-weight:600">Email<input name="email" type="email" value="' . $registerEmail . '" required style="margin-top:6px;width:100%;padding:12px 14px;border:1px solid #e5e0d8;border-radius:12px;font:inherit"></label>'
              . '<label style="font-size:13px;color:#5b5b60;font-weight:600">Mật khẩu<input name="password" type="password" minlength="8" required style="margin-top:6px;width:100%;padding:12px 14px;border:1px solid #e5e0d8;border-radius:12px;font:inherit"></label>'
              . '<button class="btn btn-primary" type="submit" style="border:none;cursor:pointer">Tạo tài khoản</button></form></div></div>'
              . '<p class="foot" style="margin-top:12px">Cùng một tài khoản dùng cho toàn hệ sinh thái BookOwl; khi tạo BookPress, tài khoản này tự động là owner.</p></div>';
        }

        $lead = $isLoggedIn
            ? 'Bạn đã đăng nhập. Điền thông tin bên dưới để tạo BookPress — tài khoản này sẽ là chủ sở hữu (owner).'
            : 'Đăng nhập (hoặc tạo tài khoản nếu chưa có), rồi tạo BookPress ngay trên cùng trang. Chỉ 1 loại tài khoản: người tạo BookPress chính là owner.';
        $html = '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"/><meta name="viewport" content="width=device-width, initial-scale=1.0"/><title>Tạo BookPress trên BookOwl</title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Newsreader:opsz,wght@6..72,500;6..72,700&display=swap" rel="stylesheet"><style>
        body{margin:0;padding:32px 20px;background:radial-gradient(1100px 520px at 50% -12%,#F6E4D8 0%,rgba(246,228,216,0) 62%),#FAF9F5;color:#1C1C1E;font-family:"Be Vietnam Pro",system-ui,sans-serif;line-height:1.65;display:flex;flex-direction:column;align-items:center;gap:22px}
        .brand{display:flex;align-items:center;gap:10px;font-family:"Newsreader",Georgia,serif;font-size:26px;font-weight:600;color:#1C1C1E;text-decoration:none}.dot{color:#E05A38}.badge{font-size:10px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:#E05A38;background:rgba(224,90,56,.10);border:1px solid rgba(224,90,56,.22);border-radius:999px;padding:4px 9px}
        .card{width:100%;max-width:900px;background:#fff;border:1px solid #E7E3DA;border-radius:26px;padding:44px 40px;box-shadow:0 30px 70px -34px rgba(28,28,30,.25)}
        h1{margin:0 0 12px;font-family:"Newsreader",Georgia,serif;font-size:clamp(30px,4.6vw,42px);line-height:1.15;text-align:center}.lead{margin:0 auto 24px;max-width:62ch;text-align:center;color:#6B6B70}
        .grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin:0 0 24px}.feat{background:#F8F5EF;border:1px solid #ECE7DD;border-radius:14px;padding:14px;font-size:13px;color:#5b5b60}.feat strong{display:block;color:#1C1C1E;margin-bottom:4px}
        .cta-box{background:linear-gradient(180deg,#FFF7F2 0%,#FFFDFB 100%);border:1px solid #F2DACF;border-radius:18px;padding:24px}.cta-box h2{margin:0 0 8px;font-family:"Newsreader",Georgia,serif;font-size:24px}.cta-box p{margin:0 0 14px;color:#6B6B70;font-size:14px}
        .actions{display:flex;flex-wrap:wrap;gap:10px}.btn{display:inline-flex;align-items:center;justify-content:center;padding:12px 20px;border-radius:12px;font-size:14px;font-weight:700;text-decoration:none}.btn-primary{background:#E05A38;color:#fff}.btn-ghost{background:#fff;color:#1C1C1E;border:1px solid #E7E3DA}.foot{margin:18px 0 0;text-align:center;font-size:12px;color:#6B6B70}
        @media(max-width:800px){.grid{grid-template-columns:1fr}.card{padding:30px 22px}}
        </style></head><body>
        <a class="brand" href="{$mainUrl}/">BookOwl<span class="dot">.</span><span class="badge">BookPress</span></a>
        <main class="card"><h1>Tạo BookPress của bạn</h1><p class="lead">' . $lead . '</p>
        <div class="grid"><div class="feat"><strong>Storefront riêng</strong>Subdomain <code>*.bookowl.org</code> hoặc domain riêng.</div><div class="feat"><strong>Quản lý bán hàng</strong>Sản phẩm, danh mục, đơn hàng, vận chuyển, cài đặt.</div><div class="feat"><strong>Sẵn sàng đồng bộ</strong>Kết nối Nhanh/OwlRank và vận hành qua dashboard.</div></div>
        ' . $accountBlock . '
        <p class="foot">© ' . date('Y') . ' BookOwl · BookPress</p></main></body></html>';
        return Response::html($html);
    }

    private function currentUser(): ?array
    {
        $session = $this->app->has('session') ? $this->app->make('session') : null;
        $userId = $session && method_exists($session, 'get') ? $session->get('user_id') : null;
        if (!$userId) {
            return null;
        }
        try {
            $db = $this->app->make(\Cycle\Database\DatabaseProviderInterface::class)->database();
            $row = $db->select()->from($this->table('users'))->where('id', (int) $userId)->limit(1)->run()->fetch();
            return is_array($row) ? $row : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function registerUser(Request $request): array
    {
        $name = trim((string) $request->post('name', ''));
        $email = strtolower(trim((string) $request->post('email', '')));
        $password = (string) $request->post('password', '');
        if ($name === '' || $email === '' || $password === '') {
            throw new \RuntimeException('Vui lòng nhập họ tên, email và mật khẩu.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('Email không hợp lệ.');
        }
        if (strlen($password) < 8) {
            throw new \RuntimeException('Mật khẩu cần tối thiểu 8 ký tự.');
        }

        $db = $this->app->make(\Cycle\Database\DatabaseProviderInterface::class)->database();
        $users = $this->table('users');
        $existing = $db->select('id')->from($users)->where('email', $email)->limit(1)->run()->fetch();
        if ($existing) {
            throw new \RuntimeException('Email này đã có tài khoản. Vui lòng đăng nhập.');
        }

        $now = date('Y-m-d H:i:s');
        $id = (int) $db->insert($users)->values([
            'email' => $email,
            'username' => preg_replace('/[^a-z0-9._-]+/', '', strstr($email, '@', true) ?: 'user') ?: ('user' . time()),
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'display_name' => $name,
            'role' => 'subscriber',
            'created_at' => $now,
            'updated_at' => $now,
            'status' => 'active',
            'user_registered' => $now,
        ])->run();
        $row = $db->select()->from($users)->where('id', $id)->limit(1)->run()->fetch();
        if (!is_array($row)) {
            throw new \RuntimeException('Không tạo được tài khoản.');
        }
        return $row;
    }

    /** @param array<string,mixed> $user */
    private function loginUserSession(array $user): void
    {
        if (!$this->app->has('session')) {
            return;
        }
        $session = $this->app->make('session');
        if (method_exists($session, 'regenerate')) {
            $session->regenerate();
        }
        if (method_exists($session, 'set')) {
            $session->set('user_id', (int) ($user['id'] ?? 0));
            $session->set('user_role', (string) ($user['role'] ?? 'subscriber'));
            $session->set('user_name', (string) ($user['display_name'] ?? $user['username'] ?? $user['email'] ?? ''));
        }
    }

    /**
     * @return array<string,mixed>|null
     */
    private function authenticateLocalUser(string $email, string $password): ?array
    {
        if ($email === '' || $password === '') {
            return null;
        }
        $db = $this->app->make(\Cycle\Database\DatabaseProviderInterface::class)->database();
        $row = $db->select()->from($this->table('users'))->where('email', $email)->limit(1)->run()->fetch();
        if (!is_array($row)) {
            return null;
        }
        $hash = (string) ($row['password_hash'] ?? '');
        if ($hash === '' || !password_verify($password, $hash)) {
            return null;
        }
        return $row;
    }

    /**
     * @param array<string,mixed> $user
     * @return array{subsite:array<string,mixed>,store:array<string,mixed>}
     */
    private function createBookPressForUser(array $user, Request $request): array
    {
        $name = trim((string) $request->post('site_name', ''));
        $siteId = strtolower(trim((string) $request->post('site_id', '')));
        $phone = trim((string) $request->post('phone', ''));
        if ($name === '' || $siteId === '') {
            throw new \RuntimeException('Vui lòng nhập tên bookstore và site id.');
        }
        if (!preg_match('/^[a-z0-9](?:[a-z0-9-]{1,38}[a-z0-9])?$/', $siteId)) {
            throw new \RuntimeException('Site id chỉ gồm chữ thường, số, dấu gạch ngang (3-40 ký tự).');
        }
        $reserved = ['www','admin','api','mail','open','app','dashboard','static','assets','cdn'];
        if (in_array($siteId, $reserved, true)) {
            throw new \RuntimeException('Site id này được hệ thống giữ lại, hãy chọn tên khác.');
        }

        $db = $this->app->make(\Cycle\Database\DatabaseProviderInterface::class)->database();
        $prefix = (string) $this->app->config('bookpress.table_prefix', 'pw_');
        $owners = $prefix . 'bookpress_owners';
        $subsites = $prefix . 'bookpress_subsites';
        $businessId = 'user-' . (int) ($user['id'] ?? 0);
        $ownerId = (string) ((int) ($user['id'] ?? 0));

        $existing = $db->select('id')->from($subsites)->where('subsite_id', $siteId)->limit(1)->run()->fetch();
        if ($existing) {
            throw new \RuntimeException('Subdomain này đã được dùng. Hãy chọn site id khác.');
        }

        $owner = $db->select()->from($owners)->where('owner_id', $ownerId)->limit(1)->run()->fetch();
        $now = time();
        $storeExternalId = 'bp_store_' . bin2hex(random_bytes(8));
        if (!is_array($owner)) {
            $storeId = (int) $db->insert($owners)->values([
                'business_id' => $businessId,
                'external_id' => $storeExternalId,
                'owner_id' => $ownerId,
                'store_name' => $name,
                'slug' => $siteId,
                'slogan' => '',
                'description' => '',
                'logo' => '',
                'banner' => '',
                'theme' => 'amber',
                'rating' => 0,
                'reviews_count' => 0,
                'followers_count' => 0,
                'sales_count' => 0,
                'location' => null,
                'phone' => $phone ?: null,
                'email' => (string) ($user['email'] ?? ''),
                'status' => 'active',
                'verified_at' => null,
                'payload' => json_encode(['created_via' => 'open.bookowl.org'], JSON_UNESCAPED_UNICODE),
                'created_at' => $now,
                'updated_at' => $now,
            ])->run();
        } else {
            $storeId = (int) ($owner['id'] ?? 0);
            $storeExternalId = (string) ($owner['external_id'] ?? $storeExternalId);
        }

        $subsiteExternalId = 'bp_subsite_' . bin2hex(random_bytes(8));
        $db->insert($subsites)->values([
            'business_id' => $businessId,
            'external_id' => $subsiteExternalId,
            'store_id' => (string) $storeId,
            'subsite_id' => $siteId,
            'slug' => $siteId,
            'title' => $name,
            'description' => '',
            'theme' => 'amber',
            'layout' => 'default',
            'is_active' => true,
            'custom_domain' => null,
            'ssl_status' => 'none',
            'config' => json_encode(new \stdClass()),
            'payload' => json_encode(['created_via' => 'open.bookowl.org'], JSON_UNESCAPED_UNICODE),
            'created_at' => $now,
            'updated_at' => $now,
        ])->run();

        return [
            'store' => ['id' => $storeId, 'external_id' => $storeExternalId],
            'subsite' => ['external_id' => $subsiteExternalId, 'subsite_id' => $siteId, 'title' => $name],
        ];
    }

    /**
     * 301 from the main-host prefixed path to the sub-site's canonical
     * tenant origin: the custom domain when configured with SSL active,
     * otherwise the default {siteId}.bookowl.org subdomain (every
     * sub-site owns one via the nginx wildcard tenant map). The
     * /bookpress/{siteId}/… shape is internal system routing only and
     * must never appear on the frontend.
     *
     * Returns null when the request should be served as-is: already on a
     * tenant host (custom domain or any {siteId} subdomain), on
     * localhost/unknown hosts, or when the app's main host is not
     * bookowl.org (dev/staging keep serving the prefixed path internally).
     *
     * @param array<string, mixed> $subsite
     */
    private function tenantOriginRedirect(Request $request, array $subsite, string $pageType, string $slug): ?Response
    {
        if (!in_array(strtoupper($request->method()), ['GET', 'HEAD'], true)) {
            return null;
        }

        $host = $this->requestHost($request);
        $canonicalHost = StorefrontUrl::canonicalHost($host);
        if ($canonicalHost === null || $canonicalHost === 'localhost' || $canonicalHost === '127.0.0.1') {
            return null;
        }

        if (StorefrontUrl::isCleanHost($subsite, $host, $this->domainMap())) {
            return null;
        }

        $mainHost = StorefrontUrl::canonicalHost(
            \App\Services\Url\UrlManager::make()->getMainHost()
        );
        if ($mainHost !== StorefrontUrl::MAIN_HOST || $canonicalHost !== $mainHost) {
            return null;
        }

        $origin = StorefrontUrl::canonicalOrigin($subsite);

        if ($origin === null) {
            return null;
        }

        // Rebuild the clean tail from the route params (the internal URI
        // may have been rewritten from the browser's clean path).
        $tail = '';
        if ($pageType !== '' && $pageType !== 'home') {
            $tail = '/' . $pageType;
            if ($slug !== '') {
                $tail .= '/' . $slug;
            }
        }

        $query = parse_url($request->uri(), PHP_URL_QUERY);
        $target = $origin . ($tail === '' ? '/' : $tail)
            . (is_string($query) && $query !== '' ? '?' . $query : '');

        return Response::redirect($target, 301);
    }

    private function buildPageData(array $subsite, array $store, string $pageType, string $slug, ?Request $request = null): array
    {
        $subsiteModel = \PrestoWorld\Modules\BookPress\Models\Subsite::fromArray($subsite);
        $storeModel = \PrestoWorld\Modules\BookPress\Models\Store::fromArray($store);

        $host = $this->requestHost($request);
        $domainMap = $this->domainMap();
        $basePath = StorefrontUrl::basePath($subsite, $host, $domainMap);

        return [
            'subsite' => $subsiteModel->toArray(),
            'store' => $storeModel->toArray(),
            'page_type' => $pageType,
            'slug' => $slug,
            'theme' => $store['theme'] ?? 'amber',
            'store_name' => $store['store_name'] ?? '',
            'store_slogan' => $store['slogan'] ?? '',
            'store_logo' => $store['logo'] ?? '',
            'store_banner' => $store['banner'] ?? '',
            'store_rating' => (float) ($store['rating'] ?? 0),
            'store_reviews' => (int) ($store['reviews_count'] ?? 0),
            'store_followers' => (int) ($store['followers_count'] ?? 0),
            'store_sales' => (int) ($store['sales_count'] ?? 0),
            'store_phone' => $store['phone'] ?? '',
            'store_email' => $store['email'] ?? '',
            'store_location' => $store['location'] ?? '',
            'subsite_id' => $subsite['subsite_id'] ?? '',
            'ssl_status' => $subsite['ssl_status'] ?? 'none',
            'is_custom_domain' => $subsite['custom_domain'] !== null && $subsite['custom_domain'] !== '',
            'custom_domain' => StorefrontUrl::customDomainOf($subsite),
            'store_domain' => $this->buildStoreDomain($subsite, $host),
            // '' on a custom-domain host (clean /cart), '/bookpress/{id}' otherwise.
            'base_path' => $basePath,
            'storefront_base_url' => StorefrontUrl::absoluteBase($subsite, $host)
                ?? 'https://' . ($subsite['subsite_id'] ?? '') . '.' . (string) $this->app->config('bookpress.domain.suffix', 'bookowl.org'),
            'home_url' => StorefrontUrl::path($subsite, '', $host, $domainMap),
            'catalog_url' => StorefrontUrl::path($subsite, 'catalog', $host, $domainMap),
            'cart_url' => StorefrontUrl::path($subsite, 'cart', $host, $domainMap),
            'checkout_url' => StorefrontUrl::path($subsite, 'checkout', $host, $domainMap),
        ];
    }

    private function buildStoreDomain(array $subsite, ?string $host = null): string
    {
        // A configured custom domain is the storefront origin regardless of
        // ssl_status bookkeeping (TLS is terminated by nginx/Cloudflare for
        // these hosts — see deploy/nginx/live/conf.d/10-bookowl-domains.conf).
        $customDomain = StorefrontUrl::customDomainOf($subsite);
        if ($customDomain !== null) {
            return 'https://' . $customDomain;
        }

        if (StorefrontUrl::isCleanHost($subsite, $host, $this->domainMap())) {
            return 'https://' . StorefrontUrl::normalizeDomain($host);
        }

        // Default tenant origin every sub-site owns ({siteId}.bookowl.org,
        // mapped by the nginx wildcard tenant prefix).
        return StorefrontUrl::defaultOrigin($subsite)
            ?? 'https://' . $subsite['subsite_id'] . '.' . (string) $this->app->config('bookpress.domain.suffix', 'bookowl.org');
    }

    private function requestHost(?Request $request = null): ?string
    {
        return StorefrontUrl::hostFromHeaders(
            $request?->header('Host') ?? $request?->server('HTTP_HOST') ?? $_SERVER['HTTP_HOST'] ?? null,
            $request?->header('X-Forwarded-Host') ?? $_SERVER['HTTP_X_FORWARDED_HOST'] ?? null,
        );
    }

    /**
     * @return array<string, string> canonical host => site_id (config/domains.json)
     */
    private function domainMap(): array
    {
        return StorefrontUrl::domainMapFromFile();
    }

    private function renderPage(
        Request $request,
        array $subsite,
        array $store,
        string $pageType,
        array $pageData
    ): string {
        $loader = $this->app->make(\PrestoWorld\Modules\BookPress\ContextLoader\BookPressContextLoader::class);

        return $loader->renderSubsite(
            $subsite['subsite_id'] ?? '',
            $pageType,
            $pageData
        );
    }
}
