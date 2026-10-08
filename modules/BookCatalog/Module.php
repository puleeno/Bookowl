<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookCatalog\Storage;

use Cycle\Database\DatabaseInterface;
use Cycle\Database\Schema\AbstractTable;
use PrestoWorld\Modules\BookCatalog\Contracts\ProductMasterRepositoryInterface;
use PrestoWorld\Modules\BookCatalog\Contracts\ProductVariantRepositoryInterface;
use PrestoWorld\Modules\BookCatalog\Contracts\ProductVariantOptionRepositoryInterface;
use PrestoWorld\Modules\BookCatalog\Contracts\ChannelProductRepositoryInterface;
use PrestoWorld\Modules\BookCatalog\Storage\BookCatalog\ProductMasterRepository;
use PrestoWorld\Modules\BookCatalog\Storage\BookCatalog\ProductVariantRepository;
use PrestoWorld\Modules\BookCatalog\Storage\BookCatalog\ProductVariantOptionRepository;
use PrestoWorld\Modules\BookCatalog\Storage\BookCatalog\ChannelProductRepository;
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

    public function register(): void { $this->bindRepositories(); }
    public function boot(): void {}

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
        ];

        foreach ($bindings as $abstract => $concrete) {
            $this->app->singleton($abstract, fn (Application $app) => new $concrete($db($app), $prefix($app)));
        }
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