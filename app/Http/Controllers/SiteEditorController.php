<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Foundation\Application;
use App\Http\Rest\WpNonce;
use PrestoWorld\Gutenberg\WpTemplateHierarchy;
use PrestoWorld\WpRest\ThemeRepository;
use Witals\Framework\Contracts\Auth\AuthContextInterface;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Site Editor — mount WordPress Site Editor thật (`wp.presto.mountSiteEditor`)
 * từ bundle webpack (public/assets/gutenberg), gọi initializeEditor(id, settings).
 *
 * REST đi qua /wp-json/ + X-WP-Nonce (WpNonce). Layout data của Context Builder
 * vẫn load qua /api/admin/context/* và được inject qua settings.presto.
 */
class SiteEditorController
{
    public function __construct(
        protected Application $app,
        protected ?AuthContextInterface $auth = null,
    ) {
    }

    public function show(Request $request, ?string $siteId = null, ?string $contextType = null): Response
    {
        // Safety net: middleware cũng đã chặn, nhưng không tin admin SPA.
        if ($this->auth?->getToken() === null) {
            $redirect = urlencode($request->uri());
            return Response::html('', 302, ['Location' => '/login?redirect=' . $redirect]);
        }

        $contextTypes = $this->resolveContextTypes();

        // BookPress subsite editor: the URL is
        // /bookpress/<siteId>/site-editor/<pageType> and <pageType> is the
        // raw page type (home/catalog/about/...), not a ContextBuilder
        // context name. The BookPressContextLoader namespaces context types
        // per subsite (bookpress_<siteId>_<pageType>), so the editor must
        // resolve the subsite-scoped context type instead of the global one —
        // otherwise editing writes to the global context and the subsite page
        // keeps reading the (shared) global layout.
        $templateSlug = $contextType !== null && $contextType !== '' ? $contextType : 'home';

        $bookPressContext = $this->resolveBookPressContextType($siteId, $contextType);
        if ($bookPressContext !== null) {
            // Force the subsite-scoped context type. The ContextBuilder
            // resolves it dynamically (base type + subsite storage path).
            $contextType = $bookPressContext;
            if (!isset($contextTypes[$contextType])) {
                $contextTypes[$contextType] = [
                    'name' => $contextType,
                    'label' => 'BookPress ' . ucfirst($templateSlug),
                    'regions' => ['header', 'content', 'sidebar', 'footer'],
                ];
            }
        } elseif ($contextType !== null && !isset($contextTypes[$contextType])) {
            $mapped = $this->mapBookPressPageType($contextType);
            if ($mapped !== null && isset($contextTypes[$mapped])) {
                $contextType = $mapped;
            }
        }

        if ($contextType === null || !isset($contextTypes[$contextType])) {
            $contextType = array_key_first($contextTypes) ?: 'post';
        }

        $isBookPress = $siteId !== null && $siteId !== '';
        $subsite = null;
        $host = \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::hostFromHeaders(
            $request->header('Host') ?? $request->server('HTTP_HOST'),
            $request->header('X-Forwarded-Host'),
        );
        $domainMap = \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::domainMapFromFile();
        if ($isBookPress && $this->app->has(\PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface::class)) {
            $subsite = $this->app->make(\PrestoWorld\Modules\BookPress\Contracts\RouteResolverInterface::class)
                ->resolveBySiteId((string) $siteId);
        }
        $publicUrl = static fn (string $path): string => is_array($subsite)
            ? \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::publicUrl($path, $subsite, $host, $domainMap)
            : $path;

        // REST calls from the editor must stay on the current origin so the
        // auth cookie + nonce are sent (an absolute tenant URL breaks local
        // dev and triggers CORS on save).
        if ($isBookPress && is_array($subsite)) {
            $isCleanHost = \PrestoWorld\Modules\BookPress\Service\StorefrontUrl::isCleanHost(
                $subsite,
                $host,
                $domainMap,
            );
            $restRoot = $isCleanHost
                ? '/wp-json/'
                : '/bookpress/' . rawurlencode((string) $siteId) . '/wp-json/';
        } else {
            $restRoot = rtrim($publicUrl('/wp-json'), '/') . '/';
        }

        $resolvedTarget = $this->resolveEditorTarget(
            $request,
            $isBookPress ? $siteId : null,
            $templateSlug,
        );

        // Template content edited by the responsive Site Editor.
        $templateContent = '';
        try {
            $targetRepo = $this->resolveThemeRepositoryForEditor($isBookPress ? $siteId : null);
            $templateContent = (string) ($targetRepo->templateContent($resolvedTarget['slug']) ?? '');
        } catch (\Throwable) {
            $templateContent = '';
        }

        $state = [
            'templateContent' => $templateContent,
            'siteId' => $isBookPress ? (string) $siteId : null,
            'restRoot' => $restRoot,
            'restNonce' => WpNonce::create($this->app),
            'siteUrl' => $this->siteUrl(),
            'dashboardUrl' => $isBookPress ? $publicUrl('/dashboard') : '/dashboard',
            'isBlockTheme' => true,
            'user' => $this->currentUser(),
            'contextType' => $contextType,
            'contextTypes' => $contextTypes,
            'previewUrl' => $isBookPress ? $publicUrl('/') : '/',
            'templateSlug' => $resolvedTarget['slug'],
            'stylesheet' => $resolvedTarget['stylesheet'],
            'themeDir' => $resolvedTarget['themeDir'] ?? null,
            'templateId' => $resolvedTarget['templateId'],
            'canonicalPostType' => $resolvedTarget['postType'],
            'canonicalPostId' => $resolvedTarget['postId'],
        ];

        return Response::html($this->renderPage($state), 200, [
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    /**
     * Resolve the active theme stylesheet and the exact rendered template entity id
     * (`{stylesheet}//{slug}`) so the Site Editor loads the template currently
     * being rendered — matching WordPress behavior.
     *
     * @return array{stylesheet: string, themeDir: string, slug: string, templateId: string, postType: string, postId: string}
     */
    protected function resolveEditorTarget(Request $request, ?string $siteId, string $pageType): array
    {
        $repo = $this->resolveThemeRepositoryForEditor($siteId);
        $stylesheet = $repo->stylesheet();

        if ($siteId !== null && $siteId !== '') {
            $loaderClass = \PrestoWorld\Modules\BookPress\ContextLoader\BookPressContextLoader::class;
            if ($this->app->has($loaderClass)) {
                $loader = $this->app->make($loaderClass);
                $renderedSlug = $loader->resolveRenderedTemplateSlug($siteId, $pageType);
            } else {
                $renderedSlug = $this->resolveTemplateSlugFromRepo($repo, $pageType);
            }
        } else {
            $renderedSlug = $this->resolveTemplateSlugFromRepo($repo, $pageType);
        }

        $defaultTemplateId = $stylesheet . '//' . $renderedSlug;

        $queryPostType = (string) $request->query('postType', '');
        $queryPostId = (string) $request->query('postId', '');

        if ($queryPostId === '') {
            return [
                'stylesheet' => $stylesheet,
                'themeDir' => $repo->themeDir(),
                'slug' => $renderedSlug,
                'templateId' => $defaultTemplateId,
                'postType' => 'wp_template',
                'postId' => $defaultTemplateId,
            ];
        }

        if ($queryPostType === '' || $queryPostType === 'wp_template') {
            $candidateSlug = $this->extractSlugFromEntityId($queryPostId);
            if ($repo->templateContent($candidateSlug) !== null) {
                $resolvedId = $stylesheet . '//' . $candidateSlug;
                return [
                    'stylesheet' => $stylesheet,
                    'themeDir' => $repo->themeDir(),
                    'slug' => $candidateSlug,
                    'templateId' => $resolvedId,
                    'postType' => 'wp_template',
                    'postId' => $resolvedId,
                ];
            }

            // Requested slug does not exist as a standalone template (e.g. ?postId=about)
            // — open the template that actually renders for this page instead of 404.
            return [
                'stylesheet' => $stylesheet,
                'themeDir' => $repo->themeDir(),
                'slug' => $renderedSlug,
                'templateId' => $defaultTemplateId,
                'postType' => 'wp_template',
                'postId' => $defaultTemplateId,
            ];
        }

        if ($queryPostType === 'wp_template_part') {
            $partSlug = $this->extractSlugFromEntityId($queryPostId);
            $partId = $repo->partContent($partSlug) !== null ? $stylesheet . '//' . $partSlug : $queryPostId;

            return [
                'stylesheet' => $stylesheet,
                'themeDir' => $repo->themeDir(),
                'slug' => $partSlug,
                'templateId' => $defaultTemplateId,
                'postType' => 'wp_template_part',
                'postId' => $partId,
            ];
        }

        return [
            'stylesheet' => $stylesheet,
            'themeDir' => $repo->themeDir(),
            'slug' => $renderedSlug,
            'templateId' => $defaultTemplateId,
            'postType' => $queryPostType,
            'postId' => $queryPostId,
        ];
    }

    protected function resolveThemeRepositoryForEditor(?string $siteId): ThemeRepository
    {
        if ($siteId !== null && $siteId !== '') {
            $loaderClass = \PrestoWorld\Modules\BookPress\ContextLoader\BookPressContextLoader::class;
            $dbClass = \PrestoWorld\Modules\BookPress\Contracts\BookPressTemplateRepositoryInterface::class;
            if ($this->app->has($loaderClass) && $this->app->has($dbClass)) {
                $loader = $this->app->make($loaderClass);
                $dbTemplates = $this->app->make($dbClass);
                $themeDir = $loader->resolveThemeDirForSubsite($siteId);
                $stylesheet = basename($themeDir);
                $businessId = (string) $this->app->config('bookpress.headless.business_id', '');
                $storeId = '0';
                $resolverClass = \PrestoWorld\Modules\BookPress\Service\SiteContextResolver::class;
                if ($this->app->has($resolverClass)) {
                    $ctx = $this->app->make($resolverClass)->resolve($siteId);
                    if (is_array($ctx)) {
                        $businessId = (string) ($ctx['business_id'] ?? $businessId);
                        $storeId = (string) ($ctx['store_id'] ?? $storeId);
                    }
                }

                return new \PrestoWorld\Modules\BookPress\ContextLoader\BookPressThemeRepository(
                    $themeDir,
                    $stylesheet,
                    $this->app->basePath('storage/contexts'),
                    $siteId,
                    $businessId,
                    $storeId,
                    $dbTemplates,
                );
            }
        }

        $stylesheet = (string) $this->app->config('theme.active', 'timeless');
        $dir = $this->app->config('theme.path', null);
        if (!is_string($dir) || $dir === '') {
            $dir = $this->app->basePath('content/themes/' . $stylesheet);
        }
        if (!is_dir($dir)) {
            $fallback = $this->app->basePath('content/themes/timeless');
            if (is_dir($fallback)) {
                $stylesheet = 'timeless';
                $dir = $fallback;
            }
        }

        return new ThemeRepository($dir, $stylesheet, $this->app->basePath('storage/contexts'));
    }

    protected function resolveTemplateSlugFromRepo(ThemeRepository $repo, string $contextType): string
    {
        $map = [
            'post' => 'single',
            'product' => 'book-detail',
        ];
        $normalized = $map[$contextType] ?? $contextType;

        if ($normalized !== '' && $repo->templateContent($normalized) !== null) {
            return $normalized;
        }

        if ($normalized !== '') {
            foreach (WpTemplateHierarchy::for($normalized) as $candidate) {
                if ($repo->templateContent($candidate) !== null) {
                    return $candidate;
                }
            }
        }

        foreach (['home', 'index'] as $fallback) {
            if ($repo->templateContent($fallback) !== null) {
                return $fallback;
            }
        }

        $files = $repo->templateFiles();
        $first = array_key_first($files);

        return is_string($first) && $first !== '' ? $first : 'index';
    }

    protected function extractSlugFromEntityId(string $id): string
    {
        $decoded = rawurldecode($id);
        if (str_contains($decoded, '//')) {
            [, $slug] = explode('//', $decoded, 2);
            return $slug;
        }

        $lastSlash = strrpos($decoded, '/');
        if ($lastSlash !== false) {
            return substr($decoded, $lastSlash + 1);
        }

        return $decoded;
    }

    /**
     * Serve editor JS/CSS build từ vendor/prestoworld/gutenberg-core/dist.
     */
    public function asset(string $path): Response
    {
        $safe = str_replace(['..', "\0"], '', $path);
        $file = $this->app->basePath('vendor/prestoworld/gutenberg-core/dist/' . ltrim($safe, '/'));

        if (is_file($file)) {
            return new Response(
                (string) file_get_contents($file),
                200,
                [
                    'Content-Type' => $this->mime($file),
                    'Cache-Control' => 'no-cache',
                ],
            );
        }

        return Response::html('Not found', 404);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    /**
     * Map a raw BookPress page type (home/catalog/vouchers/about) onto the
     * matching ContextBuilder context name registered by the BookPress
     * module (bookpress_home / bookpress_catalog / ...).
     */
    /**
     * Resolve the subsite-scoped BookPress context type for a BookPress
     * site-editor URL (/bookpress/<siteId>/site-editor/<pageType>).
     *
     * The BookPressContextLoader namespaces context types per subsite as
     * bookpress_<siteId>_<pageType>, so the editor must edit THAT context type
     * — not the global one — otherwise edits land in the shared global
     * layout and the subsite page keeps reading the global layout.
     */
    protected function resolveBookPressContextType(?string $siteId, ?string $pageType): ?string
    {
        if ($siteId === null || $siteId === '') {
            return null;
        }

        $pageType = $pageType !== null && $pageType !== '' ? $pageType : 'home';

        return 'bookpress_' . $siteId . '_' . $pageType;
    }

    protected function mapBookPressPageType(string $pageType): ?string
    {
        $map = [
            'home' => 'bookpress_home',
            'catalog' => 'bookpress_catalog',
            'vouchers' => 'bookpress_vouchers',
            'about' => 'bookpress_about',
        ];

        return $map[$pageType] ?? null;
    }

    protected function resolveContextTypes(): array
    {
        try {
            if (!$this->app->has(\PrestoWorld\Modules\ContextBuilder\ContextBuilder::class)) {
                return ['post' => ['name' => 'post', 'label' => 'Posts']];
            }

            $builder = $this->app->make(\PrestoWorld\Modules\ContextBuilder\ContextBuilder::class);
            $types = $builder->getContextTypes();

            // toArray trả về array of ContextType; chuẩn hoá về map name => {name,label,regions}
            $out = [];
            foreach ($types as $key => $type) {
                if (is_object($type)) {
                    $name = method_exists($type, 'getName') ? $type->getName() : (string) $key;
                    $label = method_exists($type, 'getLabel') ? $type->getLabel() : ucfirst($name);
                    $regions = method_exists($type, 'getRegions') ? $type->getRegions() : ['header', 'content', 'sidebar', 'footer'];
                    $out[$name] = ['name' => $name, 'label' => $label, 'regions' => $regions];
                } elseif (is_array($type)) {
                    $name = (string) ($type['name'] ?? $key);
                    $out[$name] = $type + ['name' => $name];
                }
            }

            return $out !== [] ? $out : ['post' => ['name' => 'post', 'label' => 'Posts']];
        } catch (\Throwable $e) {
            error_log('[SiteEditor] context types failed: ' . $e->getMessage());
            return ['post' => ['name' => 'post', 'label' => 'Posts']];
        }
    }

    protected function siteUrl(): string
    {
        $configured = (string) (getenv('APP_URL') ?: '');
        if ($configured !== '') {
            return rtrim($configured, '/');
        }

        $https = strtolower((string) ($_SERVER['HTTPS'] ?? '')) !== ''
            && strtolower((string) $_SERVER['HTTPS']) !== 'off';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'prestoworld.org');

        return ($https ? 'https' : 'http') . '://' . $host;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function currentUser(): ?array
    {
        try {
            $payload = $this->auth?->getToken()?->getPayload();
            if (!is_array($payload)) {
                return null;
            }

            return [
                'name' => $payload['name'] ?? ($payload['email'] ?? 'Admin'),
                'role' => $payload['role'] ?? 'administrator',
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param array<string, mixed> $state
     */
    protected function renderPage(array $state): string
    {
        $remake = $this->renderRemakePage($state);
        if ($remake !== null) {
            return $remake;
        }

        $title = 'Site Editor';
        $rootUrl = htmlspecialchars((string) ($state['restRoot'] ?? '/wp-json/'), ENT_QUOTES);
        $nonce = htmlspecialchars((string) ($state['restNonce'] ?? ''), ENT_QUOTES);
        $canonicalPostType = (string) ($state['canonicalPostType'] ?? 'wp_template');
        $canonicalPostId = (string) ($state['canonicalPostId'] ?? ($state['templateId'] ?? 'home'));
        $canonicalPostTypeJson = json_encode($canonicalPostType, JSON_UNESCAPED_SLASHES) ?: '"wp_template"';
        $canonicalPostIdJson = json_encode($canonicalPostId, JSON_UNESCAPED_SLASHES) ?: '"home"';

        // The editor canvas is an <iframe> with its own document, so the host
        // page's stylesheets do not reach it. WordPress feeds the canvas via
        // `settings.__unstableResolvedAssets.styles`; without it the template
        // renders as raw unstyled markup. Theme CSS is linked (not inlined) so
        // relative url(...) font/image references keep resolving.
        $canvasHead = $this->editorCanvasHead((string) ($state['themeDir'] ?? ''));

        $editorSettings = [
            'siteUrl' => (string) ($state['siteUrl'] ?? '/'),
            'homeUrl' => (string) ($state['previewUrl'] ?? '/'),
            'adminUrl' => (string) ($state['dashboardUrl'] ?? '/dashboard'),
            '__experimentalDashboardLink' => (string) ($state['dashboardUrl'] ?? '/dashboard'),
            '__experimentalDashboardLinkText' => 'Dashboard',
            'isBlockTheme' => (bool) ($state['isBlockTheme'] ?? true),
            // Gutenberg's store selectors read settings.styles / settings.color
            // unconditionally (e.g. use-site-editor-settings, style-book,
            // filters-panel). Without these keys the editor crashes:
            //   TypeError: can't access property "styles", e is undefined
            //   TypeError: can't access property "length", e.color.duotone is undefined
            'styles' => [],
            // HTML injected into the canvas iframe <head>. The editor canvas
            // is a separate document, so the theme stylesheet/webfonts linked
            // on this page must be re-declared here or the template renders
            // as raw unstyled markup.
            '__unstableResolvedAssets' => [
                'styles' => $canvasHead,
                'scripts' => '',
            ],
            'color' => [
                'custom' => [],
                'customDuotone' => [],
                'customGradient' => [],
                'defaultPalette' => false,
                'defaultDuotone' => false,
                'defaultGradients' => false,
                'duotone' => [],
                'palette' => [],
                'gradients' => [],
            ],
            'presto' => [
                'apiBase' => '/api/admin/context',
                'contextType' => (string) ($state['contextType'] ?? 'post'),
                'contextTypes' => $state['contextTypes'] ?? [],
                'user' => $state['user'] ?? null,
            ],
        ];

        $settingsJson = json_encode($editorSettings, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?: '{}';

        return <<<HTML
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$title} ‹ PrestoWorld</title>
<link rel="stylesheet" href="/assets/gutenberg/common.css">
<link rel="stylesheet" href="/assets/gutenberg/components.css">
<link rel="stylesheet" href="/assets/gutenberg/presto-styles.css">
<style>
html,body{height:100%;margin:0;padding:0}
body{overflow:hidden;background:#f0f0f1;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif}
#site-editor-root{height:100%;width:100%}
#site-editor-root:empty::after{
  content:"Đang tải Site Editor…";display:grid;place-items:center;height:100%;
  color:#757575;font-size:13px;
}
/* Standalone mount has no WP admin sidebar — neutralize base-styles'
   editor-left() offset (left: 160px) or the layout shifts/overflows. */
.interface-interface-skeleton,
.editor-editor-interface{left:0!important;margin-left:0!important}
</style>
</head>
<body class="block-editor-page">
<div id="site-editor-root"></div>
<script>
window.IS_GUTENBERG_PLUGIN = true;
window.wpApiSettings = { root: "{$rootUrl}", nonce: "{$nonce}", version: "6.7" };
window.__SITE_EDITOR_SETTINGS__ = {$settingsJson};
/* Pre-set or canonicalize the template id (`{stylesheet}//{slug}`) in the URL
   so the WordPress router opens the currently rendered template directly and
   `@wordpress/core-data` matches the REST entity `id` key. */
(function() {
  var targetPostType = {$canonicalPostTypeJson};
  var targetPostId = {$canonicalPostIdJson};
  var params = new URLSearchParams(window.location.search);
  if (!params.has('p')) {
    var currentPostType = params.get('postType');
    var currentPostId = params.get('postId');
    if (targetPostId && (!currentPostId || currentPostId !== targetPostId || !currentPostType)) {
      params.set('postType', currentPostType || targetPostType || 'wp_template');
      params.set('postId', targetPostId);
      window.history.replaceState({}, '', window.location.pathname + '?' + params.toString());
    }
  }
})();
</script>
<script src="/assets/gutenberg/runtime.min.js"></script>
<script src="/assets/gutenberg/vendor.min.js"></script>
<script src="/assets/gutenberg/common.min.js"></script>
<script src="/assets/gutenberg/data.min.js"></script>
<script src="/assets/gutenberg/core-data.min.js"></script>
<script src="/assets/gutenberg/presto.min.js"></script>
<script>
(function () {
  try {
    window.wp.presto.mountSiteEditor('site-editor-root', window.__SITE_EDITOR_SETTINGS__, {
      rootUrl: window.wpApiSettings.root,
      nonce: window.wpApiSettings.nonce
    });
  } catch (err) {
    console.error('[SiteEditor] mount failed', err);
    var mount = document.getElementById('site-editor-root');
    if (mount) { mount.textContent = 'Không khởi tạo được Site Editor — xem console.'; }
  }
})();
(function () {
  function guardLinks(doc) {
    if (!doc || doc.__bookowlLinkGuard) return;
    doc.__bookowlLinkGuard = true;
    function stopLinkNavigation(event) {
      var anchor = event.target && typeof event.target.closest === 'function'
        ? event.target.closest('a[href]')
        : null;
      if (!anchor) return;
      event.preventDefault();
      if (event.ctrlKey || event.metaKey) {
        window.open(anchor.href, '_blank', 'noopener');
      }
    }
    doc.addEventListener('click', stopLinkNavigation, true);
    doc.addEventListener('auxclick', stopLinkNavigation, true);
  }
  setInterval(function () {
    var frame = document.querySelector('iframe[name="editor-canvas"]');
    if (frame && frame.contentDocument) {
      guardLinks(frame.contentDocument);
    }
  }, 300);
})();
</script>
</body>
</html>
HTML;
    }

    /**
     * Render the responsive editor (vendor/prestoworld/gutenberg-core/editor →
     * built to public/assets/gutenberg). The built index.html is reused and
     * given a bootstrap object (current template content + REST save URL).
     * Returns null when the build is missing so the legacy editor page is
     * used as fallback.
     *
     * @param array<string, mixed> $state
     */
    protected function renderRemakePage(array $state): ?string
    {
        $index = $this->app->basePath('public/assets/gutenberg/index.html');
        if (!is_file($index)) {
            return null;
        }

        $html = (string) file_get_contents($index);
        if ($html === '') {
            return null;
        }

        $restRoot = (string) ($state['restRoot'] ?? '/wp-json/');
        $postId = (string) ($state['canonicalPostId'] ?? ($state['templateId'] ?? 'home'));
        $slug = (string) ($state['templateSlug'] ?? '');

        $bootstrap = [
            'content' => (string) ($state['templateContent'] ?? ''),
            'title' => $slug !== '' ? $slug : 'Template',
            'slug' => $slug,
            'status' => 'Draft',
            'restRoot' => $restRoot,
            'nonce' => (string) ($state['restNonce'] ?? ''),
            'postId' => $postId,
            'postType' => (string) ($state['canonicalPostType'] ?? 'wp_template'),
            'saveUrl' => rtrim($restRoot, '/') . '/wp/v2/templates/' . rawurlencode($postId),
            'contextType' => (string) ($state['contextType'] ?? ''),
            'siteId' => $state['siteId'] ?? null,
            'dashboardUrl' => (string) ($state['dashboardUrl'] ?? '/dashboard'),
            'previewUrl' => (string) ($state['previewUrl'] ?? '/'),
        ];

        $json = json_encode(
            $bootstrap,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS,
        ) ?: '{}';

        $inject = "<script>window.__BOOKOWL_EDITOR__ = {$json};</script>\n";

        return preg_replace('/<\/head>/i', $inject . '</head>', $html, 1) ?? $html;
    }

    /**
     * Stylesheets + webfonts injected into the Site Editor canvas iframe.
     *
     * WordPress ships the canvas content styles through
     * `settings.__unstableResolvedAssets.styles`; the iframe has its own
     * document, so the style links in this controller's page <head> never
     * reach it. Without this the template loads as raw unstyled markup.
     */
    protected function editorCanvasHead(string $themeDir): string
    {
        // Mirror the public canvas <head>: webfonts + the theme's compiled
        // stylesheet. The block-library bundle is deliberately NOT loaded —
        // the public storefront does not load it either (the theme is pure
        // Tailwind), and its unlayered rules would outrank the theme's
        // @layer utilities in the canvas cascade.
        $head = '<link rel="preconnect" href="https://fonts.googleapis.com">'
            . '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
            . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;0,6..72,600;1,6..72,400&display=swap">';

        // Active theme's compiled stylesheet. Linked rather than inlined so
        // relative url(...) references (fonts, images) keep resolving against
        // the stylesheet URL instead of the editor page URL.
        $themeUrl = $this->themeUrl($themeDir);
        if ($themeUrl !== '') {
            $themeDir = rtrim(str_replace('\\', '/', $themeDir), '/');
            $themeCss = null;
            foreach (['/assets/css/dist/theme.css', '/assets/css/theme.css', '/style.css'] as $candidate) {
                if ($themeDir !== '' && is_file($themeDir . $candidate)) {
                    $themeCss = $candidate;
                    break;
                }
            }
            if ($themeCss !== null) {
                $head .= '<link rel="stylesheet" href="'
                    . htmlspecialchars($themeUrl . $themeCss, ENT_QUOTES)
                    . '">';
            }
        }

        return $head;
    }

    /**
     * Map an absolute theme directory to its public URL ('' when outside the
     * web root or not symlinked into content/themes).
     */
    protected function themeUrl(string $themeDir): string
    {
        $themeDir = rtrim(str_replace('\\', '/', $themeDir), '/');
        if ($themeDir === '') {
            return '';
        }

        $base = rtrim(str_replace('\\', '/', $this->app->basePath()), '/');
        if ($base !== '' && str_starts_with($themeDir, $base . '/')) {
            $relative = ltrim(substr($themeDir, strlen($base)), '/');
            if (is_dir($this->app->basePath('public/' . $relative))) {
                return '/public/' . $relative;
            }

            return '/' . $relative;
        }

        // Theme lives outside the web root but is symlinked under content/themes.
        $slug = basename($themeDir);
        if ($slug !== '' && is_dir($this->app->basePath('content/themes/' . $slug))) {
            return '/content/themes/' . rawurlencode($slug);
        }

        return '';
    }

    protected function mime(string $path): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($ext) {
            'js', 'mjs' => 'application/javascript; charset=utf-8',
            'css' => 'text/css; charset=utf-8',
            'html' => 'text/html; charset=utf-8',
            'json' => 'application/json',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            default => function_exists('mime_content_type') && mime_content_type($path)
                ? (string) mime_content_type($path)
                : 'application/octet-stream',
        };
    }
}
