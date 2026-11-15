<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookCatalog;

use Cycle\Database\DatabaseInterface;
use PrestoWorld\Foundation\Admin\DashboardSubsystem;
use PrestoWorld\Modules\BookCatalog\Contracts\ChannelProductRepositoryInterface;
use PrestoWorld\Modules\BookCatalog\Contracts\GroqClientInterface;
use PrestoWorld\Modules\BookCatalog\Contracts\ProductAuthorRepositoryInterface;
use PrestoWorld\Modules\BookCatalog\Contracts\ProductMasterRepositoryInterface;
use PrestoWorld\Modules\BookCatalog\Contracts\ProductVariantOptionRepositoryInterface;
use PrestoWorld\Modules\BookCatalog\Contracts\ProductVariantRepositoryInterface;
use PrestoWorld\Modules\BookCatalog\Headless\BookCatalogProvider;
use PrestoWorld\Modules\BookCatalog\Services\AiAuditService;
use PrestoWorld\Modules\BookCatalog\Services\GroqClient;
use PrestoWorld\Modules\BookCatalog\Storage\BookCatalog\ChannelProductRepository;
use PrestoWorld\Modules\BookCatalog\Storage\BookCatalog\ProductAuthorRepository;
use PrestoWorld\Modules\BookCatalog\Storage\BookCatalog\ProductMasterRepository;
use PrestoWorld\Modules\BookCatalog\Storage\BookCatalog\ProductVariantOptionRepository;
use PrestoWorld\Modules\BookCatalog\Storage\BookCatalog\ProductVariantRepository;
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
            $metadata = ['name' => 'book-catalog'];
        }
        parent::__construct($app, $path, $metadata);
    }

    public function register(): void
    {
        $this->bindRepositories();
        $this->registerAiServices();

        $this->app->singleton(BookCatalogProvider::class, function (Application $app): BookCatalogProvider {
            return new BookCatalogProvider(
                $this->resolve($app, ProductMasterRepositoryInterface::class),
                $this->resolve($app, ProductVariantRepositoryInterface::class),
                $this->resolve($app, ProductVariantOptionRepositoryInterface::class),
                $this->resolve($app, ChannelProductRepositoryInterface::class),
                $this->headlessBusinessId($app),
            );
        });
    }

    public function boot(): void
    {
        DashboardSubsystem::register(
            $this->app,
            'books',
            'Danh mục Sách',
            'Quản lý sách, danh mục, tác giả',
            'BookOpen',
            30,
            'content',
        );
    }

    public function getName(): string { return 'BookCatalog'; }

    private function bindRepositories(): void
    {
        $prefix = fn (Application $app): string => (string) ($app->config('book-catalog.table_prefix', 'pw_') ?: 'pw_');
        $db = fn (Application $app): DatabaseInterface => $this->resolveDatabase($app);

        $bindings = [
            ProductMasterRepositoryInterface::class => ProductMasterRepository::class,
            ProductVariantRepositoryInterface::class => ProductVariantRepository::class,
            ProductVariantOptionRepositoryInterface::class => ProductVariantOptionRepository::class,
            ChannelProductRepositoryInterface::class => ChannelProductRepository::class,
            ProductAuthorRepositoryInterface::class => ProductAuthorRepository::class,
        ];

        foreach ($bindings as $abstract => $concrete) {
            $this->app->singleton($abstract, fn (Application $app) => new $concrete($db($app), $prefix($app)));
        }
    }

    private function registerAiServices(): void
    {
        $this->app->singleton(GroqClient::class, fn (Application $app): GroqClient => new GroqClient($app));
        $this->app->singleton(GroqClientInterface::class, fn (Application $app): GroqClientInterface => $this->resolve($app, GroqClient::class));
        $this->app->singleton(AiAuditService::class, function (Application $app): AiAuditService {
            return new AiAuditService(
                $this->resolve($app, GroqClientInterface::class),
                $this->resolve($app, ProductMasterRepositoryInterface::class),
                $this->resolve($app, ProductVariantRepositoryInterface::class),
                $this->resolve($app, ProductVariantOptionRepositoryInterface::class),
                $this->resolve($app, ChannelProductRepositoryInterface::class),
                $this->resolve($app, ProductAuthorRepositoryInterface::class),
            );
        });
    }

    private function headlessBusinessId(Application $app): string
    {
        return (string) ($app->config('book-catalog.headless.business_id', ''));
    }

    private function resolve(Application $app, string $abstract): object
    {
        $instance = $app->make($abstract);
        if (!$instance instanceof $abstract) {
            throw new \RuntimeException(sprintf('%s is not bound in the container.', $abstract));
        }
        return $instance;
    }

    private function resolveDatabase(Application $app): DatabaseInterface
    {
        $db = $app->make(DatabaseInterface::class);
        if (!$db instanceof DatabaseInterface) {
            throw new \RuntimeException('DatabaseInterface is not bound in the container.');
        }
        return $db;
    }
}