<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use PrestoWorld\Contracts\Admin\Dashboard\DashboardScreenRegistryInterface;
use PrestoWorld\Modules\BookPress\Service\SiteContextResolver;
use PrestoWorld\Modules\BookPress\Service\StorefrontUrl;
use PrestoWorld\Modules\BookPress\Support\BookPressAccess;
use Witals\Framework\Contracts\Auth\AuthContextInterface;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Serve the BookPress sub-site dashboard SPA shell at
 * /bookpress/{siteId}/dashboard.
 *
 * It reuses the SAME dashboard SPA bundle as /dashboard (so there is no
 * front-end fragmentation) but injects a BookPress site context
 * (window.__BOOKPRESS_SITE__) so the React app loads only the sub-site's
 * screens. Authorization is enforced here in the backend: the requester must
 * be logged in AND be the sub-site's store owner or a root user.
 */
final class SiteDashboardController
{
    use BookPressLoginRedirect;

    public function __construct(
        private SiteContextResolver $sites,
        private ?AuthContextInterface $auth = null,
        private ?DashboardScreenRegistryInterface $screenRegistry = null,
    ) {
    }

    public function __invoke(Request $request, string $siteId, ?string $screenId = null): Response
    {
        $payload = $this->auth?->getToken()?->getPayload();
        $payload = is_array($payload) ? $payload : [];
        $userId = trim((string) ($payload['user_id'] ?? ''));
        if ($userId === '') {
            $returnTo = $request->uri() ?: ('/bookpress/' . $siteId . '/dashboard');
            $returnTo = preg_replace('#^/bookpress/[^/]+#', '', $returnTo) ?: $returnTo;
            if ($returnTo === '' || $returnTo[0] !== '/') {
                $returnTo = '/dashboard';
            }
            $host = (string) ($request->header('Host') ?? $request->server('HTTP_HOST') ?? '');
            if (str_contains($host, ':')) {
                $host = explode(':', $host)[0];
            }
            $isCustomDomain = $host !== '' && $host !== 'localhost'
                && $host !== parse_url((string) (getenv('APP_URL') ?: 'https://bookowl.org'), PHP_URL_HOST);
            if ($isCustomDomain) {
                $scheme = 'https';
                try {
                    if (method_exists($request, 'scheme')) {
                        $s = $request->scheme();
                        if (is_string($s) && $s !== '') {
                            $scheme = $s;
                        }
                    }
                } catch (\Throwable $e) {
                    $scheme = 'https';
                }
                $fullReturn = $scheme . '://' . $host . $returnTo;
                return $this->loginOrSsoRedirect($request, $fullReturn, true);
            }
            return $this->loginOrSsoRedirect($request, $returnTo, false);
        }

        $context = $this->sites->resolve($siteId);
        if ($context === null) {
            return Response::json(['error' => 'Subsite not found'], 404);
        }

        if ($context['owner_id'] !== $userId && !BookPressAccess::isRootUser($payload)) {
            return Response::html('<!DOCTYPE html><html><body><h1>403 — Forbidden</h1><p>Bạn không có quyền truy cập dashboard của sub-site này.</p></body></html>', 403);
        }

        return Response::html($this->shell($request, $context, $screenId), 200, ['Cache-Control' => 'no-cache']);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function shell(Request $request, array $context, ?string $screenId = null): string
    {
        $dashboardDir = base_path('public/assets/dashboard');
        [$cssFiles, $jsFiles] = $this->collectAssets($dashboardDir);

        $subsite = $context['subsite'];
        $store = $context['store'];
        $screens = $this->siteScreens();
        $defaultScreenId = 'bookpress-site-dashboard';
        $activeScreenId = $screenId !== null
            && in_array($screenId, array_column($screens, 'id'), true)
                ? $screenId
                : $defaultScreenId;
        $host = StorefrontUrl::hostFromHeaders(
            $request->header('Host') ?? $request->server('HTTP_HOST'),
            $request->header('X-Forwarded-Host'),
        );
        $domainMap = StorefrontUrl::domainMapFromFile();
        $isCleanHost = StorefrontUrl::isCleanHost($subsite, $host, $domainMap);
        $siteIdRaw = (string) ($subsite['subsite_id'] ?? '');
        $dashboardUrl = $isCleanHost
            ? '/dashboard'
            : '/bookpress/' . rawurlencode($siteIdRaw) . '/dashboard';
        $self = $this;
        $menuItems = array_map(
            fn(array $screen): array => [
                'id' => $screen['id'],
                'label' => $screen['title'],
                'url' => $dashboardUrl . ($screen['id'] === $defaultScreenId
                    ? ''
                    // Path-style ids ("owlroyalty/sites") keep their "/" —
                    // only each segment is percent-encoded.
                    : '/' . implode('/', array_map('rawurlencode', explode('/', (string) $screen['id'])))),
                'priority' => $screen['position'],
                'icon' => $screen['icon'],
                'screenId' => $screen['id'],
                'group' => $self->getScreenGroup($screen['id']),
            ],
            array_filter($screens, fn(array $s): bool => empty($s['hidden'])),
        );

        // Build menu sections by group
        $menuSections = $this->buildMenuSections($menuItems);

        // Get module bundles that register menus (for preloading)
        $menuBundles = $this->getMenuBundles();

        // Site-scoped OwlRoyalty API namespace, derived from the dashboard route
        // prefix (bookpress.route_prefix) so a custom prefix keeps working: the
        // screens of this site then call /bookpress/api/{siteId}/owlroyalty/…
        // instead of the global /owlroyalty/api/… namespace.
        $routeParts = explode('/', trim($request->path(), '/'));
        $owlRoyaltyApiBase = '/' . ($routeParts[0] ?: 'bookpress')
            . '/api/' . rawurlencode((string) ($subsite['subsite_id'] ?? ''))
            . '/owlroyalty';

        $customDomain = StorefrontUrl::customDomainOf($subsite);
        $storefrontAbsolute = StorefrontUrl::absoluteUrl($subsite, '');

        $siteState = [
            'siteId' => (string) ($subsite['subsite_id'] ?? ''),
            'apiUrl' => '/bookpress/api/' . rawurlencode((string) ($subsite['subsite_id'] ?? '')),
            'owlRoyaltyApiUrl' => $owlRoyaltyApiBase,
            'customDomain' => $customDomain,
            'custom_domain' => $customDomain,
            'store' => [
                'id' => (string) ($subsite['subsite_id'] ?? ''),
                'name' => (string) ($store['store_name'] ?? ''),
                'theme' => (string) ($store['theme'] ?? 'amber'),
                'logo' => (string) ($store['logo'] ?? ''),
                'customDomain' => $customDomain,
            ],
            'subsite' => [
                'title' => (string) ($subsite['title'] ?? ''),
                'theme' => (string) ($subsite['theme'] ?? 'amber'),
                'layout' => (string) ($subsite['layout'] ?? 'default'),
                'isActive' => (bool) ($subsite['is_active'] ?? false),
                'customDomain' => $customDomain,
                'custom_domain' => $customDomain,
                'sslStatus' => (string) ($subsite['ssl_status'] ?? 'none'),
            ],
            // Clean absolute origin when a custom domain is configured
            // (https://sachcugiare.vn), prefixed path otherwise.
            'storefrontUrl' => $storefrontAbsolute !== null
                ? rtrim($storefrontAbsolute, '/')
                : '/bookpress/' . rawurlencode((string) ($subsite['subsite_id'] ?? '')),
        ];

        $initialState = [
            'context' => 'bookpress',
            'user' => [
                'id' => (string) ($this->auth?->getToken()?->getPayload()['user_id'] ?? ''),
                'name' => $this->displayName(),
                'role' => 'seller',
                'avatar' => null,
            ],
            'screens' => $screens,
            'menuSections' => $menuSections,
            'widgets' => [],
            'screenOptions' => [],
            'adminBar' => ['items' => []],
            'menuBundles' => $menuBundles,
            'page' => [
                'path' => $request->path(),
                'title' => 'BookPress — ' . (string) ($subsite['title'] ?? $store['store_name'] ?? ''),
                'screenId' => $activeScreenId,
            ],
        ];

        $html = '<!DOCTYPE html>' . "\n";
        $html .= '<html lang="vi">' . "\n";
        $html .= '<head>' . "\n";
        $html .= '  <meta charset="UTF-8" />' . "\n";
        $html .= '  <meta name="viewport" content="width=device-width, initial-scale=1.0" />' . "\n";
        $html .= '  <title>BookPress — ' . htmlspecialchars((string) ($subsite['title'] ?? 'Dashboard'), ENT_QUOTES) . '</title>' . "\n";

        foreach ($cssFiles as $cssFile) {
            $html .= '  <link rel="stylesheet" href="' . htmlspecialchars($cssFile, ENT_QUOTES) . '" />' . "\n";
        }

        $html .= '</head>' . "\n";
        $html .= '<body data-bookpress-site="' . htmlspecialchars((string) ($subsite['subsite_id'] ?? ''), ENT_QUOTES) . '">' . "\n";
        $html .= '  <div id="root"></div>' . "\n";
        $html .= '  <script>window.__BOOKPRESS_SITE__ = ' . json_encode($siteState, JSON_UNESCAPED_UNICODE) . ';</script>' . "\n";
        $html .= '  <script>window.__OWLROYALTY_API_BASE__ = ' . json_encode($owlRoyaltyApiBase) . ';</script>' . "\n";
        $html .= '  <script>window.__INITIAL_DASHBOARD_STATE__ = ' . json_encode($initialState, JSON_UNESCAPED_UNICODE) . ';</script>' . "\n";

        foreach ($jsFiles as $jsFile) {
            $html .= '  <script src="' . htmlspecialchars($jsFile, ENT_QUOTES) . '" type="module" defer></script>' . "\n";
        }

        $html .= '</body>' . "\n";
        $html .= '</html>';

        return $html;
    }

    private function displayName(): string
    {
        $token = $this->auth?->getToken();
        $payload = $token?->getPayload();
        if (is_array($payload)) {
            foreach (['name', 'full_name', 'email'] as $key) {
                if (!empty($payload[$key]) && is_string($payload[$key])) {
                    return $payload[$key];
                }
            }
        }

        return 'Cửa hàng';
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function siteScreens(): array
    {
        if ($this->screenRegistry === null) {
            return [];
        }

        $bookPressBundleUrl = $this->bookPressBundleUrl();
        $owlRoyaltyBundleUrl = $this->owlRoyaltyBundleUrl();

        $screens = [];
        $hiddenScreens = ['bookpress-order-detail']; // sub-screens, not menu items
        foreach ($this->screenRegistry->getScreens() as $screen) {
            $id = $screen->getId();
            // BookPress screens ("bookpress-*") plus namespaced OwlRoyalty
            // screens ("owlroyalty/<name>") that live inside this dashboard.
            // Also include core media screens (upload, media-new).
            if (!str_starts_with($id, 'bookpress-') && !str_starts_with($id, 'owlroyalty/') && $id !== 'upload' && $id !== 'media-new') {
                continue;
            }

            $data = $screen->toArray();

            // Use OwlRoyalty bundle for OwlRoyalty screens, BookPress bundle for others
            if ((str_starts_with($id, 'bookpress-owlroyalty') || str_starts_with($id, 'owlroyalty/')) && $owlRoyaltyBundleUrl) {
                $data['componentUrl'] = $owlRoyaltyBundleUrl;
            } elseif ($bookPressBundleUrl) {
                $data['componentUrl'] = $bookPressBundleUrl;
            }

            $screens[] = $data;
        }

        // Register hidden sub-screens (no menu entry, but need componentUrl for navigation)
        foreach ($hiddenScreens as $hiddenId) {
            if (in_array($hiddenId, array_column($screens, 'id'), true)) {
                continue;
            }
            $screens[] = [
                'id' => $hiddenId,
                'title' => 'Chi tiết đơn hàng',
                'icon' => 'ShoppingCart',
                'position' => 0,
                'componentUrl' => $bookPressBundleUrl,
                'hidden' => true,
            ];
        }

        return $screens;
    }

    private function bookPressBundleUrl(): ?string
    {
        $manifestPath = base_path('public/assets/modules/BookPress/.vite/manifest.json');
        if (!is_file($manifestPath)) {
            return null;
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        if (!is_array($manifest)) {
            return null;
        }

        foreach ($manifest as $node) {
            if (!is_array($node) || ($node['isEntry'] ?? false) !== true || !is_string($node['file'] ?? null)) {
                continue;
            }

            $assetPath = base_path('public/assets/modules/BookPress/' . ltrim($node['file'], '/'));
            if (is_file($assetPath)) {
                return '/assets/modules/BookPress/' . ltrim($node['file'], '/');
            }
        }

        return null;
    }

    private function owlRoyaltyBundleUrl(): ?string
    {
        $manifestPath = base_path('public/assets/modules/OwlRoyalty/.vite/manifest.json');
        if (!is_file($manifestPath)) {
            return null;
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        if (!is_array($manifest)) {
            return null;
        }

        foreach ($manifest as $node) {
            if (!is_array($node) || ($node['isEntry'] ?? false) !== true || !is_string($node['file'] ?? null)) {
                continue;
            }

            $assetPath = base_path('public/assets/modules/OwlRoyalty/' . ltrim($node['file'], '/'));
            if (is_file($assetPath)) {
                return '/assets/modules/OwlRoyalty/' . ltrim($node['file'], '/');
            }
        }

        return null;
    }

    /**
     * Resolve dashboard SPA assets from the Vite manifest (entry + CSS only),
     * mirroring SpaController::serveNewDashboard so both dashboards load the
     * exact same bundle.
     *
     * @return array{0: list<string>, 1: list<string>}
     */
    private function collectAssets(string $dashboardDir): array
    {
        $manifestPath = $dashboardDir . '/.vite/manifest.json';
        if (is_file($manifestPath)) {
            $manifest = json_decode((string) file_get_contents($manifestPath), true);

            if (is_array($manifest)) {
                foreach ($manifest as $node) {
                    if (is_array($node) && ($node['isEntry'] ?? false) === true) {
                        $cssFiles = [];
                        $jsFiles = [];

                        foreach ((array) ($node['css'] ?? []) as $css) {
                            $absolute = $dashboardDir . '/' . ltrim((string) $css, '/');
                            if (is_file($absolute)) {
                                $cssFiles[] = '/assets/dashboard/' . ltrim((string) $css, '/') . '?v=' . filemtime($absolute);
                            }
                        }

                        $entryAbsolute = $dashboardDir . '/' . ltrim((string) ($node['file'] ?? ''), '/');
                        if (($node['file'] ?? '') !== '' && is_file($entryAbsolute)) {
                            $jsFiles[] = '/assets/dashboard/' . ltrim((string) $node['file'], '/') . '?v=' . filemtime($entryAbsolute);
                        }

                        if ($jsFiles !== []) {
                            return [$cssFiles, $jsFiles];
                        }
                    }
                }
            }
        }

return [[], []];
    }

    /** Get module bundle URLs that register menus (to preload on dashboard load) */
    protected function getMenuBundles(): array
    {
        $bundles = [];
        // Only preload OwlRoyalty bundle (others are IIFE with external deps like antd)
        $manifestPath = base_path('public/assets/modules/OwlRoyalty/.vite/manifest.json');
        if (is_file($manifestPath)) {
            $manifest = json_decode(file_get_contents($manifestPath), true);
            if (is_array($manifest)) {
                foreach ($manifest as $node) {
                    if (is_array($node) && ($node['isEntry'] ?? false) === true && ($node['file'] ?? '')) {
                        $bundles[] = "/assets/modules/OwlRoyalty/" . $node['file'];
                        break;
                    }
                }
            }
        }
        return $bundles;
    }

    /**
     * Map screen ID to menu group.
     */
    private function getScreenGroup(string $screenId): string
    {
        return match ($screenId) {
            'bookpress-site-dashboard', 'bookpress-catalog', 'bookpress-categories', 'bookpress-rental', 'bookpress-messages' => 'sales',
            'upload', 'media-new' => 'library',
            'bookpress-posts', 'bookpress-pages' => 'content',
            'bookpress-owlroyalty', 'bookpress-owlroyalty-dashboard', 'bookpress-owlroyalty-gifts', 'bookpress-owlroyalty-linked-sites', 'bookpress-owlroyalty-product-credits', 'bookpress-owlroyalty-redemptions', 'bookpress-owlroyalty-customers', 'bookpress-owlroyalty-transactions', 'owlroyalty/sites' => 'loyalty',
            'bookpress-promotions', 'bookpress-marketing' => 'marketing',
            'bookpress-pos-overview',
            'bookpress-pos-products',
            'bookpress-pos-categories',
            'bookpress-pos-orders',
            'bookpress-pos-logs',
            'bookpress-pos-config',
            'bookpress-pos-customers' => 'pos',
            'bookpress-audit' => 'content',
            'bookpress-facebook' => 'tools',
            'bookpress-nhanh' => 'pos',
            'bookpress-layout', 'bookpress-themes' => 'interface',
            'bookpress-settings' => 'settings',
            default => 'sales',
        };
    }

    /**
     * Build menu sections organized by group.
     *
     * @param list<array<string, mixed>> $menuItems
     * @return list<array<string, mixed>>
     */
    private function buildMenuSections(array $menuItems): array
    {
        $groups = [
            'sales' => [
                'id' => 'bookpress-sales',
                'title' => 'Bán hàng',
                'priority' => 10,
                'icon' => 'ShoppingCart',
                'items' => [],
            ],
            'pos' => [
                'id' => 'bookpress-pos',
                'title' => 'POS',
                'priority' => 15,
                'icon' => 'Store',
                'items' => [],
            ],
            'library' => [
                'id' => 'bookpress-library',
                'title' => 'Library',
                'priority' => 17,
                'icon' => 'Image',
                'items' => [],
            ],
            'content' => [
                'id' => 'bookpress-content',
                'title' => 'Quản lý nội dung',
                'priority' => 20,
                'icon' => 'FileText',
                'items' => [],
            ],
            'marketing' => [
                'id' => 'bookpress-marketing',
                'title' => 'Marketing',
                'priority' => 25,
                'icon' => 'Megaphone',
                'items' => [],
            ],
            'loyalty' => [
                'id' => 'bookpress-loyalty',
                'title' => 'Tích Điểm & Đổi Quà',
                'priority' => 26,
                'icon' => 'Gift',
                'items' => [],
            ],
            'tools' => [
                'id' => 'bookpress-tools',
                'title' => 'Công cụ',
                'priority' => 30,
                'icon' => 'ToolSvg',
                'items' => [],
            ],
            'interface' => [
                'id' => 'bookpress-interface',
                'title' => 'Giao diện',
                'priority' => 40,
                'icon' => 'Layout',
                'items' => [],
            ],
            'analytics' => [
                'id' => 'bookpress-analytics',
                'title' => 'Phân tích & Tối ưu',
                'priority' => 50,
                'icon' => 'BarChart2',
                'items' => [],
            ],
            'settings' => [
                'id' => 'bookpress-settings-group',
                'title' => 'Cài đặt',
                'priority' => 60,
                'icon' => 'Settings',
                'items' => [],
            ],
        ];

        foreach ($menuItems as $item) {
            $groupKey = $item['group'] ?? 'sales';
            if (isset($groups[$groupKey])) {
                $groups[$groupKey]['items'][] = $item;
            }
        }

        // Sort items within each group by priority
        foreach ($groups as &$group) {
            usort($group['items'], fn($a, $b) => ($a['priority'] ?? 0) <=> ($b['priority'] ?? 0));
        }

        // Filter out empty groups and sort groups by priority
        $result = array_values(array_filter($groups, fn($g) => !empty($g['items'])));
        usort($result, fn($a, $b) => ($a['priority'] ?? 0) <=> ($b['priority'] ?? 0));

        return $result;
    }
}
