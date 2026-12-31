<?php

declare(strict_types=1);

namespace App\Foundation;

use Witals\Framework\Application as BaseApplication;
use PrestoWorld\Foundation\Config\ConfigRepository;
use PrestoWorld\Modules\WooCommerceApp\Controllers\Http\WooCommerceAppController;
use \Psr\Log\LoggerInterface;
use Witals\Framework\Log\Drivers\StandardLogger;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

class Application extends BaseApplication
{
    protected ?ConfigRepository $configRepository = null;
    protected bool $sessionGlobalsBridgeRegistered = false;
    /**
     * Force canonical HTTPS for EVERY request (routed AND frontend fallback).
     *
     * The auth cookie is Secure-flagged, so browsers only send it over https.
     * A http:// visit would silently drop it → user looks logged-out → no admin
     * bar. This must run here (not only as a RouteRegistry middleware) because
     * frontend URLs with no explicit route (/, /hello-world, …) fall through to
     * the HTTP Kernel and BYPASS the middleware pipeline entirely.
     *
     * Disable with env PW_FORCE_HTTPS=false (pure-http dev/CI).
     */
    public function handle(Request $request): Response
    {
        $redirect = $this->httpsRedirectResponse($request);
        if ($redirect !== null) {
            return $redirect;
        }

        if ($this->isLongRunning() && !$this->sessionGlobalsBridgeRegistered) {
            $this->sessionGlobalsBridgeRegistered = true;
            $this->beforeRequest(function (Request $request): void {
                $this->syncSessionGlobals($request);
                \PrestoWorld\Core\AuthService::reset();
            });
        }

        // Full-page cache (minh bạch: replay y hệt status/headers/body).
        // Gen đọc TRƯỚC render — nếu content đổi giữa chừng thì store() thấy
        // gen khác và không lưu entry stale.
        $pageGen = \PrestoWorld\Core\Cache\CacheGen::current(\PrestoWorld\Core\Cache\FileCacheStore::NS);
        $cached = \PrestoWorld\Core\Cache\PageCache::serve($request, $pageGen);
        if ($cached !== null) {
            return $cached;
        }

        $response = parent::handle($request);

        \PrestoWorld\Core\Cache\PageCache::store($request, $response, $pageGen);

        if ($this->isLongRunning()) {
            $response = $this->attachSessionCookie($response);
        }

        return $response;
    }

    protected function httpsRedirectResponse(Request $request): ?Response
    {
        $enabled = getenv('PW_FORCE_HTTPS');
        if ($enabled !== false && strtolower((string) $enabled) === 'false') {
            return null;
        }

        $host = (string) ($request->header('Host') ?? ($_SERVER['HTTP_HOST'] ?? ''));
        if ($host === '') {
            return null;
        }

        // Do not force HTTPS for local development (localhost, 127.0.0.1) unless explicitly configured
        if ($enabled === false || $enabled === null || $enabled === '') {
            $hostname = explode(':', $host)[0];
            if ($hostname === 'localhost' || $hostname === '127.0.0.1' || str_ends_with($hostname, '.localhost') || getenv('APP_ENV') === 'local') {
                return null;
            }
        }

        // Behind a TLS-terminating proxy that already marks the request https.
        $forwarded = strtolower((string) ($request->header('X-Forwarded-Proto') ?? ''));
        if ($forwarded === 'https') {
            return null;
        }

        // Direct https connection (PHP sets HTTPS=on on port 443).
        $https = $_SERVER['HTTPS'] ?? '';
        if (is_string($https) && $https !== '' && strtolower($https) !== 'off') {
            return null;
        }

        $uri = $request->uri();
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $query = parse_url($uri, PHP_URL_QUERY);
        $location = 'https://' . $host . $path;
        if (is_string($query) && $query !== '') {
            $location .= '?' . $query;
        }

        return Response::html('', 302, [
            'Location' => $location,
            'Cache-Control' => 'no-store',
        ]);
    }

    public function registerCoreContainerAliases(): void
    {
        parent::registerCoreContainerAliases();

        $this->instance(self::class, $this);
    }

    private function syncSessionGlobals(Request $request): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $cookies = [];

        // 1. Prefer parsed cookies from Request
        if (method_exists($request, 'cookies')) {
            $cookies = $request->cookies();
        }

        // 2. Fallback to raw Cookie header if request cookies are empty
        if (empty($cookies)) {
            $raw = $request->header('Cookie') ?? $request->header('cookie') ?? $request->header('COOKIE');
            if (is_string($raw) && $raw !== '') {
                foreach (explode(';', $raw) as $pair) {
                    $pair = trim($pair);
                    if ($pair === '' || !str_contains($pair, '=')) {
                        continue;
                    }
                    [$name, $value] = explode('=', $pair, 2);
                    $cookies[trim($name)] = urldecode(trim($value));
                }
            }
        }

        $sessionCookie = $request->cookie(session_name());
        if (is_string($sessionCookie) && $sessionCookie !== '') {
            $cookies[session_name()] = $sessionCookie;
        }

        $_COOKIE = $cookies;
        $_SESSION = [];

        $sid = (string) ($cookies[session_name()] ?? '');
        session_id($sid !== '' && preg_match('/^[a-zA-Z0-9,-]+$/', $sid) ? $sid : bin2hex(random_bytes(16)));
    }

    private function attachSessionCookie(Response $response): Response
    {
        if (session_status() !== PHP_SESSION_ACTIVE || !ini_get('session.use_cookies')) {
            return $response;
        }

        $params = session_get_cookie_params();
        $cookie = session_name() . '=' . session_id()
            . '; path=' . ($params['path'] !== '' ? $params['path'] : '/');

        if (!empty($params['domain'])) {
            $cookie .= '; domain=' . $params['domain'];
        }
        if (!empty($params['secure'])) {
            $cookie .= '; secure';
        }
        if (!empty($params['httponly'])) {
            $cookie .= '; HttpOnly';
        }
        if (!empty($params['samesite'])) {
            $cookie .= '; SameSite=' . $params['samesite'];
        }

        $existing = $response->getHeader('Set-Cookie');
        if ($existing === null) {
            $merged = [$cookie];
        } elseif (is_array($existing)) {
            $merged = array_merge($existing, [$cookie]);
        } else {
            $merged = [$existing, $cookie];
        }

        $headers = $response->getHeaders();
        $headers['Set-Cookie'] = $merged;

        return new Response($response->getContent(), $response->getStatusCode(), $headers);
    }

    public function registerConfiguredProviders(): void
    {
        parent::registerConfiguredProviders();

        // Register routing — binds RouteRegistry, Router and loads routes/web.php
        $this->register(\App\Providers\RouteServiceProvider::class);

        $this->singleton(
            \Witals\Framework\Contracts\Http\Kernel::class,
            \App\Http\Kernel::class
        );

        $this->singleton(
            \App\Contracts\Http\PageRenderer::class,
            \App\Http\PageRenderer::class,
        );

        $this->singleton(
            \App\Contracts\Services\HtmlComposer::class,
            \App\Services\HtmlComposer::class,
        );

        $this->singleton(\App\Contracts\Http\ThemeConfig::class, function () {
            return \App\Contracts\Http\ThemeConfig::fromArray($this->config('theme', []));
        });

        $this->singleton(\App\Http\TemplateResolver::class, function ($app) {
            $mapping = $app->config('templates.mapping', []);
            $default = $app->config('templates.default', 'index');
            return new \App\Http\TemplateResolver(
                new \App\Http\Mappings\ConfigMappingPolicy($mapping, $default),
            );
        });

        $this->singleton(
            \App\Contracts\Services\ContentRenderer::class,
            function ($app) {
                // Custom BookOwl SSR frontend: the theme engine is bypassed entirely.
                if (\App\Services\Frontend\FrontendMode::isCustom()) {
                    return new \App\Services\Frontend\CustomContentRenderer(
                        $app->make(\App\Services\Frontend\BookowlView::class),
                        $app->make(\App\Services\Frontend\FeedDataProvider::class),
                    );
                }

                if ($app->has(\Presto\Context\Loader::class)) {
                    return new \App\Services\ContentRenderer(
                        $app->make(\Presto\Context\Loader::class),
                        $app,
                        self::resolveThemePath($app),
                    );
                }
                return new \App\Services\NullContentRenderer();
            },
        );

        $this->singleton(
            \App\Services\Frontend\BookowlView::class,
            function ($app) {
                return new \App\Services\Frontend\BookowlView(
                    $app->basePath('resources/views/frontend'),
                );
            },
        );

        $this->singleton(
            \App\Services\Frontend\FeedDataProvider::class,
            function ($app) {
                $posts = null;
                try {
                    $resolved = $app->make(\PrestoWorld\Modules\Schema\PostRepository::class);
                    $posts = $resolved instanceof \PrestoWorld\Modules\Schema\PostRepository ? $resolved : null;
                } catch (\Throwable) {
                    $posts = null;
                }

                $db = null;
                try {
                    $db = $app->make(\Cycle\Database\DatabaseInterface::class);
                } catch (\Throwable) {
                    $db = null;
                }

                $shelf = null;
                try {
                    $shelf = $app->make(\App\Services\Frontend\BookshelfDataProvider::class);
                } catch (\Throwable) {
                    $shelf = null;
                }

                $cart = null;
                try {
                    $cart = $app->make(\App\Services\Frontend\CartRepository::class);
                } catch (\Throwable) {
                    $cart = null;
                }

                return new \App\Services\Frontend\FeedDataProvider($posts, $db, $shelf, $cart);
            },
        );

        $this->singleton(
            \App\Services\Frontend\BookDataProvider::class,
            function ($app) {
                $db = null;
                try {
                    $db = $app->make(\Cycle\Database\DatabaseInterface::class);
                } catch (\Throwable) {
                    $db = null;
                }

                return new \App\Services\Frontend\BookDataProvider($db);
            },
        );

        $this->singleton(
            \App\Services\Frontend\OrderDataProvider::class,
            function ($app) {
                $db = null;
                try {
                    $db = $app->make(\Cycle\Database\DatabaseInterface::class);
                } catch (\Throwable) {
                    $db = null;
                }

                return new \App\Services\Frontend\OrderDataProvider($db);
            },
        );

        $this->singleton(
            \App\Services\Frontend\CartRepository::class,
            function ($app) {
                $db = null;
                try {
                    $db = $app->make(\Cycle\Database\DatabaseInterface::class);
                } catch (\Throwable) {
                    $db = null;
                }

                return new \App\Services\Frontend\CartRepository($db);
            },
        );

        $this->singleton(
            \App\Services\BookTokenService::class,
            function ($app) {
                $db = null;
                try {
                    $db = $app->make(\Cycle\Database\DatabaseInterface::class);
                } catch (\Throwable) {
                    $db = null;
                }

                return new \App\Services\BookTokenService($db);
            },
        );

        $this->singleton(
            \App\Services\Frontend\BookshelfDataProvider::class,
            function ($app) {
                $db = null;
                try {
                    $db = $app->make(\Cycle\Database\DatabaseInterface::class);
                } catch (\Throwable) {
                    $db = null;
                }

                return new \App\Services\Frontend\BookshelfDataProvider(
                    $db,
                    $app->make(\App\Services\BookTokenService::class),
                );
            },
        );

        $this->singleton(
            \App\Services\Frontend\CollectionDataProvider::class,
            function ($app) {
                $db = null;
                try {
                    $db = $app->make(\Cycle\Database\DatabaseInterface::class);
                } catch (\Throwable) {
                    $db = null;
                }

                return new \App\Services\Frontend\CollectionDataProvider($db);
            },
        );

        $this->singleton(
            \App\Services\PageService::class,
        );

        // Config Manager — reads from WordPress config or environment
        $this->singleton(\App\Config\ConfigManager::class, function ($app) {
            return new \App\Config\ConfigManager($app->basePath());
        });

        // SSL strategy manager (local: openssl self-signed, production: Let's Encrypt)
        $this->singleton(\App\Services\Ssl\SslManager::class, function ($app) {
            return new \App\Services\Ssl\SslManager((array) $app->config('ssl', []));
        });

        // URL strategy manager (local: *.localhost, production: real domains)
        $this->singleton(\App\Services\Url\UrlManager::class, function ($app) {
            return new \App\Services\Url\UrlManager(
                getenv('APP_ENV') ?: 'production',
                (array) $app->config('url', []),
            );
        });

        // Smart URL routing — fast content type detection
        $this->singleton(\App\Http\UrlParser::class, function ($app) {
            return new \App\Http\UrlParser(
                taxonomyLoader: function () use ($app) {
                    $db = $app->make(\Cycle\Database\DatabaseInterface::class);
                    $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';
                    $table = $prefix . 'terms';
                    if (!$db->hasTable($table)) {
                        return [];
                    }
                    try {
                        $rows = $db->select('taxonomy')->from($table)->distinct()->fetchAll();
                        return array_values(array_filter(array_column($rows, 'taxonomy')));
                    } catch (\Throwable) {
                        return [];
                    }
                },
                postTypeLoader: function () use ($app) {
                    $db = $app->make(\Cycle\Database\DatabaseInterface::class);
                    $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';
                    $table = $prefix . 'posts';
                    if (!$db->hasTable($table)) {
                        return [];
                    }
                    try {
                        $rows = $db->select('post_type')->from($table)->distinct()->fetchAll();
                        return array_values(array_filter(array_column($rows, 'post_type'), fn ($t) => $t !== 'page'));
                    } catch (\Throwable) {
                        return [];
                    }
                },
                pageSlugLoader: function () use ($app) {
                    $db = $app->make(\Cycle\Database\DatabaseInterface::class);
                    $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';
                    $table = $prefix . 'posts';
                    if (!$db->hasTable($table)) {
                        return [];
                    }
                    try {
                        $rows = $db->select('slug')->from($table)
                            ->where('post_type', 'page')
                            ->where('status', 'publish')
                            ->fetchAll();
                        return array_values(array_filter(array_column($rows, 'slug')));
                    } catch (\Throwable) {
                        return [];
                    }
                },
            );
        });

        $this->singleton(\App\Http\RewriteRuleRegistry::class, function ($app) {
            $db = $app->make(\Cycle\Database\DatabaseInterface::class);
            $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';
            $cachePath = $app->storagePath('framework/cache/rewrite-rules.json');
            $registry = new \App\Http\RewriteRuleRegistry($db, $prefix, $cachePath);

            // Try to load from cache first
            if (!$registry->loadFromCache()) {
                try {
                    $registry->loadFromDatabase();
                    $registry->saveToCache();
                } catch (\Throwable) {
                    // Ignore DB errors if not installed yet
                }
            }

            return $registry;
        });

        $this->singleton(\App\Http\ContentTypeDetector::class, function ($app) {
            $db = $app->make(\Cycle\Database\DatabaseInterface::class);
            $prefix = getenv('PW_TABLE_PREFIX') ?: 'pw_';
            return new \App\Http\ContentTypeDetector(
                $db,
                $app->make(\PrestoWorld\Modules\Schema\PostRepository::class),
                $prefix,
            );
        });

        $this->singleton(\App\Http\SmartRouter::class, function ($app) {
            return new \App\Http\SmartRouter(
                $app->make(\App\Http\UrlParser::class),
                $app->make(\App\Http\RewriteRuleRegistry::class),
                $app->make(\App\Http\ContentTypeDetector::class),
                $app->make(\App\Http\TemplateResolver::class),
                $app->make(\App\Contracts\Services\ContentRenderer::class),
                $app->make(\App\Contracts\Http\PageRenderer::class),
                $app->make(\PrestoWorld\Modules\Schema\PostRepository::class),
                $app->make(\Cycle\Database\DatabaseInterface::class),
            );
        });

        // WordPress bridge must register BEFORE DatabaseServiceProvider
        // so it can detect wp-config.php and set DB env vars early.
        $this->register(\PrestoWorld\Bridge\WordPress\BridgeServiceProvider::class);

        // Bind before AuthServiceProvider so its has() guard skips the
        // singleton — per-instance AuthContext prevents token leaks across
        // requests on long-running workers.
        $this->bind(
            \Witals\Framework\Contracts\Auth\AuthContextInterface::class,
            function ($app) {
                return new \Witals\Framework\Auth\AuthContext(
                    $app->has(\Witals\Framework\Contracts\Auth\ActorProviderInterface::class)
                        ? $app->make(\Witals\Framework\Contracts\Auth\ActorProviderInterface::class)
                        : null
                );
            }
        );

        $this->register(\Witals\Framework\Auth\AuthServiceProvider::class);
        $this->register(\PrestoWorld\Foundation\Providers\DatabaseServiceProvider::class);
        $this->register(\PrestoWorld\AccessControl\AccessControlServiceProvider::class);
        $this->register(\App\Providers\ConsoleServiceProvider::class);
        $this->register(\App\Providers\QueueServiceProvider::class);
        $this->register(\App\Providers\PrestoWorldServiceProvider::class);
        $this->register(\PrestoWorld\Plugin\PluginServiceProvider::class);
        $this->register(\PrestoWorld\Core\Admin\AdminDashboardServiceProvider::class);

        // Context system
        $this->singleton(\Witals\Framework\Context\Contracts\BlockManagerInterface::class, \Witals\Framework\Context\BlockManager::class);
        $this->singleton(\Witals\Framework\Context\Contracts\ContextManagerInterface::class, \Witals\Framework\Context\ContextManager::class);
        $this->singleton(\Witals\Framework\Context\Contracts\ContextLoaderInterface::class, function ($app) {
            $themeDir = getenv('PW_THEME_DIR') ?: $app->basePath('content/themes/' . ($app->config('theme.active', 'timeless')));
            return new \Witals\Framework\Context\ContextLoader(
                $app->make(\Witals\Framework\Context\Contracts\BlockManagerInterface::class),
                templateDir: $themeDir . '/templates',
                contextManager: $app->make(\Witals\Framework\Context\Contracts\ContextManagerInterface::class),
            );
        });

        // GraphQL SchemaRegistry — singleton so providers registered once are visible everywhere
        $this->singleton(\PrestoWorld\Modules\GraphQL\Registry\SchemaRegistry::class, function ($app) {
            return new \PrestoWorld\Modules\GraphQL\Registry\SchemaRegistry();
        });

        // Persist compiled config cache for long-running environments
        if ($this->isLongRunning() && $this->configRepository !== null) {
            $this->configRepository->persistCache();
        }
    }

    public function boot(): void
    {
        if ($this->booted) {
            return;
        }

        // Register module routes before parent::boot() so they get PRIORITY_MODULE (checked first)
        if ($this->has(\App\Http\Routing\Contracts\RouteRegistryInterface::class)) {
            $registry = $this->make(\App\Http\Routing\Contracts\RouteRegistryInterface::class);

            if ($this->has(\Witals\Framework\Module\ModuleManager::class)) {
                $witalsManager = $this->make(\Witals\Framework\Module\ModuleManager::class);
                // Core modules (e.g. Admin) live directly under framework/presto/
                $witalsManager->addModulePath($this->basePath('framework/presto'));
                $witalsManager->registerModuleRoutes($registry);
            }

            // AuthMiddleware loads the token from the request cookie into the
            // shared AuthContext so admin/auth middlewares can trust getToken().
            $registry->addMiddleware(\Witals\Framework\Auth\Middleware\AuthMiddleware::class);

            // Main-host /bookpress/{siteId}/… GET requests belong on the
            // sub-site's canonical tenant origin with a clean path.
            $registry->addMiddleware(\App\Http\Middleware\CanonicalTenantRedirect::class);

            // Admin auth only applies to admin routes — lazy-load
            $registry->addMiddlewareFor(
                \App\Http\Middleware\AdminAuthMiddleware::class,
                only: ['/dashboard', '/api/admin', '/site-editor', '/wp-json', '/bookpress/'],
            );
            // Global middleware runs on all matched routes
            $registry->addMiddleware(\App\Http\Middleware\EnsureInstalledMiddleware::class);
            $registry->addMiddleware(\App\Http\Middleware\CorsMiddleware::class);
            $registry->addMiddleware(\App\Http\Middleware\LocaleMiddleware::class);
        }

        // Register WooCommerceApp subsite login/admin routes BEFORE parent::boot()
        // so they are matched before BookPress's /bookpress/{siteId}/{pageType}
        // catch-all. These must register first to win the dynamic-route branch
        // alternation against BookPress's catch-all.
        if ($this->has(\App\Http\Routing\Contracts\RouteRegistryInterface::class)) {
            $reg = $this->make(\App\Http\Routing\Contracts\RouteRegistryInterface::class);
            $p = \App\Http\Routing\Contracts\RouteRegistryInterface::PRIORITY_MODULE;
            $ctrl = WooCommerceAppController::class;
            $reg->addRoute('GET',  '/bookpress/{siteId}/wp-login.php',                                  [$ctrl, 'wpLoginSubsite'], $p);
            $reg->addRoute('POST', '/bookpress/{siteId}/wp-login.php',                                  [$ctrl, 'wpLoginPostSubsite'], $p);
            $reg->addRoute('GET',  '/bookpress/{siteId}/wp-admin/admin-ajax.php',                       [$ctrl, 'wpAdminAjaxSubsite'], $p);
            $reg->addRoute('POST', '/bookpress/{siteId}/wp-admin/admin-ajax.php',                       [$ctrl, 'wpAdminAjaxSubsite'], $p);
        }

        parent::boot();
    }

    public function setConfigPaths(string|array $paths): void
    {
        $paths = is_array($paths) ? $paths : [$paths];
        $this->configRepository = null;
        $repo = $this->resolveConfigRepository();
        $repo->setPaths(
            array_map(fn (string $p) => $this->resolveConfigPath($p), $paths)
        );
    }

    public function addConfigPath(string $path): void
    {
        $repo = $this->resolveConfigRepository();
        $repo->addPath($this->resolveConfigPath($path));
    }

    public function config(string $key, $default = null)
    {
        $repo = $this->resolveConfigRepository();

        $keys = explode('.', $key);
        $file = array_shift($keys);

        $config = $repo->load($file);
        if ($config === null) {
            return $default;
        }

        foreach ($keys as $segment) {
            if (!is_array($config) || !array_key_exists($segment, $config)) {
                return $default;
            }
            $config = $config[$segment];
        }

        return $config;
    }

    /**
     * Migration directories owned by enabled modules. Modules own their
     * migrations; database/migrations only holds app-level ones.
     *
     * Domain modules (modules/<Module>/Domain/<Slice>) are owned by their
     * parent module and are included as well, otherwise their tables are
     * never created.
     *
     * @return list<string>
     */
    public function moduleMigrationPaths(): array
    {
        if (!$this->has(\Witals\Framework\Module\ModuleManager::class)) {
            return [];
        }

        $manager = $this->make(\Witals\Framework\Module\ModuleManager::class);
        if (!$manager instanceof \Witals\Framework\Module\ModuleManager) {
            return [];
        }

        $paths = [];
        foreach ($manager->all() as $metadata) {
            if (!is_array($metadata) || empty($metadata['enabled'])) {
                continue;
            }
            $modulePath = $metadata['_path'] ?? null;
            if (!is_string($modulePath)) {
                continue;
            }

            $owned = [$modulePath];
            $domainPath = $modulePath . '/Domain';
            if (is_dir($domainPath)) {
                foreach (scandir($domainPath) as $entry) {
                    if ($entry === '.' || $entry === '..') {
                        continue;
                    }
                    $slicePath = $domainPath . '/' . $entry;
                    if (is_dir($slicePath)) {
                        $owned[] = $slicePath;
                    }
                }
            }

            foreach ($owned as $ownerPath) {
                $migrationPath = $this->resolveMigrationsPath($ownerPath);
                if ($migrationPath !== null) {
                    $paths[] = $migrationPath;
                }
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * Migration directory of a module. Modules ship it either as migrations
     * or Migrations, so the lookup has to be case insensitive - otherwise the
     * migrations silently disappear on a case sensitive filesystem.
     */
    private function resolveMigrationsPath(string $modulePath): ?string
    {
        foreach (['migrations', 'Migrations'] as $candidate) {
            $path = $modulePath . '/' . $candidate;
            if (is_dir($path)) {
                return $path;
            }
        }

        return null;
    }

    public function resolveConfigRepository(): ConfigRepository
    {
        if ($this->configRepository === null) {
            $this->configRepository = new ConfigRepository(
                $this->resolveConfigPath('config')
            );
            $this->configRepository->setCachePath(
                $this->basePath('storage/framework/cache/config.php')
            );
        }

        return $this->configRepository;
    }

    private function resolveConfigPath(string $path): string
    {
        return str_starts_with($path, '/') || str_starts_with($path, '.')
            ? $path
            : $this->basePath($path);
    }

    /**
     * Resolve the active theme directory (env override → config path → default).
     */
    private static function resolveThemePath(self $app): string
    {
        $envPath = getenv('PW_THEME_DIR');
        if (is_string($envPath) && $envPath !== '') {
            return $envPath;
        }

        $themePath = $app->config('theme.path');
        if (is_string($themePath) && $themePath !== '') {
            return $themePath;
        }

        $active = $app->config('theme.active', 'timeless');
        if (!is_string($active) || $active === '') {
            $active = 'timeless';
        }

        return $app->basePath('content/themes/' . $active);
    }

    protected function initializeTranslator(): void
    {
        if ($this->translator === null) {
            $locale = $this->config('app.locale', getenv('APP_LOCALE') ?: 'en');
            $paths = [
                $this->basePath('resources/lang'),
            ];

            $this->translator = new \Witals\Framework\I18n\Translator($locale, $paths);

            $this->instance(\Witals\Framework\Contracts\I18n\TranslatorFactory::class, $this->translator);
            $this->instance('translator', $this->translator);
        }
    }

    /**
     * Initialize logger manager
     */
    protected function initializeLogger(): void
    {
        $this->singleton(LoggerInterface::class, function ($app) {
            // Default to standard buffered logger
            return new StandardLogger(
                path: $app->basePath('storage/logs/presto.log'),
                buffered: true,
                minLevel: getenv('APP_DEBUG') ? 'debug' : 'info'
            );
        });

        $this->alias(LoggerInterface::class, 'log');
    $this->alias(LoggerInterface::class, StandardLogger::class);
    }

    /**
     * Get the destination for PHP error logging.
     * Framework uses this early in the bootstrap process.
     */
    public function getErrorLogPath(): string
    {
        return $this->storagePath('logs/presto.log');
    }
}
