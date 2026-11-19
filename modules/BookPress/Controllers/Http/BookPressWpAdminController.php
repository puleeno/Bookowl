<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use PrestoWorld\Bridge\WordPress\Admin\Controllers\WpAdminController;
use PrestoWorld\Contracts\Admin\Dashboard\DashboardWidgetRepository;
use PrestoWorld\Contracts\Admin\Menu\MenuContextRepository;
use PrestoWorld\Core\Admin\Contracts\CurrentScreenInterface;
use PrestoWorld\Modules\BookPress\Contracts\ContextRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\SubsiteRepositoryInterface;
use PrestoWorld\Modules\BookPress\Contracts\ThemeRepositoryInterface;
use PrestoWorld\Modules\BookPress\Service\SiteContextResolver;
use PrestoWorld\Modules\BookPress\Support\BookPressAccess;
use Witals\Framework\Contracts\Auth\AuthContextInterface;
use Witals\Framework\Contracts\Container;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * WordPress-style admin controller scoped to a BookPress sub-site.
 *
 * Provides /bookpress/{siteId}/wp-admin/* routes that render the classic
 * WordPress admin UI, but only show menus/screens relevant to the
 * BookPress sub-site context (e.g. storefront editor, catalog, layout).
 *
 * Authorization: the requester must be the sub-site owner or a root user,
 * otherwise returns 403 (same policy as SiteDashboardController).
 */
class BookPressWpAdminController extends WpAdminController
{
    public function __construct(
        Container $container,
        MenuContextRepository $menu,
        DashboardWidgetRepository $widgets,
        private SiteContextResolver $sites,
        private ?AuthContextInterface $auth = null,
        private ?ContextRepositoryInterface $contextRepo = null,
        private ?ThemeRepositoryInterface $themeRepo = null,
        private ?SubsiteRepositoryInterface $subsiteRepo = null,
        private ?CurrentScreenInterface $currentScreen = null,
    ) {
        parent::__construct($container, $menu, $widgets);
    }

    /**
     * Serve the BookPress wp-admin dashboard for a specific sub-site.
     * URL pattern: /bookpress/{siteId}/wp-admin[/index.php|edit.php|...]
     */
    public function __invoke(Request $request, ?string $siteId = null): Response
    {
        // If no siteId provided, fall back to parent behavior
        if ($siteId === null) {
            return parent::__invoke($request);
        }
        // 1. Auth check (same as SiteDashboardController)
        $payload = $this->auth?->getToken()?->getPayload();
        $payload = is_array($payload) ? $payload : [];
        $userId = trim((string) ($payload['user_id'] ?? ''));
        if ($userId === '') {
            $returnTo = $request->uri() ?: ('/bookpress/' . $siteId . '/wp-admin');
            $host = (string) ($request->header('Host') ?? $request->server('HTTP_HOST') ?? '');
            if (str_contains($host, ':')) {
                $host = explode(':', $host)[0];
            }
            $main = $this->mainDomain();
            if ($host !== '' && $host !== $main && $host !== 'localhost') {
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
                return $this->ssoRedirect($request, $fullReturn);
            }
            $redirect = urlencode($returnTo);
            return Response::html('', 302, ['Location' => '/login?redirect=' . $redirect]);
        }

        // 2. Resolve sub-site context
        $context = $this->sites->resolve($siteId);
        if ($context === null) {
            return Response::json(['error' => 'Subsite not found'], 404);
        }

        if ($context['owner_id'] !== $userId && !BookPressAccess::isRootUser($payload)) {
            return Response::html('<!DOCTYPE html><html><body><h1>403 — Forbidden</h1><p>Bạn không có quyền truy cập wp-admin của sub-site này.</p></body></html>', 403);
        }

        // Set WordPress-compatible current screen so get_current_screen() shim
        // works for plugins (Yoast SEO, etc.) rendering in wp-admin context.
        if ($this->currentScreen !== null) {
            $screenId = $this->resolveWpScreenId($request);
            $this->currentScreen->setScreen($screenId, [
                'base' => $this->resolveWpScreenBase($request),
                'action' => $request->query('action', null),
                'post_type' => $request->query('post_type', null),
            ]);
        }

        // 2.5. Fire WordPress admin_menu hook(s) so plugins (Yoast SEO, etc.)
        // can register admin pages via add_menu_page()/add_submenu_page()
        // shims. Plugins may use add_action() or add_filter() on 'admin_menu'.
        //
        // NOTE: Không dùng static cache — với Roadrunner worker process sống
        // dài qua nhiều request, static biến sẽ bị ghi đè và admin_menu chỉ
        // fire một lần per process lifetime. Fire mỗi request là đúng.
        if (function_exists('do_action')) {
            do_action('admin_menu');
        }
        if (function_exists('apply_filters')) {
            apply_filters('admin_menu', []);
        }

        // 3. Build BookPress-specific menu + screens, then render via WordPress skin
        return Response::html($this->renderBookPressAdmin($request, $context, $payload), 200, ['Cache-Control' => 'no-cache']);
    }

    /**
     * Render the WordPress-classic admin layout with BookPress-scoped data.
     *
     * @param array<string, mixed> $context
     * @param array<string, mixed> $payload
     */
    protected function renderBookPressAdmin(Request $request, array $context, array $payload = []): string
    {
        $path = $request->path();
        $skin = $this->resolveSkin($path, $request);
        $screenId = $this->resolveScreenId($request);

        // Use the shared menu stack (same as /dashboard and global /wp-admin).
        // BookPress pages are registered into this stack via SharedAdminBridge
        // in Module::registerSharedAdminBridge().
        $menuSections = parent::buildMenuSections();
        $screens = $this->buildScreens($menuSections);

        $screenTitle = 'BookPress Dashboard';
        foreach ($screens as $s) {
            if (($s['id'] ?? '') === $screenId) {
                $screenTitle = $s['title'] ?? 'BookPress Dashboard';
                break;
            }
        }

        $initialState = [
            'user' => $this->getUserState($payload),
            'screens' => $screens,
            'menuSections' => $menuSections,
            'widgets' => $this->buildWidgets(),
            'screenOptions' => $this->buildScreenOptions(),
            'adminBar' => $this->buildAdminBar()->toArray(),
            'page' => [
                'path' => $request->path(),
                'title' => $screenTitle,
                'screenId' => $screenId,
            ],
            'bookpress' => [
                'siteId' => $context['subsite']['subsite_id'] ?? '',
                'storeName' => $context['store']['store_name'] ?? '',
                'storefrontUrl' => '/bookpress/' . rawurlencode((string) ($context['subsite']['subsite_id'] ?? '')),
            ],
        ];

        $html = $skin->renderLayout('', [
            'title' => $screenTitle,
            'initialState' => $initialState,
        ]);

        return $html;
    }

    /**
     * Override resolveScreenId to handle BookPress sub-site context.
     */
    protected function resolveScreenId(Request $request): string
    {
        $path = $request->path();

        // Check for ?screen= query param (our custom routing)
        $queryScreen = $request->query('screen');
        if ($queryScreen !== null) {
            return $queryScreen;
        }

        $scriptName = basename($path);
        if (isset(self::WP_SCREEN_MAP[$scriptName])) {
            $mapped = self::WP_SCREEN_MAP[$scriptName];
            if ($mapped !== null) {
                return $mapped;
            }
            return $request->query('page', 'dashboard');
        }

        // Default to dashboard for the wp-admin root
        if (in_array($path, ['/wp-admin', '/wp-admin/'], true)) {
            return 'dashboard';
        }

        // For paths like /bookpress/{siteId}/wp-admin/edit.php
        if (str_ends_with($path, '/wp-admin') || str_ends_with($path, '/wp-admin/')) {
            return 'dashboard';
        }

        return 'dashboard';
    }

    /**
     * Override resolveSkin to use WordPress classic skin for BookPress wp-admin.
     */
    protected function resolveSkin(string $path, Request $request): mixed
    {
        $skins = $this->container->make(\PrestoWorld\Admin\SkinManager::class);

        if ($skins->hasSkin('wordpress-classic')) {
            return $skins->getSkin('wordpress-classic');
        }

        $querySkin = $request->query('skin');
        if ($querySkin !== null && $skins->hasSkin($querySkin)) {
            return $skins->getSkin($querySkin);
        }

        return $skins->getActiveSkin();
    }

    /**
     * Override getUserState to reflect the BookPress sub-site owner.
     *
     * @param array<string, mixed> $payload
     */
    protected function getUserState(array $payload = []): array
    {
        return [
            'name' => (string) ($payload['name'] ?? $payload['email'] ?? 'Cửa hàng'),
            'role' => 'seller',
            'avatar' => null,
        ];
    }

    /**
     * Resolve WordPress screen id from request path.
     * e.g. /wp-admin/edit.php → edit, /wp-admin/users.php → users,
     *      /wp-admin/edit.php?post_type=page → page, /wp-admin/ → dashboard.
     */
    protected function resolveWpScreenId(Request $request): ?string
    {
        $path = $request->path();
        $script = basename($path);

        $map = [
            'index.php' => 'dashboard',
            'admin.php' => 'dashboard',
            'edit.php' => null, // resolved by post_type query
            'post.php' => 'post',
            'post-new.php' => 'post-new',
            'upload.php' => 'media',
            'media-new.php' => 'media-new',
            'themes.php' => 'themes',
            'plugins.php' => 'plugins',
            'users.php' => 'users',
            'tools.php' => 'tools',
            'options-general.php' => 'settings',
        ];

        if (isset($map[$script])) {
            return $map[$script];
        }

        if ($script === 'edit.php') {
            $postType = $request->query('post_type', null);
            if ($postType !== null && $postType !== '') {
                return $postType;
            }
            return 'posts';
        }

        if (in_array($path, ['/wp-admin', '/wp-admin/'], true)) {
            return 'dashboard';
        }

        // Strip .php and use as screen id as fallback.
        if (str_ends_with($script, '.php')) {
            return substr($script, 0, -4);
        }

        return $script;
    }

    protected function resolveWpScreenBase(Request $request): ?string
    {
        $script = basename($request->path());
        return str_ends_with($script, '.php') ? $script : null;
    }

    private function mainDomain(): string
    {
        $url = getenv('APP_URL') ?: getenv('BOOKOWL_MAIN_DOMAIN') ?: 'https://bookowl.org';
        $host = parse_url($url, PHP_URL_HOST);
        if (is_string($host) && $host !== '') {
            return $host;
        }
        if (is_string($url) && $url !== '') {
            $clean = preg_replace('#^https?://#i', '', $url);
            if (is_string($clean) && str_contains($clean, ':')) {
                $clean = explode(':', $clean)[0];
            }
            return $clean ?: 'bookowl.org';
        }
        return 'bookowl.org';
    }

    private function ssoRedirect(Request $request, string $returnTo): Response
    {
        $main = $this->mainDomain();
        $scheme = 'https';
        $init = $scheme . '://' . $main . '/sso/init?return_to=' . urlencode($returnTo);
        return Response::html('', 302, ['Location' => $init]);
    }
}