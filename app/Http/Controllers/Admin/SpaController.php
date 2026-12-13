<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;
use Witals\Framework\Contracts\Auth\AuthContextInterface;
use PrestoWorld\Foundation\Admin\DashboardSubsystem;
use PrestoWorld\Admin\SkinManager;
use PrestoWorld\Contracts\Admin\Menu\MenuContextRepository;
use PrestoWorld\Contracts\Admin\Dashboard\DashboardScreenRegistryInterface;
use PrestoWorld\Contracts\Admin\Dashboard\DashboardWidgetRepository;
use PrestoWorld\AccessControl\AccessControlManager;
use PrestoWorld\Admin\ScreenOptions\ScreenOption;
use PrestoWorld\Admin\ScreenOptions\ScreenOptionsContext;
use PrestoWorld\Admin\AdminBar\AdminBarItem;
use PrestoWorld\Admin\AdminBar\AdminBarContext;
use PrestoWorld\Bridge\WordPress\Admin\Integration\SharedAdminBridge;
use Witals\Framework\Contracts\Container;

class SpaController
{
    protected bool $adminHooksDispatched = false;
    protected Container $container;

    /** Widget-to-component mapping */
    protected const WIDGET_COMPONENTS = [
        'at-a-glance'  => 'StatCards',
        'quick-draft'  => 'QuickDraft',
        'activity'     => 'ActivityLog',
        'events-news'  => 'EventsNews',
    ];

    public function __construct(
        protected SkinManager $skins,
        protected MenuContextRepository $menu,
        protected DashboardWidgetRepository $widgets,
        protected DashboardScreenRegistryInterface $screens,
        protected ?AuthContextInterface $auth = null,
        protected ?AccessControlManager $access = null,
        ?Container $container = null,
    ) {
        $this->container = $container ?? (function_exists('app') ? app(Container::class) : app()->make(Container::class));
    }

    protected const WP_SCREEN_MAP = [
        // Dashboard
        'index.php'           => 'dashboard',
        'admin.php'           => null, // determined by ?page= param

        // Posts
        'edit.php'            => 'posts',
        'post-new.php'        => 'post-new',
        'post.php'            => 'post',

        // Media
        'upload.php'          => 'upload',
        'media-new.php'       => 'media-new',

        // Pages
        'edit-pages.php'     => 'edit-pages',

        // Comments
        'edit-comments.php'  => 'edit-comments',

        // Appearance
        'themes.php'          => 'themes',
        'customize.php'       => 'customize',
        'widgets.php'         => 'widgets',
        'nav-menus.php'       => 'nav-menus',
        'theme-editor.php'    => 'theme-editor',

        // Plugins
        'plugins.php'         => 'plugins',
        'plugin-install.php'  => 'plugin-install',
        'plugin-editor.php'   => 'plugin-editor',

        // Users
        'users.php'           => 'users',
        'user-new.php'        => 'user-new',
        'user-edit.php'       => 'user-edit',
        'profile.php'         => 'profile',

        // Tools
        'tools.php'           => 'tools',
        'import.php'          => 'import',
        'export.php'          => 'export',
        'site-health.php'     => 'site-health',
        'site-health-info.php'=> 'site-health-info',

        // Settings
        'options-general.php' => 'settings',
        'options-writing.php' => 'options-writing',
        'options-reading.php' => 'options-reading',
        'options-discussion.php' => 'options-discussion',
        'options-media.php'   => 'options-media',
        'options-permalink.php' => 'options-privacy',
        'options-privacy.php' => 'options-privacy',

        // Updates
        'update-core.php'     => 'update-core',
    ];

    public function __invoke(Request $request): Response
    {
        $path = $request->path();

        // Serve new Dashboard module for /dashboard path
        if ($path === '/dashboard') {
            return $this->serveNewDashboard($request);
        }

        $skin = $this->resolveSkin($path, $request);
        $screenId = $this->resolveScreenId($request);

        $menuSections = $this->buildMenuSections();
        $screens = $this->buildScreens($menuSections);

        $screenTitle = 'Dashboard';
        foreach ($screens as $s) {
            if (($s['id'] ?? '') === $screenId) {
                $screenTitle = $s['title'] ?? 'Dashboard';
                break;
            }
        }

        $initialState = [
            'user' => $this->getUserState(),
            'screens' => $screens,
            'menuSections' => $menuSections,
            'subsystems' => $this->buildSubsystemNav(),
            'widgets' => $this->buildWidgets(),
            'screenOptions' => $this->buildScreenOptions(),
            'adminBar' => $this->buildAdminBar()->toArray(),
            'page' => [
                'path' => $request->path(),
                'title' => $screenTitle,
                'screenId' => $screenId,
            ],
        ];

        $html = $skin->renderLayout('', [
            'title' => $screenTitle,
            'initialState' => $initialState,
        ]);

        return Response::html($html);
    }

    /**
     * Serve the Seller Center SPA for /dashboard and its dynamic screen
     * routes (/dashboard/{screen}), e.g. /dashboard/orders.
     */
    public function dashboard(Request $request, ?string $screen = null): Response
    {
        // Gate the dashboard SPA shell behind a valid auth token.
        //
        // AdminAuthMiddleware now always enforces auth for /dashboard, but this
        // controller-level check stays as a safety net (same pattern as
        // SiteEditorController) so a valid token is still required to render
        // the SPA shell — a missing/expired token can never look "logged in".
        // Authenticated users without a root/admin role are sent home.
        if (($denied = $this->denyDashboardAccess($request)) !== null) {
            return $denied;
        }

        return $this->serveNewDashboard($request, $screen);
    }

    /**
     * Serve the SPA for a record deep link (/dashboard/{screen}/{id}).
     * The screen receives the id from the browser path.
     */
    public function dashboardRecord(Request $request, string $screen, string $id): Response
    {
        if (($denied = $this->denyDashboardAccess($request)) !== null) {
            return $denied;
        }

        return $this->serveNewDashboard($request, $screen);
    }

    /** Roles allowed on /dashboard itself: ACL root plus admin equivalents. */
    protected const DASHBOARD_ROLES = ['root', 'admin', 'super_admin', 'administrator'];

    /**
     * Dashboard access guard (safety net behind AdminAuthMiddleware):
     * guests go to login, authenticated users without a root/admin role
     * are redirected to the home page. Returns null when access is allowed.
     */
    protected function denyDashboardAccess(Request $request): ?Response
    {
        $token = $this->auth?->getToken();
        if ($token === null) {
            $redirect = urlencode($request->uri());
            return Response::html('', 302, ['Location' => '/login?redirect=' . $redirect]);
        }

        if (!$this->isDashboardPrivilegedUser($token)) {
            return Response::html('', 302, ['Location' => '/']);
        }

        return null;
    }

    protected function isDashboardPrivilegedUser(\Witals\Framework\Contracts\Auth\TokenInterface $token): bool
    {
        $payload = $token->getPayload();

        $userId = $payload['user_id'] ?? null;
        if (
            $this->access !== null
            && (is_int($userId) || is_string($userId))
            && (string) $userId !== ''
            && $this->access->hasRole((string) $userId, 'root')
        ) {
            return true;
        }

        $actor = $this->auth?->getActor();
        if ($actor !== null) {
            if (method_exists($actor, 'hasRole')) {
                foreach (self::DASHBOARD_ROLES as $role) {
                    if ($actor->hasRole($role)) {
                        return true;
                    }
                }
            }
            if (property_exists($actor, 'role') && in_array($actor->role, self::DASHBOARD_ROLES, true)) {
                return true;
            }
            if ($actor instanceof \ArrayAccess && isset($actor['role']) && in_array($actor['role'], self::DASHBOARD_ROLES, true)) {
                return true;
            }
        }

        $role = $payload['role'] ?? $payload['roles'] ?? null;
        if (is_string($role)) {
            return in_array(strtolower($role), self::DASHBOARD_ROLES, true);
        }
        if (is_array($role)) {
            return !empty(array_intersect(array_map('strtolower', $role), self::DASHBOARD_ROLES));
        }

        return false;
    }

    protected function serveNewDashboard(Request $request, ?string $screen = null): Response
    {
        $dashboardDir = __DIR__ . '/../../../../public/assets/dashboard';

        if (is_dir($dashboardDir)) {
            [$cssFiles, $jsFiles] = $this->collectDashboardAssets($dashboardDir);

            // Build HTML with proper asset tags
            $html = '<!DOCTYPE html>' . "\n";
            $html .= '<html lang="en">' . "\n";
            $html .= '<head>' . "\n";
            $html .= '  <meta charset="UTF-8" />' . "\n";
            $html .= '  <meta name="viewport" content="width=device-width, initial-scale=1.0" />' . "\n";
            $html .= '  <title>PrestoWorld Dashboard</title>' . "\n";

            // Inject CSS
            foreach ($cssFiles as $cssFile) {
                $html .= '  <link rel="stylesheet" href="' . $cssFile . '" />' . "\n";
            }

            $html .= '</head>' . "\n";
            $html .= '<body>' . "\n";
            $html .= '  <div id="root"></div>' . "\n";

            // Inject initial state (screen resolved from the route)
            $initialState = $this->getNewDashboardInitialState($request, $screen, $request->path());
            $html .= '  <script>window.__INITIAL_DASHBOARD_STATE__ = ' . json_encode($initialState, JSON_UNESCAPED_UNICODE) . ';</script>' . "\n";

            // Inject JS files (entry only — lazy chunks load on demand)
            foreach ($jsFiles as $jsFile) {
                $html .= '  <script src="' . $jsFile . '" type="module" defer></script>' . "\n";
            }

            $html .= '</body>' . "\n";
            $html .= '</html>';

            // Never cache the HTML so the latest bundle is always referenced
            return Response::html($html, 200, ['Cache-Control' => 'no-cache']);
        }

        // Fall back to old behavior
        return $this->__invoke($request);
    }

    /**
     * Resolve dashboard assets from the Vite manifest (entry + its CSS only)
     * so per-route lazy chunks are fetched on demand. Falls back to globbing
     * when the manifest is absent.
     *
     * @return array{0: list<string>, 1: list<string>}
     */
    protected function collectDashboardAssets(string $dashboardDir): array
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

        // Legacy fallback: inject every asset under the output directory
        $cssFiles = [];
        $jsFiles = [];

        $cssDir = $dashboardDir . '/css';
        if (is_dir($cssDir)) {
            foreach (glob($cssDir . '/*.css') ?: [] as $cssFile) {
                $cssFiles[] = '/assets/dashboard/css/' . basename($cssFile) . '?v=' . filemtime($cssFile);
            }
        }

        $jsDir = $dashboardDir . '/js';
        if (is_dir($jsDir)) {
            $files = glob($jsDir . '/*.js') ?: [];
            // Sort to ensure vendor files come before main bundle
            usort($files, function ($a, $b) {
                $aMain = strpos(basename($a), 'dashboard.js') !== false;
                $bMain = strpos(basename($b), 'dashboard.js') !== false;
                if ($aMain && !$bMain) return 1;
                if (!$aMain && $bMain) return -1;
                return strcmp($a, $b);
            });
            foreach ($files as $jsFile) {
                $jsFiles[] = '/assets/dashboard/js/' . basename($jsFile) . '?v=' . filemtime($jsFile);
            }
        }

        return [$cssFiles, $jsFiles];
    }

    protected function getNewDashboardInitialState(Request $request, ?string $screenId = null, ?string $path = null): array
    {
        $menuSections = $this->buildMenuSections();
        $screens = $this->buildScreens($menuSections);

        // Update widget component mapping for new dashboard
        $newWidgetComponents = [
            'at-a-glance'  => 'StatCards',
            'quick-draft'  => 'QuickDraft',
            'activity'     => 'ActivityLog',
            'events-news'  => 'EventsNews',
        ];

        $subject = $this->resolveSubject($request);

        $widgets = [];
        foreach ($this->widgets->getWidgets() as $widget) {
            // Widget permission is stored in props['permission'] or via getProps()
            $widgetPermission = $widget->getProps()['permission'] ?? null;
            if ($widgetPermission !== null && $this->access !== null) {
                $result = $this->access->can($subject, $widgetPermission);
                if (!$result['allowed']) {
                    continue;
                }
            }

            $id = $widget->getId();
            $component = $newWidgetComponents[$id] ?? '';

            $grid = match ($widget->getColumn()) {
                1 => 'half',
                2 => 'half',
                default => 'full',
            };

            $widgets[] = [
                'id' => $widget->getId(),
                'title' => $widget->getTitle(),
                'component' => $component,
                'grid' => $grid,
                'priority' => $widget->getPriority(),
                'visible' => $widget->isVisible(),
                'props' => [
                    'content' => $widget->getContent(),
                    'column' => $widget->getColumn(),
                ],
            ];
        }

        $subsystems = $this->buildSubsystemNav();

        $resolvedScreenId = ($screenId !== null && $screenId !== '') ? $screenId : 'overview';
        $title = 'Dashboard';
        foreach ($screens as $s) {
            if (($s['id'] ?? '') === $resolvedScreenId) {
                $title = $s['title'] ?? 'Dashboard';
                break;
            }
        }
        if ($title === 'Dashboard') {
            foreach ($subsystems as $sub) {
                if (($sub['screenId'] ?? $sub['id'] ?? '') === $resolvedScreenId) {
                    $title = $sub['label'] ?? 'Dashboard';
                    break;
                }
            }
        }

        return [
            'user' => [
                'name' => 'Administrator',
                'role' => 'admin',
                'avatar' => null,
            ],
            'screens' => $screens,
            'menuSections' => $menuSections,
            'subsystems' => $subsystems,
            'widgets' => $widgets,
            'menuBundles' => $this->getMenuBundles(),
            'page' => [
                'path' => $path ?? '/dashboard',
                'title' => $title,
                'screenId' => $resolvedScreenId,
            ],
        ];
    }

    protected function resolveSkin(string $path, Request $request): mixed
    {
        // /wp-admin/* routes always use the WordPress SSR skin
        if (str_starts_with($path, '/wp-admin')) {
            if ($this->skins->hasSkin('wordpress-classic')) {
                return $this->skins->getSkin('wordpress-classic');
            }
        }

        // ?skin= query param override
        $querySkin = $request->query('skin');
        if ($querySkin !== null && $this->skins->hasSkin($querySkin)) {
            return $this->skins->getSkin($querySkin);
        }

        return $this->skins->getActiveSkin();
    }

    protected function resolveScreenId(Request $request): string
    {
        $path = $request->path();
        $scriptName = basename($path);

        // Direct ?screen= param override
        $queryScreen = $request->query('screen');
        if ($queryScreen !== null) {
            return $queryScreen;
        }

        // Map WordPress script names to screen IDs
        if (isset(self::WP_SCREEN_MAP[$scriptName])) {
            $mapped = self::WP_SCREEN_MAP[$scriptName];
            if ($mapped !== null) {
                return $mapped;
            }
            // admin.php — get from ?page= param
            return $request->query('page', 'dashboard');
        }

        // /wp-admin/ root → dashboard
        if (in_array($path, ['/wp-admin', '/wp-admin/'], true)) {
            return 'dashboard';
        }

        return 'dashboard';
    }

    protected function resolveSubject(Request $request): string
    {
        if ($this->auth !== null) {
            $actor = $this->auth->getActor();
            if ($actor !== null && method_exists($actor, 'getId')) {
                return (string) $actor->getId();
            }
        }

        $auth = $request->getAttribute('auth.user');
        if (is_array($auth) && isset($auth['id']) && is_string($auth['id'])) {
            return $auth['id'];
        }

        $id = $request->header('X-User-Id');
        if (is_string($id)) {
            return $id;
        }

        return 'anonymous';
    }

    public function adminAjax(Request $request): Response
    {
        $action = $request->query('action', $request->post('action', ''));
        return Response::json([
            'success' => false,
            'data' => [],
            'error' => "WP Ajax action '{$action}' is not implemented in PrestoWorld.",
        ]);
    }

    public function initialState(Request $request): Response
    {
        return Response::json($this->getNewDashboardInitialState($request));
    }

    public function menu(Request $request): Response
    {
        return Response::json([
            'menuSections' => $this->buildMenuSections(),
            'subsystems' => $this->buildSubsystemNav(),
        ]);
    }

    public function dashboardWidgets(Request $request): Response
    {
        return Response::json($this->buildWidgets());
    }

    public function menuTree(): Response
    {
        return Response::json($this->menu->getTreeAsArray());
    }

    public function screenData(Request $request, string $screenId): Response
    {
        foreach ($this->buildScreens($this->buildMenuSections()) as $screen) {
            if (($screen['id'] ?? '') === $screenId) {
                return Response::json(['success' => true, 'data' => $screen]);
            }
        }

        return Response::json(['success' => false, 'error' => "Screen '{$screenId}' not found."], 404);
    }

    /**
     * Get all dashboard screens with component paths for dynamic loading.
     * Includes screens from all registered providers (modules, plugins, themes).
     */
    public function dashboardScreens(Request $request): Response
    {
        $this->dispatchAdminHooks();

        $subject = $this->resolveSubject($request);

        $screens = [];
        foreach ($this->screens->getScreens() as $screen) {
            $permission = $screen->getPermission();
            if ($permission !== null && $this->access !== null) {
                $result = $this->access->can($subject, $permission);
                if (!$result['allowed']) {
                    continue;
                }
            }

            $screenData = $screen->toArray();
            // Same module-asset URL as buildScreens() so the SPA can lazy-load
            // module-owned screens from /api/admin/dashboard/screens too.
            $screenData['componentUrl'] = $this->getModuleComponentUrl($screen->getId());
            $screens[] = $screenData;
        }

        // Also include fallback screens from menu items
        $menuSections = $this->buildMenuSections();
        $seen = [];
        foreach ($menuSections as $section) {
            foreach ($section['items'] ?? [] as $item) {
                $screenId = $item['screenId'] ?? null;
                if ($screenId === null || $screenId === '' || isset($seen[$screenId])) {
                    continue;
                }
                $seen[$screenId] = true;
                $screens[] = [
                    'id' => $screenId,
                    'title' => $item['label'] ?? $screenId,
                    'icon' => $item['icon'] ?? 'Circle',
                    'position' => $item['priority'] ?? count($screens) * 10,
                    'component' => null,
                    'source' => 'core',
                    'settings' => [],
                ];
            }
        }

        return Response::json([
            'success' => true,
            'data' => $screens,
        ]);
    }

    /**
     * Fire WordPress-compatible admin registration actions so plugins, modules
     * and themes can add nav items, screens and dashboard widgets through
     * add_action() before the SPA state is serialized.
     */
    protected function dispatchAdminHooks(): void
    {
        if ($this->adminHooksDispatched) {
            return;
        }

        $this->adminHooksDispatched = true;

        do_action('admin.dashboard.nav', $this->menu);
        do_action('admin.screen.register', $this->screens);
        do_action('admin.dashboard.widgets', $this->widgets);
    }

    /** Build screens list from the screen registry plus registered menu items */
    protected function buildScreens(array $menuSections): array
    {
        $this->dispatchAdminHooks();

        $screens = [];
        foreach ($this->screens->getScreens() as $screen) {
            $screenData = $screen->toArray();
            
            // Add module asset URL for module-owned screens
            $screenData['componentUrl'] = $this->getModuleComponentUrl($screen->getId());
            
            $screens[$screen->getId()] = $screenData;
        }

        // Fall back to menu items for screens not present in the registry
        $seen = [];
        foreach ($menuSections as $section) {
            foreach ($section['items'] ?? [] as $item) {
                $screenId = $item['screenId'] ?? null;
                if ($screenId === null || $screenId === '' || isset($screens[$screenId]) || isset($seen[$screenId])) {
                    continue;
                }
                $seen[$screenId] = true;
                $screens[$screenId] = [
                    'id' => $screenId,
                    'title' => $item['label'] ?? $screenId,
                    'icon' => $item['icon'] ?? 'Circle',
                    'position' => $item['priority'] ?? count($screens) * 10,
                    'component' => null,
                    'componentUrl' => null,
                    'source' => 'core',
                    'settings' => [],
                ];
            }
        }

        return array_values($screens);
    }

    /**
     * Get the module asset URL for a screen component.
     * Maps screen IDs to their module's asset base URL + entry file.
     */
    protected function getModuleComponentUrl(string $screenId): ?string
    {
        foreach ($this->discoverModuleScreens() as $screen => $moduleInfo) {
            if ($screen !== $screenId) {
                continue;
            }

            $baseDir = "/assets/modules/" . $moduleInfo['dir'] . "/";
            $manifestPath = base_path("public" . $baseDir . ".vite/manifest.json");
            if (is_file($manifestPath)) {
                $manifest = json_decode(file_get_contents($manifestPath), true);
                if (is_array($manifest)) {
                    foreach ($manifest as $node) {
                        if (is_array($node) && ($node['isEntry'] ?? false) === true && ($node['file'] ?? '')) {
                            return $baseDir . $node['file'];
                        }
                    }
                }
            }

            return $baseDir . ($moduleInfo['entry'] ?? 'index') . '.js';
        }

        return null;
    }

    protected function discoverModuleScreens(): array
    {
        $screens = [];
        $roots = [
            base_path('modules'),
            base_path('framework/presto'),
        ];

        foreach ($roots as $root) {
            if (!is_dir($root)) {
                continue;
            }

            foreach (new \DirectoryIterator($root) as $entry) {
                if (!$entry->isDir() || $entry->isDot()) {
                    continue;
                }

                $moduleDir = $entry->getPathname();
                $manifestFile = $moduleDir . '/manifest.json';
                if (!is_file($manifestFile)) {
                    continue;
                }

                $manifest = json_decode(file_get_contents($manifestFile), true);
                if (!is_array($manifest)) {
                    continue;
                }

                $name = $manifest['name'] ?? $entry->getBasename();
                $dir = $entry->getBasename();
                $declared = $manifest['screens'] ?? [];

                if (empty($declared)) {
                    // Fallback: map module name kebab-case to its own screen id
                    $declared = [str_replace('_', '-', strtolower($name)) => $manifest['entry'] ?? 'Module'];
                }

                foreach ($declared as $screenId => $entryValue) {
                    $screens[$screenId] = [
                        'dir' => $dir,
                        'entry' => is_string($entryValue) ? $entryValue : ($manifest['entry'] ?? 'Module'),
                    ];
                }
            }
        }

        return $screens;
    }

    protected function getManifestPathForScreen(string $screenId): ?string
    {
        foreach ($this->discoverModuleScreens() as $screen => $moduleInfo) {
            if ($screen === $screenId) {
                return base_path("public/assets/modules/" . $moduleInfo['dir'] . "/.vite/manifest.json");
            }
        }

        return null;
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

    /** Build sidebar sections from the registered menu tree */
    protected function buildMenuSections(): array
    {
        $this->dispatchAdminHooks();

        // Try to merge from shared admin bridge if available
        try {
            if (isset($this->container) && $this->container instanceof Container) {
                $bridge = new SharedAdminBridge($this->container);
                $shared = $bridge->getSharedMenuTree();
                if (is_array($shared) && !empty($shared)) {
                    // Convert shared tree to sections format if needed
                    $sections = [];
                    foreach ($shared as $i => $group) {
                        $children = $group['children'] ?? [];
                        if (empty($children)) {
                            continue;
                        }
                        $sections[] = [
                            'id' => $group['id'] ?? 'section-' . $i,
                            'title' => $group['label'] ?? $group['title'] ?? '',
                            'priority' => $group['priority'] ?? 10,
                            'groups' => [[
                                'id' => $group['id'] ?? 'group-' . $i,
                                'label' => $group['label'] ?? $group['title'] ?? '',
                                'items' => array_map(fn(array $child) => [
                                    'id' => $child['id'] ?? $child['screenId'] ?? '',
                                    'screenId' => $child['screenId'] ?? $child['id'] ?? '',
                                    'label' => $child['label'] ?? $child['title'] ?? '',
                                    'icon' => $child['icon'] ?? 'Circle',
                                    'url' => $child['url'] ?? '',
                                    'href' => $child['url'] ?? '',
                                    'priority' => $child['priority'] ?? 10,
                                ], $children),
                            ]],
                        ];
                    }
                    if (!empty($sections)) {
                        return $sections;
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        $sections = [];
        
        // Get sections from the new menu structure (sections with groups)
        $menuSections = $this->menu->getSections();
        
        foreach ($menuSections as $section) {
            // Skip the subsystem section - it's serialized separately via buildSubsystemNav()
            if (($section['id'] ?? '') === 'modules') {
                // Include modules section but filter out subsystem items
                $filteredGroups = array_filter($section['groups'] ?? [], function($group) {
                    return !isset($group['attributes']['subLabel']);
                });
                if (empty($filteredGroups)) {
                    continue;
                }
                $section['groups'] = array_values($filteredGroups);
            }
            
            if (empty($section['groups'] ?? [])) {
                continue;
            }
            
            $groups = array_values($section['groups']);
            // Ensure overview section only contains dashboard group
            if ((($section['id'] ?? '') === 'overview')) {
                $groups = array_filter($groups, function($group) {
                    return ((($group['id'] ?? '') === 'dashboard-group')) || ((($group['screenId'] ?? '') === 'dashboard'));
                });
                $groups = array_values($groups);
            }
            
            // Use the first group as the primary screenId/icon for the section
            $firstGroup = $groups[0] ?? [];
            $screenId = $firstGroup['screenId'] ?? $firstGroup['id'] ?? '';
            $icon = $firstGroup['icon'] ?? $section['icon'] ?? 'Circle';
            
            // Build items from groups — children of a group (registered via
            // registerItem) are serialized as `items` for the nested flyout.
            $items = array_map(function(array $group) use ($icon) {
                $groupScreenId = $group['screenId'] ?? $group['id'] ?? '';
                $item = [
                    'id' => $group['id'] ?? $group['screenId'] ?? '',
                    'screenId' => $groupScreenId,
                    'label' => $group['label'] ?? '',
                    'icon' => $group['icon'] ?? $icon,
                    'url' => $group['url'] ?? '',
                    'priority' => $group['priority'] ?? 10,
                ];

                $children = array_values($group['items'] ?? []);
                if ($children !== []) {
                    usort($children, fn(array $a, array $b) => ($a['priority'] ?? 10) <=> ($b['priority'] ?? 10));
                    $item['items'] = $children;
                }

                return $item;
            }, $groups);
            
            $sections[] = [
                'id' => $section['id'] ?? '',
                'title' => $section['label'] ?? '',
                'priority' => $section['priority'] ?? 10,
                'icon' => $section['icon'] ?? 'Circle',
                'screenId' => $screenId,
                'items' => $items,
            ];
        }

        // Sort sections by priority
        usort($sections, fn($a, $b) => ($a['priority'] ?? 10) <=> ($b['priority'] ?? 10));

        return $sections;
    }

    /**
     * Serialize the Seller Center subsystem catalog ("Danh Mục Phân Hệ")
     * registered by modules through the dashboard menu context.
     * Subsystems are now distributed across sections, identified by having a 'subLabel' attribute.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function buildSubsystemNav(): array
    {
        $this->dispatchAdminHooks();

        $subsystems = [];
        
        foreach ($this->menu->getSections() as $section) {
            // Skip modules section - it's handled separately in sidebar
            if (($section['id'] ?? '') === 'modules') {
                continue;
            }
            
            foreach ($section['groups'] ?? [] as $group) {
                $attributes = $group['attributes'] ?? [];
                
                // Only include groups that have a subLabel (marks them as subsystem items)
                if (!isset($attributes['subLabel']) || $attributes['subLabel'] === '') {
                    continue;
                }

                $screenId = $group['screenId'] ?? $group['id'] ?? '';
                $items = [];
                $seenChildIds = [];
                foreach ($group['items'] ?? [] as $child) {
                    $childScreenId = $child['screenId'] ?? $child['id'] ?? '';
                    $key = $childScreenId !== '' ? $childScreenId : ($child['label'] ?? '');
                    if ($key !== '' && isset($seenChildIds[$key])) {
                        continue;
                    }
                    if ($key !== '') {
                        $seenChildIds[$key] = true;
                    }
                    $items[] = [
                        'id' => $child['id'] ?? $childScreenId,
                        'label' => $child['label'] ?? '',
                        'icon' => $child['icon'] ?? null,
                        'url' => $child['url'] ?? '',
                        'screenId' => $childScreenId,
                        'priority' => $child['priority'] ?? 10,
                    ];
                }
                if ($items !== []) {
                    usort($items, fn(array $a, array $b) => ($a['priority'] ?? 10) <=> ($b['priority'] ?? 10));
                }

                $entry = [
                    'id' => $screenId,
                    'label' => $group['label'] ?? '',
                    'subLabel' => $attributes['subLabel'] ?? '',
                    'icon' => $group['icon'] ?? 'Circle',
                    'screenId' => $screenId,
                    'priority' => $group['priority'] ?? 10,
                    'section' => $section['id'] ?? '',
                ];
                if ($items !== []) {
                    $entry['items'] = $items;
                }
                $subsystems[] = $entry;
            }
        }

        // Sort by priority
        usort($subsystems, fn($a, $b) => ($a['priority'] ?? 10) <=> ($b['priority'] ?? 10));

        return $subsystems;
    }

    /** Build widget definitions with SPA component mapping */
    protected function buildWidgets(): array
    {
        $definitions = [];

        foreach ($this->widgets->getWidgets() as $widget) {
            $id = $widget->getId();
            $component = self::WIDGET_COMPONENTS[$id] ?? '';

            $grid = match ($widget->getColumn()) {
                1 => 'half',
                2 => 'half',
                default => 'full',
            };

            $definitions[] = [
                'id' => $widget->getId(),
                'title' => $widget->getTitle(),
                'component' => $component,
                'grid' => $grid,
                'priority' => $widget->getPriority(),
                'visible' => $widget->isVisible(),
                'props' => [
                    'content' => $widget->getContent(),
                    'column' => $widget->getColumn(),
                ],
            ];
        }

        return $definitions;
    }

    protected function buildScreenOptions(): array
    {
        $postsOptions = new ScreenOptionsContext('posts', 'Posts Settings');
        $postsOptions->addOption(new ScreenOption(
            id: 'posts_per_page',
            label: 'Posts per page',
            type: 'number',
            default: 20,
        ));
        $postsOptions->addOption(new ScreenOption(
            id: 'show_comments',
            label: 'Show comment count',
            type: 'checkbox',
            default: true,
        ));

        $pluginsOptions = new ScreenOptionsContext('plugins', 'Plugins Settings');
        $pluginsOptions->addOption(new ScreenOption(
            id: 'show_deprecated',
            label: 'Show deprecated plugins',
            type: 'checkbox',
            default: false,
        ));

        return [
            $postsOptions->toArray(),
            $pluginsOptions->toArray(),
        ];
    }

    protected function buildAdminBar(): AdminBarContext
    {
        $bar = new AdminBarContext();

        $bar->addItem(new AdminBarItem(
            id: 'visit-site',
            label: 'Visit Site',
            icon: 'Globe',
            href: '/',
            type: 'link',
        ));

        $notification = new AdminBarItem(
            id: 'notifications',
            label: 'Notifications',
            icon: 'Bell',
            type: 'notification',
            badge: 3,
        );

        $bar->addItem(new AdminBarItem(
            id: 'new-post',
            label: 'New Post',
            icon: 'Plus',
            type: 'button',
        ));

        $bar->addItem($notification);

        return $bar;
    }

    protected function getUserState(): array
    {
        return [
            'name' => 'Administrator',
            'role' => 'admin',
            'avatar' => null,
        ];
    }
}