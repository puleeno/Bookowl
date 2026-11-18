<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlRoyalty\Controllers\Http;

use PrestoWorld\Contracts\Admin\Dashboard\DashboardScreenRegistryInterface;
use PrestoWorld\Modules\OwlRoyalty\Contracts\RoyaltyRepositoryInterface;
use PrestoWorld\Modules\OwlRoyalty\Service\RoyaltyContextResolver;
use PrestoWorld\Modules\BookPress\Support\BookPressAccess;
use Witals\Framework\Contracts\Auth\AuthContextInterface;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Serve the OwlRoyalty site owner dashboard SPA at
 * /owlroyalty/{slug}/manage/dashboard.
 *
 * This is the admin dashboard for OwlRoyalty site owners (not the public customer-facing one).
 * It provides the 7 detailed screens: dashboard, gifts, linked-sites, product-credits, redemptions, customers, transactions.
 */
final class OwlRoyaltySiteDashboardController
{
    /** @var array<string, mixed> */
    private array $payload = [];

    public function __construct(
        private RoyaltyContextResolver $contextResolver,
        private RoyaltyRepositoryInterface $royaltyRepository,
        private ?AuthContextInterface $auth = null,
        private ?DashboardScreenRegistryInterface $screenRegistry = null,
    ) {
    }

    // Param name must match the route placeholder {screen} — Container::call
    // binds route params to method args BY NAME, so $screenId would stay null
    // and every deep link would fall back to the default screen.
    public function handle(Request $request, string $slug, ?string $screen = null): Response
    {
        $this->payload = $this->resolvePayload($request);
        $userId = trim((string) ($this->payload['user_id'] ?? ''));
        if ($userId === '') {
            $returnTo = $request->uri() ?: ("/owlroyalty/{$slug}/dashboard");
            $redirect = urlencode($returnTo);
            return Response::html('', 302, ['Location' => '/login?redirect=' . $redirect]);
        }

        $context = $this->contextResolver->resolveBySlug($slug);
        if ($context === null) {
            return Response::json(['error' => 'Royalty not found'], 404);
        }

        $royalty = $context['royalty'];
        $royaltyExternalId = (string) ($royalty['external_id'] ?? '');

        // Check if user owns this royalty or is root
        $isOwner = ($royalty['owner_id'] ?? '') === $userId;
        $isRoot = BookPressAccess::isRootUser(['user_id' => $userId]);

        if (!$isOwner && !$isRoot) {
            return Response::html('<!DOCTYPE html><html><body><h1>403 — Forbidden</h1><p>Bạn không có quyền truy cập dashboard của Royalty này.</p></body></html>', 403);
        }

        return Response::html($this->shell($request, $context, $screen), 200, ['Cache-Control' => 'no-cache']);
    }

    /**
     * ModuleRouter::dispatch() bypasses AuthMiddleware, so AuthContext holds no
     * token even when the auth cookie is present. Fall back to loading the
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

    /**
     * @param array<string, mixed> $context
     */
    private function shell(Request $request, array $context, ?string $screenId = null): string
    {
        $dashboardDir = base_path('public/assets/dashboard');
        [$cssFiles, $jsFiles] = $this->collectAssets($dashboardDir);

        $royalty = $context['royalty'];
        $royaltyExternalId = (string) ($royalty['external_id'] ?? '');
        $businessId = (string) ($royalty['business_id'] ?? '');
        $slug = (string) ($royalty['slug'] ?? '');

        $screens = $this->siteScreens($royaltyExternalId, $businessId);

        $dashboardUrl = "/owlroyalty/{$slug}/dashboard";
        // Landing is 'overview' (the bare base path), so every menu screen
        // deep-links as {base}/{screenId}.
        $menuItems = array_map(
            fn(array $screen): array => [
                'id' => $screen['id'],
                'label' => $screen['title'],
                'url' => $dashboardUrl . '/' . rawurlencode((string) $screen['id']),
                'priority' => $screen['position'],
                'icon' => $screen['icon'],
                'screenId' => $screen['id'],
            ],
            $screens,
        );

        // Landing = the Dashboard SPA's shared "overview" screen — the same
        // first screen as /dashboard (stat widgets + shortcut grid), scoped to
        // this Royalty's screens.
        $defaultScreenId = 'overview';

        // One 'owlroyalty' subsystem: the sidebar rail then resolves through
        // NAV_GROUP_CONFIGS exactly like /dashboard (rail = "Tổng Quan" +
        // "Tích Điểm & Đổi Quà", Level-2 drawer = the console's screens).
        $subsystems = [
            [
                'id' => 'owlroyalty',
                'label' => 'Tích Điểm & Đổi Quà',
                'subLabel' => 'Royalty: ' . (string) ($royalty['title'] ?? $slug),
                'icon' => 'Gift',
                'screenId' => 'owlroyalty-dashboard',
                'priority' => 26,
                'section' => 'loyalty',
                'items' => $menuItems,
            ],
        ];

        // Alias for the rail group's screenId (NAV_GROUP_CONFIGS loyalty
        // primaryScreenId = 'owlroyalty-dashboard'): without it the SPA's
        // unknown-screen fallback would bounce the click back to overview.
        // Same component as the "Tổng quan" menu screen.
        if (($bundleUrl = $this->owlRoyaltyBundleUrl()) !== null) {
            $screens[] = [
                'id' => 'owlroyalty-dashboard',
                'title' => 'Tổng Quan Royalty',
                'icon' => 'Gift',
                'position' => 5,
                'component' => null,
                'componentUrl' => $bundleUrl,
                'source' => 'module',
                'settings' => [],
            ];
        }

        // Overview widgets (rendered by the SPA's OverviewPage from
        // window.__moduleWidgets — registered by the OwlRoyalty bundle).
        $widgets = [
            [
                'id' => 'owlroyalty-stats',
                'title' => 'Số liệu Royalty',
                'component' => 'OwlRoyaltyStats',
                'grid' => 'full',
                'priority' => 10,
                'visible' => true,
                'props' => ['content' => '', 'column' => 0],
            ],
            [
                'id' => 'owlroyalty-shortcuts',
                'title' => 'Chức năng Royalty',
                'component' => 'OwlRoyaltyShortcuts',
                'grid' => 'full',
                'priority' => 20,
                'visible' => true,
                'props' => [
                    'content' => '',
                    'column' => 0,
                    'items' => array_map(
                        fn(array $item): array => [
                            'id' => (string) $item['screenId'],
                            'label' => (string) $item['label'],
                            'icon' => (string) $item['icon'],
                        ],
                        $menuItems,
                    ),
                ],
            ],
        ];

        $validScreenIds = array_merge(array_column($screens, 'id'), ['overview']);
        $activeScreenId = $screenId !== null && in_array($screenId, $validScreenIds, true)
            ? $screenId
            : $defaultScreenId;

        $screenTitle = 'Tổng Quan';
        foreach ($screens as $screen) {
            if (($screen['id'] ?? '') === $activeScreenId) {
                $screenTitle = (string) ($screen['title'] ?? $screenTitle);
                break;
            }
        }

        // Build menu sections - single group for OwlRoyalty site owner
        $menuSections = [
            [
                'id' => 'owlroyalty-site',
                'title' => 'Royalty: ' . ($royalty['title'] ?? $slug),
                'priority' => 10,
                'icon' => 'Gift',
                'screenId' => $defaultScreenId,
                'items' => $menuItems,
            ],
        ];

        // Get module bundles that register menus (for preloading)
        $menuBundles = $this->getMenuBundles();

        $siteState = [
            'slug' => $slug,
            'royaltyExternalId' => $royaltyExternalId,
            'businessId' => $businessId,
            'apiUrl' => '/owlroyalty/api',
            'royalty' => [
                'title' => (string) ($royalty['title'] ?? ''),
                'currency_label' => (string) ($royalty['currency_label'] ?? 'xu'),
                'currency_symbol' => (string) ($royalty['currency_symbol'] ?? '🪙'),
                'points_per_currency' => (int) ($royalty['points_per_currency'] ?? 1000),
            ],
            'storefrontUrl' => "/owlroyalty/{$slug}",
        ];

        $initialState = [
            'context' => 'owlroyalty-site',
            'user' => [
                'id' => (string) ($this->payload['user_id'] ?? ''),
                'name' => $this->displayName(),
                'role' => 'seller',
                'avatar' => null,
            ],
            'screens' => $screens,
            'menuSections' => $menuSections,
            'subsystems' => $subsystems,
            'widgets' => $widgets,
            'screenOptions' => [],
            'adminBar' => ['items' => []],
            'menuBundles' => $menuBundles,
            'page' => [
                'path' => $request->path(),
                'title' => $screenTitle,
                'screenId' => $activeScreenId,
            ],
        ];

        $html = '<!DOCTYPE html>' . "\n";
        $html .= '<html lang="vi">' . "\n";
        $html .= '<head>' . "\n";
        $html .= '  <meta charset="UTF-8" />' . "\n";
        $html .= '  <meta name="viewport" content="width=device-width, initial-scale=1.0" />' . "\n";
        $html .= '  <title>Royalty — ' . htmlspecialchars((string) ($royalty['title'] ?? 'Dashboard'), ENT_QUOTES) . '</title>' . "\n";

        // CSS order matters: BOTH sheets are full Tailwind builds in one
        // document, so at equal specificity the LAST stylesheet wins. The
        // Dashboard build scans OwlRoyalty sources too (@source in its
        // index.css), so dashboard.css is a superset and must come LAST —
        // otherwise its responsive rules (hidden md:flex, md:flex-row, …)
        // lose to the module sheet's base rules and the whole SPA frame
        // collapses (invisible sidebar, column wrapper). The module sheet
        // still provides its own component classes (.btn-*, .card, …) that
        // the Dashboard build does not define.
        foreach ($this->moduleCssFiles() as $cssFile) {
            $html .= '  <link rel="stylesheet" href="' . htmlspecialchars($cssFile, ENT_QUOTES) . '" />' . "\n";
        }

        foreach ($cssFiles as $cssFile) {
            $html .= '  <link rel="stylesheet" href="' . htmlspecialchars($cssFile, ENT_QUOTES) . '" />' . "\n";
        }

        $html .= '</head>' . "\n";
        $html .= '<body data-owlroyalty-site="' . htmlspecialchars($slug, ENT_QUOTES) . '" data-owlroyalty-manage="true">' . "\n";
        $html .= '  <div id="root"></div>' . "\n";
        $html .= '  <script>window.__OWLROYALTY_SITE__ = ' . json_encode($siteState, JSON_UNESCAPED_UNICODE) . ';</script>' . "\n";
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
        $payload = $this->payload;
        if (is_array($payload)) {
            foreach (['name', 'full_name', 'email'] as $key) {
                if (!empty($payload[$key]) && is_string($payload[$key])) {
                    return $payload[$key];
                }
            }
        }

        return 'Chủ Royalty';
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function siteScreens(string $royaltyExternalId, string $businessId): array
    {
        if ($this->screenRegistry === null) {
            return [];
        }

        $owlRoyaltyBundleUrl = $this->owlRoyaltyBundleUrl();

        $screens = [];
        foreach ($this->screenRegistry->getScreens() as $screen) {
            if (!str_starts_with($screen->getId(), 'owlroyaltysite-')) {
                continue;
            }

            $data = $screen->toArray();

            // Use OwlRoyalty bundle for OwlRoyalty site screens
            if ($owlRoyaltyBundleUrl) {
                $data['componentUrl'] = $owlRoyaltyBundleUrl;
            }

            $screens[] = $data;
        }

        return $screens;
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
     * Entry CSS files of the OwlRoyalty bundle (from the Vite manifest).
     *
     * @return list<string>
     */
    private function moduleCssFiles(): array
    {
        $manifestPath = base_path('public/assets/modules/OwlRoyalty/.vite/manifest.json');
        if (!is_file($manifestPath)) {
            return [];
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        if (!is_array($manifest)) {
            return [];
        }

        $cssFiles = [];
        foreach ($manifest as $node) {
            if (!is_array($node)) {
                continue;
            }

            // The entry's `css[]` list plus standalone style nodes — Vite lib
            // mode emits the stylesheet as its own manifest entry.
            $candidates = (array) ($node['css'] ?? []);
            $file = ltrim((string) ($node['file'] ?? ''), '/');
            if ($file !== '' && str_ends_with($file, '.css')) {
                $candidates[] = $file;
            }

            foreach ($candidates as $css) {
                $relative = ltrim((string) $css, '/');
                if ($relative === '' || isset($cssFiles[$relative])) {
                    continue;
                }
                $absolute = base_path('public/assets/modules/OwlRoyalty/' . $relative);
                if (is_file($absolute)) {
                    $cssFiles[$relative] = '/assets/modules/OwlRoyalty/' . $relative . '?v=' . filemtime($absolute);
                }
            }
        }

        return array_values($cssFiles);
    }

    /**
     * Resolve dashboard SPA assets from the Vite manifest (entry + CSS only)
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
    private function getMenuBundles(): array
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
}