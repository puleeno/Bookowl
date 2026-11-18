<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Controllers\Http;

use PrestoWorld\Modules\BookPress\Contracts\ProductRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\SubsiteRepositoryInterface;
use PrestoWorld\Modules\BookPress\Models\Subsite;
use PrestoWorld\Modules\BookPress\Support\BookPressAccess;
use PrestoWorld\Modules\OwlRoyalty\Contracts\LinkedSiteRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\RoyaltyRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\GiftRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\CustomerPointsRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\RedemptionRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\PostLinkRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Service\ApiPath;
use PrestoWorld\Modules\OwlRoyalty\Service\RoyaltyContextResolver;
use PrestoWorld\Modules\OwlRoyalty\Service\GiftService;
use PrestoWorld\Modules\OwlRoyalty\Service\TierThresholds;
use Witals\Framework\Application;
use Witals\Framework\Contracts\Auth\AuthContextInterface;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Public-facing controller for the customer royalty storefront.
 *
 * Page routes (/owlroyalty/{slug}[/dashboard|/gifts|/redemptions|/history])
 * serve the HTML shell that mounts the React storefront at #owlroyalty-root;
 * the shell injects window.__OWLROYALTY_PUBLIC__ (slug, royalty, user,
 * customerPoints) so the first paint needs no round-trip.
 *
 * The customer data APIs (/owlroyalty/api/customer/dashboard|history) are
 * served from the same controller and reuse the handlers below.
 */
final class RoyaltyPublicController
{
    private const PAGE_ACTIONS = ['home', '', 'points', 'gifts', 'redemptions', 'history', 'products'];
    private const CUSTOMER_API_ACTIONS = ['dashboard', 'history', 'products', 'posts'];
    /** Actions a guest may call — everything else needs the token cookie. */
    private const GUEST_API_ACTIONS = ['products', 'posts'];
    /** Home gifts: how many the SSR chunk ships; the rest loads CSR after hydration. */
    private const HOME_GIFTS_SSR = 6;

    public function __construct(
        private Application $app,
        private RoyaltyRepositoryInterface $royaltyRepository,
        private GiftRepositoryInterface $giftRepository,
        private CustomerPointsRepositoryInterface $customerPointsRepository,
        private RedemptionRepositoryInterface $redemptionRepository,
        private RoyaltyContextResolver $contextResolver,
        private GiftService $giftService,
        private LinkedSiteRepositoryInterface $linkedSiteRepository,
        private ProductRepositoryInterface $productRepository,
        private SubsiteRepositoryInterface $subsiteRepository,
        private PostLinkRepositoryInterface $postLinkRepository,
        private ?AuthContextInterface $auth = null,
    ) {
    }

    public function handle(Request $request): Response
    {
        $pathParts = ApiPath::canonicalSegments($request->path());

        // API: /owlroyalty/api/customer/{dashboard|history}
        if (($pathParts[1] ?? '') === 'api' && ($pathParts[2] ?? '') === 'customer') {
            return $this->handleCustomerApi($request, $pathParts);
        }

        // Pages: /owlroyalty/{slug}[/{action}]
        if (count($pathParts) < 2 || $pathParts[0] !== 'owlroyalty') {
            return Response::json(['error' => 'Not found'], 404);
        }

        $action = (string) ($pathParts[2] ?? 'home');
        if (!in_array($action, self::PAGE_ACTIONS, true)) {
            return Response::json(['error' => 'Not found'], 404);
        }

        $context = $this->contextResolver->resolveBySlug((string) $pathParts[1]);
        if ($context === null) {
            return Response::json(['error' => 'Royalty not found'], 404);
        }

        if (!($context['royalty']['is_active'] ?? false)) {
            return Response::json(['error' => 'Royalty is not active'], 403);
        }

        $action = $action === '' ? 'home' : $action;

        return Response::html($this->shell($request, $context, $action), 200, ['Cache-Control' => 'no-cache']);
    }

    /**
     * GET /owlroyalty/api/customer/dashboard
     * GET /owlroyalty/api/customer/history
     * GET /owlroyalty/api/customer/products  (guest OK)
     *
     * @param list<string> $pathParts
     */
    private function handleCustomerApi(Request $request, array $pathParts): Response
    {
        $action = (string) ($pathParts[3] ?? '');
        if ($request->method() !== 'GET' || count($pathParts) !== 4 || !in_array($action, self::CUSTOMER_API_ACTIONS, true)) {
            return Response::json(['error' => 'Not found'], 404);
        }

        $identifier = trim((string) $request->query('royalty_external_id', ''));
        if ($identifier === '') {
            return Response::json(['error' => 'royalty_external_id required'], 400);
        }

        // The storefront passes the slug; fall back to the external id so both
        // spellings resolve.
        $context = $this->resolveContext($identifier);
        if ($context === null) {
            return Response::json(['error' => 'Royalty not found'], 404);
        }

        if (!($context['royalty']['is_active'] ?? false)) {
            return Response::json(['error' => 'Royalty is not active'], 403);
        }

        $royalty = $context['royalty'];
        $royaltyExternalId = (string) ($royalty['external_id'] ?? '');

        if (in_array($action, self::GUEST_API_ACTIONS, true)) {
            return $action === 'posts'
                ? $this->handlePosts($request, $context)
                : $this->handleProducts($request, $context);
        }

        $customerExternalId = $this->getUserId($request);

        if ($customerExternalId === '') {
            return Response::json(['error' => 'Authentication required'], 401);
        }

        if ($action === 'dashboard') {
            return $this->handleDashboard($royalty, $royaltyExternalId, $customerExternalId);
        }

        return $this->handleHistory($royalty, $royaltyExternalId, $customerExternalId);
    }

    /**
     * GET /owlroyalty/api/customer/products?royalty_external_id=…&offset=&limit=
     *
     * Every active product of the BookPress sub-sites linked to this royalty
     * site — the same catalog the customer would see on the sub-site itself.
     * Each item links back to the original BookPress product URL (custom
     * domain included). Guests may call this.
     */
    private function handleProducts(Request $request, array $context): Response
    {
        $royalty = $context['royalty'];
        $businessId = (string) ($royalty['business_id'] ?? '');
        $royaltyExternalId = (string) ($royalty['external_id'] ?? '');

        $offset = max(0, (int) $request->query('offset', 0));
        $limit = min(48, max(1, (int) $request->query('limit', 12)));
        $keyword = trim((string) $request->query('q', ''));

        $linkedSites = $this->linkedSiteRepository->getActiveLinkedSites($businessId, $royaltyExternalId);

        // Sub-site rows carry the custom domain (if any) used to rebuild the
        // original product URL; site titles give the card its store label.
        //
        // linked_sites.bookpress_subsite_id stores the subsite_id column
        // (e.g. "cheephub"), while SubsiteRepository::findById() matches on
        // external_id — so findBySiteId() is the correct lookup. The business
        // id differs per row (royalty rows may be single-tenant/empty), so
        // fall back through the known candidates.
        $businessCandidates = array_values(array_unique(array_filter([
            $businessId,
            (string) ($context['business_id'] ?? ''),
            (string) $this->app->config('bookpress.headless.business_id', ''),
        ])));

        $subsites = [];
        foreach ($linkedSites as $linked) {
            $subsiteId = (string) ($linked['bookpress_subsite_id'] ?? '');
            if ($subsiteId === '' || isset($subsites[$subsiteId])) {
                continue;
            }

            $row = null;
            foreach ($businessCandidates as $candidate) {
                $row = $this->subsiteRepository->findBySiteId($candidate, $subsiteId);
                if ($row !== null) {
                    break;
                }
            }
            $subsites[$subsiteId] = $row;
        }

        // ProductRepository::search() filters one subsite at a time, so query
        // each linked site and merge before slicing. Every search here is
        // bounded (small linked-site sets) — fine for a storefront list.
        $baseUrl = $this->requestBaseUrl($request);
        $items = [];
        $total = 0;

        foreach ($subsites as $subsiteId => $subsiteRow) {
            if (!is_array($subsiteRow)) {
                continue;
            }

            // Multi-tenancy: products live under the sub-site's own business
            // (same rule as SubsiteController) — the royalty row's business_id
            // may be empty on single-tenant installs.
            $productBusinessId = trim((string) ($subsiteRow['business_id'] ?? ''));
            if ($productBusinessId === '') {
                $productBusinessId = $businessId;
            }

            $filters = ['subsite_id' => $subsiteId, 'is_active' => 1];
            if ($keyword !== '') {
                $filters['keyword'] = $keyword;
            }

            // Pull the full active set per site (offset slicing happens once
            // after the merge so pagination stays stable across sites).
            $result = $this->productRepository->search($productBusinessId, $filters, 0, 500);
            $total += (int) ($result['total'] ?? 0);

            $subsiteModel = Subsite::fromArray($subsiteRow);
            $siteTitle = trim((string) ($subsiteRow['title'] ?? ''));
            if ($siteTitle === '') {
                $siteTitle = $subsiteModel->slug;
            }

            foreach (($result['items'] ?? []) as $product) {
                $items[] = $this->mapProduct($product, $subsiteModel, $baseUrl, $siteTitle);
            }
        }

        usort($items, static fn (array $a, array $b): int => ($b['created_at'] ?? 0) <=> ($a['created_at'] ?? 0));

        $page = array_slice($items, $offset, $limit);

        return Response::json([
            'royalty' => [
                'title' => $royalty['title'] ?? '',
                'currency_label' => $royalty['currency_label'] ?? 'xu',
                'currency_symbol' => $royalty['currency_symbol'] ?? '🪙',
            ],
            'products' => $page,
            'total' => $total,
            'offset' => $offset,
            'limit' => $limit,
            'sites' => count($subsites),
        ]);
    }

    /**
     * GET /owlroyalty/api/customer/posts?royalty_external_id=…
     *
     * Published platform posts (bow_posts) linked to this royalty site via
     * owlroyalty_post_links — the storefront home's "Bài viết" section.
     * Guests may call it; the section renders client-side after hydration.
     *
     * @param array<string, mixed> $context
     */
    private function handlePosts(Request $request, array $context): Response
    {
        $royalty = $context['royalty'];
        $royaltyExternalId = (string) ($royalty['external_id'] ?? '');
        $limit = min(48, max(1, (int) $request->query('limit', 12)));

        $rows = $this->postLinkRepository->getActivePosts($royaltyExternalId, $limit);
        $baseUrl = $this->requestBaseUrl($request);

        $posts = [];
        foreach ($rows as $row) {
            $slug = trim((string) ($row['slug'] ?? ''));
            if ($slug === '') {
                continue;
            }

            $excerpt = trim((string) ($row['excerpt'] ?? ''));
            if ($excerpt === '') {
                $excerpt = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($row['content'] ?? ''))) ?? '');
                if (mb_strlen($excerpt) > 160) {
                    $excerpt = rtrim(mb_substr($excerpt, 0, 160)) . '…';
                }
            }

            $published = (string) ($row['published_at'] ?? '');
            if ($published === '') {
                $published = (string) ($row['created_at'] ?? '');
            }

            $posts[] = [
                'id' => (int) ($row['id'] ?? 0),
                'title' => (string) ($row['title'] ?? ''),
                'slug' => $slug,
                'excerpt' => $excerpt,
                // SmartRouter resolves /{slug} to the single post.
                'url' => $baseUrl . '/' . $slug,
                'published_at' => strtotime($published) ?: 0,
            ];
        }

        return Response::json([
            'royalty' => [
                'title' => $royalty['title'] ?? '',
            ],
            'posts' => $posts,
            'total' => count($posts),
            'limit' => $limit,
        ]);
    }

    /**
     * @param array<string, mixed> $product
     * @return array<string, mixed>
     */
    private function mapProduct(array $product, Subsite $subsite, string $baseUrl, string $siteTitle): array
    {
        $sku = trim((string) ($product['sku'] ?? ''));
        $slug = trim((string) ($product['slug'] ?? ''));
        $path = 'product/' . ($sku !== '' ? $sku : $slug);

        $price = (int) ($product['price'] ?? 0);
        $salePrice = $product['sale_price'] ?? null;
        $salePrice = ($salePrice === null || $salePrice === '') ? null : (int) $salePrice;

        return [
            'external_id' => (string) ($product['external_id'] ?? ''),
            'name' => (string) ($product['name'] ?? ''),
            'slug' => $slug,
            'sku' => $sku,
            'price' => $price,
            'sale_price' => $salePrice,
            'currency' => (string) ($product['currency'] ?? 'VND'),
            'image' => (string) ($product['image'] ?? ''),
            'site_title' => $siteTitle,
            'subsite_id' => $subsite->subsiteId,
            'created_at' => (int) ($product['created_at'] ?? 0),
            // Original BookPress URL — honours the sub-site's custom domain.
            'url' => $subsite->getSubsiteUrl($baseUrl, $path),
        ];
    }

    /**
     * Scheme + host of the current request — the base used to rebuild
     * /bookpress/{siteId}/product/{sku} links when no custom domain applies.
     */
    private function requestBaseUrl(Request $request): string
    {
        $scheme = 'http';
        $https = (string) ($request->server('HTTPS') ?? '');
        if ($https !== '' && strtolower($https) !== 'off') {
            $scheme = 'https';
        } elseif ((string) ($request->server('HTTP_X_FORWARDED_PROTO') ?? '') === 'https') {
            $scheme = 'https';
        }

        $host = trim((string) ($request->header('Host') ?? $request->server('HTTP_HOST') ?? ''));
        if ($host === '') {
            $host = (string) ($this->app->config('app.url', '') ?? '');
            $host = preg_replace('#^https?://#i', '', $host) ?? '';
        }

        return $scheme . '://' . $host;
    }

    private function handleDashboard(array $royalty, string $royaltyExternalId, string $customerExternalId): Response
    {
        $businessId = (string) ($royalty['business_id'] ?? '');

        $customerPoints = $this->customerPointsRepository->getCustomerBalance($businessId, $royaltyExternalId, $customerExternalId);

        if ($customerPoints === null) {
            return Response::json(['error' => 'Customer not found in royalty system'], 404);
        }

        // Get available gifts
        $availableGifts = $this->giftService->getAvailableGifts($businessId, $royaltyExternalId, $customerExternalId);

        // Get redemption history
        $redemptions = $this->redemptionRepository->getCustomerRedemptions($businessId, $royaltyExternalId, $customerExternalId);

        // Get recent transactions
        $transactions = $this->app->make(\PrestoWorld\Modules\OwlRoyalty\Contracts\TransactionRepositoryInterface::class)
            ->findByCustomer($businessId, $royaltyExternalId, $customerExternalId, 0, 20);

        // Tier info
        $tierLabels = [
            'bronze' => ['label' => 'Đồng', 'color' => '#CD7F32', 'icon' => '🥉'],
            'silver' => ['label' => 'Bạc', 'color' => '#C0C0C0', 'icon' => '🥈'],
            'gold' => ['label' => 'Vàng', 'color' => '#FFD700', 'icon' => '🥇'],
            'platinum' => ['label' => 'Bạch Kim', 'color' => '#E5E4E2', 'icon' => '💎'],
            'diamond' => ['label' => 'Kim Cương', 'color' => '#B9F2FF', 'icon' => '💠'],
        ];

        $tier = (string) ($customerPoints['tier'] ?? 'bronze');
        $tierInfo = $tierLabels[$tier] ?? $tierLabels['bronze'];
        $tierThresholds = TierThresholds::fromConfig($royalty['config'] ?? null);

        return Response::json([
            'royalty' => [
                'title' => $royalty['title'] ?? '',
                'currency_label' => $royalty['currency_label'] ?? 'xu',
                'currency_symbol' => $royalty['currency_symbol'] ?? '🪙',
            ],
            'tier_thresholds' => $tierThresholds,
            'customer' => [
                'customer_external_id' => (string) ($customerPoints['customer_external_id'] ?? $customerExternalId),
                'customer_name' => (string) ($customerPoints['customer_name'] ?? ''),
                'customer_mobile' => (string) ($customerPoints['customer_mobile'] ?? ''),
                'customer_email' => (string) ($customerPoints['customer_email'] ?? ''),
                'current_points' => (int) ($customerPoints['current_points'] ?? 0),
                'lifetime_earned' => (int) ($customerPoints['lifetime_earned'] ?? 0),
                'lifetime_redeemed' => (int) ($customerPoints['lifetime_redeemed'] ?? 0),
                'tier' => $tier,
                'tier_label' => $tierInfo['label'],
                'tier_color' => $tierInfo['color'],
                'tier_icon' => $tierInfo['icon'],
            ],
            'available_gifts' => $availableGifts,
            'redemptions' => $redemptions,
            'recent_transactions' => $transactions['items'] ?? [],
        ]);
    }

    private function handleHistory(array $royalty, string $royaltyExternalId, string $customerExternalId): Response
    {
        $businessId = (string) ($royalty['business_id'] ?? '');

        $transactions = $this->app->make(\PrestoWorld\Modules\OwlRoyalty\Contracts\TransactionRepositoryInterface::class)
            ->findByCustomer($businessId, $royaltyExternalId, $customerExternalId, 0, 100);

        $typeLabels = [
            'earn' => ['label' => 'Tích điểm', 'color' => '#10B981', 'icon' => '➕'],
            'purchase' => ['label' => 'Mua hàng', 'color' => '#3B82F6', 'icon' => '🛒'],
            'redeem' => ['label' => 'Đổi quà', 'color' => '#F59E0B', 'icon' => '🎁'],
            'expire' => ['label' => 'Hết hạn', 'color' => '#EF4444', 'icon' => '⏰'],
            'adjust' => ['label' => 'Điều chỉnh', 'color' => '#8B5CF6', 'icon' => '⚖️'],
        ];

        $items = $transactions['items'] ?? [];
        foreach ($items as &$txn) {
            $type = (string) ($txn['type'] ?? '');
            $txn['type_label'] = $typeLabels[$type]['label'] ?? $type;
            $txn['type_color'] = $typeLabels[$type]['color'] ?? '#6B7280';
            $txn['type_icon'] = $typeLabels[$type]['icon'] ?? '📝';
        }
        unset($txn);

        return Response::json([
            'royalty' => [
                'title' => $royalty['title'] ?? '',
                'currency_label' => $royalty['currency_label'] ?? 'xu',
                'currency_symbol' => $royalty['currency_symbol'] ?? '🪙',
            ],
            // The storefront renders a flat list (filter/slice), not the
            // {items, total} envelope the admin APIs use.
            'transactions' => $items,
        ]);
    }

    /**
     * @return array{royalty: array<string, mixed>, subsite: array<string, mixed>, store: array<string, mixed>, business_id: string, subsite_id: string, store_id: string, owner_id: string}|null
     */
    private function resolveContext(string $identifier): ?array
    {
        $context = $this->contextResolver->resolveBySlug($identifier);
        if ($context === null) {
            $context = $this->contextResolver->resolveByRoyaltyId($identifier);
        }

        return $context;
    }

    /**
     * @param array<string, mixed> $context
     */
    private function shell(Request $request, array $context, string $action): string
    {
        $royalty = $context['royalty'];
        $slug = (string) ($royalty['slug'] ?? '');
        $title = trim((string) ($royalty['title'] ?? ''));
        if ($title === '') {
            $title = $slug;
        }

        [$cssFiles, $jsFiles] = $this->collectAssets();

        $description = trim((string) ($royalty['description'] ?? ''));
        if ($description === '') {
            $description = 'Tích điểm mỗi khi mua sắm và đổi quà tại ' . $title . '.';
        }

        $royaltyState = [
            'title' => $title,
            'description' => $description,
            'currency_label' => (string) ($royalty['currency_label'] ?? 'xu'),
            'currency_symbol' => (string) ($royalty['currency_symbol'] ?? '🪙'),
            'points_per_currency' => (int) ($royalty['points_per_currency'] ?? 1000),
            'min_redemption_points' => (int) ($royalty['min_redemption_points'] ?? 1000),
        ];

        // The storefront has no auth of its own — the platform cookie identifies
        // the customer. Inject identity + balance so the header renders without
        // an extra round-trip. A logged-in customer with no points record yet
        // gets a zero balance — never null, or the UI would show the guest
        // "Đăng nhập để đổi" state to someone who already logged in.
        $user = $this->resolveUser($request);
        $customerPoints = null;
        if ($user !== null) {
            $customerPoints = $this->customerPointsRepository->getCustomerBalanceOrZero(
                (string) ($royalty['business_id'] ?? ''),
                (string) ($royalty['external_id'] ?? ''),
                $user['id'],
                $user['name'],
            );
        }

        // May this customer open the owner console (/{slug}/dashboard)? Same
        // rule as OwlRoyaltySiteDashboardController: royalty owner or root.
        // Guests and regular customers never see the menu link (they'd get a 403).
        $canManage = false;
        if ($user !== null) {
            $canManage = ($royalty['owner_id'] ?? '') === $user['id']
                || BookPressAccess::isRootUser(['user_id' => $user['id']]);
        }

        $state = [
            'slug' => $slug,
            'apiUrl' => '/owlroyalty/api',
            'royalty' => $royaltyState,
            'user' => $user,
            'customerPoints' => $customerPoints,
            'canManage' => $canManage,
            // Full request location + render clock: the SSR bundle and the
            // client must compute identical login redirects and relative
            // times, or hydrateRoot would see mismatched text.
            'pathname' => $this->requestLocation($request),
            'now' => (int) round(microtime(true) * 1000),
        ];

        // Hybrid render — home page only: server-render the products section
        // and the first chunk of the gifts list so the HTML ships complete and
        // React hydrates it instead of fetching into an empty shell. The other
        // five pages stay pure CSR (empty root → createRoot).
        $ssrHtml = '';
        if ($action === 'home') {
            $initialData = $this->buildInitialData($request, $slug);
            if ($initialData !== null) {
                $state['initialData'] = $initialData;
            }

            $ssrHtml = $this->renderServerSide($state['pathname'], $state);
        }

        $pageTitle = $title . ' — Tích điểm & Đổi quà';
        $html = '<!DOCTYPE html>' . "\n";
        $html .= '<html lang="vi">' . "\n";
        $html .= '<head>' . "\n";
        $html .= '  <meta charset="UTF-8" />' . "\n";
        $html .= '  <meta name="viewport" content="width=device-width, initial-scale=1.0" />' . "\n";
        $html .= '  <title>' . htmlspecialchars($pageTitle, ENT_QUOTES) . '</title>' . "\n";
        $html .= '  <meta name="description" content="' . htmlspecialchars($description, ENT_QUOTES) . '" />' . "\n";
        $html .= '  <meta property="og:type" content="website" />' . "\n";
        $html .= '  <meta property="og:title" content="' . htmlspecialchars($pageTitle, ENT_QUOTES) . '" />' . "\n";
        $html .= '  <meta property="og:description" content="' . htmlspecialchars($description, ENT_QUOTES) . '" />' . "\n";
        $html .= '  <link rel="preconnect" href="https://fonts.googleapis.com" />' . "\n";
        $html .= '  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />' . "\n";
        $html .= '  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />' . "\n";

        foreach ($cssFiles as $cssFile) {
            $html .= '  <link rel="stylesheet" href="' . htmlspecialchars($cssFile, ENT_QUOTES) . '" />' . "\n";
        }

        $html .= '</head>' . "\n";
        $html .= '<body class="owlroyalty-public">' . "\n";
        $html .= '  <div id="owlroyalty-root">' . $ssrHtml . '</div>' . "\n";
        // Escape "</" so a payload value can never close the inline script.
        $stateJson = json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $stateJson = is_string($stateJson) ? str_replace('</', '<\/', $stateJson) : '{}';
        $html .= '  <script>window.__OWLROYALTY_PUBLIC__ = ' . $stateJson . ';</script>' . "\n";

        foreach ($jsFiles as $jsFile) {
            $html .= '  <script src="' . htmlspecialchars($jsFile, ENT_QUOTES) . '" defer></script>' . "\n";
        }

        $html .= '</body>' . "\n";
        $html .= '</html>';

        return $html;
    }

    /**
     * Entry JS + CSS of the standalone storefront bundle, resolved from its
     * own Vite manifest (public/.vite/manifest.json — NOT the admin bundle's;
     * that one externalises react/react-query globals only the dashboard SPA
     * provides, and crashes public pages with "ReactJSXRuntime is not
     * defined").
     *
     * @return array{0: list<string>, 1: list<string>}
     */
    private function collectAssets(): array
    {
        $moduleDir = 'public/assets/modules/OwlRoyalty/public';
        $manifestPath = base_path($moduleDir . '/.vite/manifest.json');
        if (!is_file($manifestPath)) {
            return [[], []];
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        if (!is_array($manifest)) {
            return [[], []];
        }

        $cssFiles = [];
        $jsFiles = [];
        $seenCss = [];

        foreach ($manifest as $node) {
            if (!is_array($node)) {
                continue;
            }

            // Entry JS — the storefront bundle.
            if (($node['isEntry'] ?? false) === true) {
                $entry = ltrim((string) ($node['file'] ?? ''), '/');
                if ($entry !== '' && is_file(base_path($moduleDir . '/' . $entry))) {
                    $jsFiles[] = '/assets/modules/OwlRoyalty/public/' . $entry . '?v=' . filemtime(base_path($moduleDir . '/' . $entry));
                }
            }

            // CSS: the entry's `css[]` list plus standalone style nodes — Vite
            // lib mode emits the stylesheet as its own manifest entry
            // ({"style.css": {...}}) instead of linking it from the entry.
            $candidates = (array) ($node['css'] ?? []);
            $file = ltrim((string) ($node['file'] ?? ''), '/');
            if ($file !== '' && str_ends_with($file, '.css')) {
                $candidates[] = $file;
            }

            foreach ($candidates as $css) {
                $relative = ltrim((string) $css, '/');
                if ($relative === '' || isset($seenCss[$relative])) {
                    continue;
                }
                $seenCss[$relative] = true;
                if (is_file(base_path($moduleDir . '/' . $relative))) {
                    $cssFiles[] = '/assets/modules/OwlRoyalty/public/' . $relative . '?v=' . filemtime(base_path($moduleDir . '/' . $relative));
                }
            }
        }

        return [$cssFiles, $jsFiles];
    }

    /**
     * Path + query string of the current request — the location the SSR
     * bundle renders and the login redirect target.
     */
    private function requestLocation(Request $request): string
    {
        $query = $request->query();
        return $request->path() . (is_array($query) && $query !== [] ? '?' . http_build_query($query) : '');
    }

    /**
     * Per-page snapshot for hybrid rendering: runs this module's own customer
     * API handlers in-process (same auth, same shaping as the HTTP APIs), so
     * the injected data is byte-identical to what the client would fetch and
     * hydrateRoot sees no difference. Null → the shell still serves, the page
     * falls back to client-side fetching.
     *
     * @param array<string, mixed> $queryExtra
     * @return array<string, mixed>|null
     */
    private function apiSnapshot(Request $request, string $path, array $query): ?array
    {
        $response = $this->customerApiResponse($request, $path, $query);
        if ($response->getStatusCode() !== 200) {
            return null;
        }

        $data = json_decode($response->getContent(), true);
        return is_array($data) ? $data : null;
    }

    /**
     * Dispatch a customer API path through the owning controller with a
     * synthetic GET request — cookies (identity) and server/headers (product
     * base URL) are carried over from the real page request.
     *
     * @param array<string, mixed> $query
     */
    private function customerApiResponse(Request $original, string $path, array $query): Response
    {
        $sub = new Request(
            method: 'GET',
            uri: $path . '?' . http_build_query($query),
            query: $query,
            server: $original->server(),
            cookies: $original->cookies(),
        );

        // gifts/redemptions live in GiftController; dashboard/history/products
        // are handled by this controller.
        if (str_ends_with($path, '/customer/gifts') || str_ends_with($path, '/customer/redemptions')) {
            return $this->app->make(GiftController::class)->handle($sub);
        }

        return $this->handle($sub);
    }

    /**
     * Server-rendered snapshot of the home page (the only hybrid page).
     *
     * @return array<string, mixed>|null
     */
    private function buildInitialData(Request $request, string $identifier): ?array
    {
        try {
            return $this->initialHome($request, $identifier);
        } catch (\Throwable) {
            // Never let snapshot building break the shell — CSR fallback.
            return null;
        }
    }

    /**
     * Home: featured gifts (first chunk only — the rest loads client-side
     * after hydration) + featured products, like the client fetches.
     *
     * gifts_partial tells the client there is more to load; products is the
     * full section so the client skips its own fetch when injected.
     */
    private function initialHome(Request $request, string $identifier): ?array
    {
        $gifts = $this->apiSnapshot($request, '/owlroyalty/api/customer/gifts', [
            'royalty_external_id' => $identifier,
        ]);
        $products = $this->apiSnapshot($request, '/owlroyalty/api/customer/products', [
            'royalty_external_id' => $identifier,
            'limit' => 8,
        ]);

        if ($gifts === null || $products === null) {
            return null;
        }

        $allGifts = (array) ($gifts['gifts'] ?? []);
        $chunk = self::HOME_GIFTS_SSR;

        return [
            'gifts' => array_slice($allGifts, 0, $chunk),
            'gifts_partial' => count($allGifts) > $chunk,
            'products' => (array) ($products['products'] ?? []),
        ];
    }

    /**
     * Hybrid render: spawn Node to renderToString() the storefront route and
     * inline the HTML into #owlroyalty-root — React then hydrates it instead
     * of rendering from scratch. Every failure mode (no Node binary, no SSR
     * bundle, render error, bad payload) yields '' and the page degrades to
     * the previous client-rendered behaviour.
     */
    private function renderServerSide(string $location, array $state): string
    {
        $node = getenv('OWLRSSR_NODE');
        if (!is_string($node) || $node === '') {
            $node = is_executable('/opt/homebrew/bin/node')
                ? '/opt/homebrew/bin/node'
                : '/usr/local/bin/node';
        }
        if ($node === 'off' || !is_executable($node)) {
            return '';
        }

        $runner = base_path('modules/OwlRoyalty/scripts/ssr-render.mjs');
        $bundle = base_path('modules/OwlRoyalty/dist-ssr/render.mjs');
        if (!is_file($runner) || !is_file($bundle)) {
            return '';
        }

        $payloadFile = tempnam(sys_get_temp_dir(), 'owlssr');
        if ($payloadFile === false) {
            return '';
        }

        $payload = json_encode(
            ['location' => $location, 'state' => $state],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
        if ($payload === false || file_put_contents($payloadFile, $payload) === false) {
            @unlink($payloadFile);
            return '';
        }

        $command = escapeshellarg($node) . ' ' . escapeshellarg($runner)
            . ' ' . escapeshellarg($payloadFile) . ' 2>/dev/null';
        $html = shell_exec($command);

        // The runner unlinks the payload itself; clean up if it never ran.
        if (is_file($payloadFile)) {
            @unlink($payloadFile);
        }

        if (!is_string($html)) {
            return '';
        }

        $html = trim($html);
        // Only accept real markup — an error trace on stdout would break the
        // document, while an empty result simply means "render client-side".
        return $html !== '' && str_starts_with($html, '<') ? $html : '';
    }

    /**
     * ModuleRouter::dispatch() bypasses AuthMiddleware, so AuthContext holds
     * no token even when the auth cookie is present. Fall back to loading the
     * cookie directly (same as AbstractSiteController::authorize()).
     *
     * @return array<string, mixed>
     */
    private function resolvePayload(Request $request): array
    {
        $payload = $this->auth?->getToken()?->getPayload();
        $payload = is_array($payload) ? $payload : [];

        if (($payload['user_id'] ?? '') === '') {
            $tokenId = $request->cookie('token');
            if ($tokenId !== null) {
                $tokenStorage = app(\Witals\Framework\Contracts\Auth\TokenStorageInterface::class);
                $token = $tokenStorage->load($tokenId);
                if ($token !== null && is_array($loaded = $token->getPayload())) {
                    $payload = $loaded;
                }
            }
        }

        return $payload;
    }

    private function getUserId(Request $request): string
    {
        return trim((string) ($this->resolvePayload($request)['user_id'] ?? ''));
    }

    /**
     * @return array{id: string, name: string}|null
     */
    private function resolveUser(Request $request): ?array
    {
        $payload = $this->resolvePayload($request);
        $id = trim((string) ($payload['user_id'] ?? ''));
        if ($id === '') {
            return null;
        }

        $name = '';
        foreach (['name', 'full_name', 'email'] as $key) {
            if (!empty($payload[$key]) && is_string($payload[$key])) {
                $name = $payload[$key];
                break;
            }
        }

        return ['id' => $id, 'name' => $name];
    }
}
