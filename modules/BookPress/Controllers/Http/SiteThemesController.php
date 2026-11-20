<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use PrestoWorld\Modules\BookPress\Contracts\ThemeRepositoryInterface;
use PrestoWorld\Modules\BookPress\Service\SiteContextResolver;
use PrestoWorld\Theme\ThemeRepository as WpThemeRepository;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * BookPress sub-site theme installation and management API.
 *
 *   GET  /bookpress/api/{siteId}/themes           — list available themes
 *   GET  /bookpress/api/{siteId}/themes/installed — list installed themes
 *   POST /bookpress/api/{siteId}/themes/activate  — activate a theme for this store
 *   POST /bookpress/api/{siteId}/themes/install   — install a theme (placeholder)
 *
 * The "installed" view merges:
 *   - the on-disk themes (parsed from style.css via WpThemeRepository), and
 *   - the per-store theme overrides stored in bookpress_themes.
 *
 * Performance: one filesystem scandir + one DB query. Cached in memory for
 * the duration of the request.
 */
final class SiteThemesController extends AbstractSiteController
{
    private ?WpThemeRepository $wpThemes = null;

    public function __construct(
        SiteContextResolver $sites,
        private readonly ThemeRepositoryInterface $themes,
    ) {
        parent::__construct($sites);
    }

    public function handle(Request $request, string $siteId): Response
    {
        if (($denied = $this->authorize($request, $siteId)) !== null) {
            return $denied;
        }

        try {
            $method = strtoupper($request->method());
            $path = rtrim($request->path(), '/');
            $base = $this->base($siteId);
            $tail = substr($path, strlen($base));
            $tail = $tail === false ? '' : trim($tail, '/');

            if ($tail === 'themes' && $method === 'GET') {
                return $this->listThemes();
            }

            if ($tail === 'themes/installed' && $method === 'GET') {
                return $this->listInstalled();
            }

            if ($tail === 'themes/activate' && $method === 'POST') {
                return $this->activate($request);
            }

            if ($tail === 'themes/install' && $method === 'POST') {
                return $this->install($request);
            }

            return $this->error('Not found', 404);
        } catch (\Throwable $e) {
            return $this->error('Internal error: ' . $e->getMessage(), 500);
        }
    }

    /**
     * List all available themes (on-disk).
     */
    private function listThemes(): Response
    {
        $repo = $this->wpThemeRepo();
        $themes = $repo->getAll();
        $active = $repo->getActive();

        $out = [];
        foreach ($themes as $theme) {
            $dir = $theme['directory'] ?? '';
            $out[] = [
                'slug' => $dir,
                'name' => $theme['name'] ?? $dir,
                'uri' => $theme['uri'] ?? '',
                'author' => $theme['author'] ?? '',
                'description' => $theme['description'] ?? '',
                'version' => $theme['version'] ?? '0.0.0',
                'tags' => $theme['tags'] ?? '',
                'screenshot' => $repo->getScreenshotUrl($dir),
                'is_active' => $active === $dir,
            ];
        }

        return $this->ok(['themes' => $out, 'active' => $active]);
    }

    /**
     * List installed themes for this sub-site — merges the on-disk list with
     * per-store theme overrides from bookpress_themes.
     */
    private function listInstalled(): Response
    {
        $diskThemes = $this->wpThemeRepo()->getAll();
        $businessId = $this->businessId();

        // Pre-index the on-disk themes by slug for O(1) merge.
        $diskBySlug = [];
        foreach ($diskThemes as $theme) {
            $slug = $theme['directory'] ?? '';
            if ($slug !== '') {
                $diskBySlug[$slug] = $theme;
            }
        }

        // Per-store installed themes from the database.
        $installedRows = $this->themes->listAvailable();
        $out = [];

        foreach ($installedRows as $row) {
            $slug = (string) ($row['slug'] ?? '');
            if ($slug === '') {
                continue;
            }

            $disk = $diskBySlug[$slug] ?? [];

            $out[] = [
                'slug' => $slug,
                'name' => (string) ($row['label'] ?? $disk['name'] ?? $slug),
                'type' => (string) ($row['type'] ?? 'storefront'),
                'preview' => $row['preview'] ?? null,
                'screenshot' => $disk['screenshot'] ?? null,
                'is_active' => (bool) ($row['is_active'] ?? false),
                'installed' => true,
                'source' => 'database',
                'description' => (string) ($disk['description'] ?? ''),
                'author' => (string) ($disk['author'] ?? ''),
                'version' => (string) ($disk['version'] ?? '0.0.0'),
            ];
        }

        // Also surface on-disk themes that have no DB row yet.
        foreach ($diskThemes as $slug => $theme) {
            if (isset($diskBySlug[$slug]) && $this->hasInstalledRow($installedRows, $slug)) {
                continue;
            }

            $out[] = [
                'slug' => $slug,
                'name' => (string) ($theme['name'] ?? $slug),
                'type' => 'storefront',
                'preview' => null,
                'screenshot' => $theme['screenshot'] ?? null,
                'is_active' => false,
                'installed' => false,
                'source' => 'filesystem',
                'description' => (string) ($theme['description'] ?? ''),
                'author' => (string) ($theme['author'] ?? ''),
                'version' => (string) ($theme['version'] ?? '0.0.0'),
            ];
        }

        return $this->ok(['themes' => $out]);
    }

    /**
     * Activate a theme for this sub-site.
     *
     * Stores the choice in two places:
     *   - bookpress_themes (per-store override, is_active = true)
     *   - store.theme (denormalized on the store row)
     */
    private function activate(Request $request): Response
    {
        $body = $this->body($request);
        $slug = trim((string) ($body['theme'] ?? $body['slug'] ?? ''));

        if ($slug === '') {
            return $this->error('Theme slug is required', 400);
        }

        $businessId = $this->businessId();
        $storeId = $this->storeId();

        $saved = $this->themes->save($businessId, [
            'store_id' => $storeId,
            'slug' => $slug,
            'label' => $slug,
            'type' => (string) ($body['type'] ?? 'storefront'),
            'is_active' => true,
            'set_as_default_at' => time(),
        ]);

        $this->themes->setDefault($businessId, $storeId, (string) ($saved['external_id'] ?? ''));

        return $this->ok([
            'theme' => $slug,
            'external_id' => $saved['external_id'] ?? null,
            'message' => "Đã kích hoạt theme '{$slug}' cho cửa hàng.",
        ]);
    }

    /**
     * Install a theme (placeholder — in production this would download and
     * extract a ZIP from the marketplace).
     */
    private function install(Request $request): Response
    {
        $body = $this->body($request);
        $slug = trim((string) ($body['slug'] ?? ''));

        if ($slug === '') {
            return $this->error('Slug is required', 400);
        }

        return $this->ok([
            'slug' => $slug,
            'message' => "Theme '{$slug}' — installation endpoint ready. Connect a marketplace to enable downloads.",
        ]);
    }

    private function wpThemeRepo(): WpThemeRepository
    {
        if ($this->wpThemes === null) {
            $themesDir = getenv('PW_CONTENT_DIR')
                ? getenv('PW_CONTENT_DIR') . '/themes'
                : dirname(__DIR__, 4) . '/content/themes';
            $this->wpThemes = new WpThemeRepository($themesDir);
        }

        return $this->wpThemes;
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    private function hasInstalledRow(array $rows, string $slug): bool
    {
        foreach ($rows as $row) {
            if ((string) ($row['slug'] ?? '') === $slug) {
                return true;
            }
        }

        return false;
    }

    private function base(string $siteId): string
    {
        $prefix = rtrim((string) config('bookpress.route_prefix', '/bookpress'), '/');

        return $prefix . '/api/' . rawurlencode($siteId);
    }
}