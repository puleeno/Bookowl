<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\OwlPress;

use PrestoWorld\Foundation\Admin\DashboardSubsystem;
use PrestoWorld\Gutenberg\Kernel\Kernel;
use PrestoWorld\Gutenberg\GutenbergIntegration;
use PrestoWorld\Modules\OwlPress\ContextLoader\OwlPressContextLoader;
use PrestoWorld\Modules\ContextBuilder\BlockRegistry;
use PrestoWorld\Modules\ContextBuilder\ContextLoader;
use PrestoWorld\Modules\ContextBuilder\ContextRegistry;
use PrestoWorld\Modules\ContextBuilder\ContextType;
use PrestoWorld\Modules\ContextBuilder\Block\HeadingBlock;
use PrestoWorld\Modules\ContextBuilder\Block\ParagraphBlock;
use PrestoWorld\Modules\ContextBuilder\Block\ImageBlock;
use PrestoWorld\Modules\ContextBuilder\Block\QueryLoopBlock;
use Witals\Framework\Application;
use Witals\Framework\Module\Module as WitalsModule;

class Module extends WitalsModule
{
    public function __construct(
        protected Application $app,
        protected string $path = '',
        protected array $metadata = [],
    ) {
        if ($path === '') {
            $path = __DIR__;
        }
        if ($metadata === []) {
            $metadata = ['name' => 'owlpress'];
        }
        parent::__construct($app, $path, $metadata);
    }

    public function register(): void
    {
        // Chỉ `root` role được đăng ký và thao tác OwlPress (single-instance, root-owned).
        if (!$this->isRoot()) {
            return;
        }

        $this->registerContextBuilder($this->app);

        if ($this->app->has(ContextLoader::class)) {
            $this->app->singleton(OwlPressContextLoader::class, function (Application $app): OwlPressContextLoader {
                $baseLoader = $this->resolve($app, ContextLoader::class);
                $blockRegistry = $this->resolve($app, BlockRegistry::class);

                $contextType = new ContextType(
                    'owlpress',
                    'OwlPress Distribution',
                    ['render_mode' => 'ssr', 'regions' => ['header', 'content', 'sidebar', 'footer']],
                );

                return new OwlPressContextLoader($blockRegistry, $baseLoader, $contextType);
            });
        }
    }

    /**
     * Register gutenberg-core context builder services for OwlPress:
     * context types (single-instance), blocks, and the context loader bound
     * with the gutenberg BlockRenderer/BlockParser.
     */
    protected function registerContextBuilder(Application $app): void
    {
        if (!$this->app->has(Kernel::class) || !$this->app->has(ContextRegistry::class)) {
            return;
        }

        $blockRegistry = $this->resolve($app, BlockRegistry::class);
        $blockRegistry->register(new HeadingBlock());
        $blockRegistry->register(new ParagraphBlock());
        $blockRegistry->register(new ImageBlock());
        $blockRegistry->register(new QueryLoopBlock());

        $contextRegistry = $this->resolve($app, ContextRegistry::class);
        $contextRegistry->register(new ContextType(
            'owlpress_home',
            'OwlPress Home',
            ['render_mode' => 'ssr', 'regions' => ['header', 'content', 'sidebar', 'footer']],
        ));
        $contextRegistry->register(new ContextType(
            'owlpress_catalog',
            'OwlPress Catalog',
            ['render_mode' => 'ssr', 'regions' => ['header', 'content', 'sidebar', 'footer']],
        ));
        $contextRegistry->register(new ContextType(
            'owlpress_about',
            'OwlPress About',
            ['render_mode' => 'ssr', 'regions' => ['header', 'content', 'sidebar', 'footer']],
        ));
        $contextRegistry->register(new ContextType(
            'owlpress_distribution',
            'OwlPress Distribution',
            ['render_mode' => 'ssr', 'regions' => ['header', 'content', 'sidebar', 'footer']],
        ));

        // Bind PrestoWorld\\Modules\\ContextBuilder\\ContextLoader with gutenberg-core engine.
        $this->app->singleton(ContextLoader::class, function (Application $app): ContextLoader {
            $kernel = $app->make(Kernel::class);
            $themeDir = getenv('PW_THEME_DIR');
            if (!is_string($themeDir) || $themeDir === '') {
                $themeDir = $app->basePath('content/themes/' . $app->config('theme.active', 'timeless'));
            }

            $loader = new ContextLoader(
                $app->make(BlockRegistry::class),
                $app->basePath('storage/contexts'),
                $themeDir,
            );
            $loader->setBlockRenderer($kernel->renderer());
            $loader->setBlockParser($kernel->parser());

            return $loader;
        });

        // Enqueue gutenberg editor assets for layout editing (root only).
        GutenbergIntegration::enqueueEditorAssets();
    }

    public function boot(): void
    {
        // Chỉ boot dashboard khi user là root.
        if (!$this->isRoot()) {
            return;
        }

        DashboardSubsystem::register(
            $this->app,
            'owlpress',
            'OwlPress',
            'Phân phối đa kênh (chỉ root)',
            'Share2',
            90,
        );
    }

    public function getName(): string
    {
        return 'OwlPress';
    }

    /**
     * Kiểm tra xem current user có phải `root` không (chỉ root được thao tác OwlPress).
     */
    protected function isRoot(): bool
    {
        if (!function_exists('wp_get_current_user')) {
            return false;
        }

        $user = wp_get_current_user();
        if ($user->ID === 0) {
            return false;
        }

        return in_array('root', (array) $user->roles, true) || (string) ($user->user_login ?? '') === 'root';
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $abstract
     *
     * @return T
     */
    private function resolve(Application $app, string $abstract): object
    {
        $instance = $app->make($abstract);

        if (!$instance instanceof $abstract) {
            throw new \RuntimeException(sprintf('%s is not bound in the container.', $abstract));
        }

        return $instance;
    }
}
