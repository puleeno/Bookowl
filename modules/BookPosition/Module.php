<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPosition;

use App\Http\Routing\Contracts\RouteRegistryInterface;
use Cycle\Database\DatabaseInterface;
use PrestoWorld\Modules\BookPosition\Contracts\BookCopyRepositoryInterface;
use PrestoWorld\Modules\BookPosition\Contracts\PositionRepositoryInterface;
use PrestoWorld\Modules\BookPosition\Contracts\TitleRepositoryInterface;
use PrestoWorld\Modules\BookPosition\Controllers\Http\BookPositionController;
use PrestoWorld\Modules\BookPosition\Storage\BookPosition\BookCopyRepository;
use PrestoWorld\Modules\BookPosition\Storage\BookPosition\PositionRepository;
use PrestoWorld\Modules\BookPosition\Storage\BookPosition\TitleRepository;
use Witals\Framework\Application;
use Witals\Framework\Module\Module as WitalsModule;

class Module extends WitalsModule
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        protected Application $app,
        protected string $path = '',
        protected array $metadata = [],
    ) {
        if ($metadata === []) {
            $metadata = ['name' => 'book-position'];
        }

        parent::__construct($app, $path, $metadata);
    }

    public function register(): void
    {
        $prefix = fn (): string => (string) ($this->app->config('book-position.table_prefix', 'bp_') ?: 'bp_');
        $db = fn (): DatabaseInterface => $this->resolveDatabase($this->app);

        $this->app->singleton(PositionRepositoryInterface::class, fn () => new PositionRepository($db(), $prefix()));
        $this->app->singleton(TitleRepositoryInterface::class, fn () => new TitleRepository($db(), $prefix()));
        $this->app->singleton(BookCopyRepositoryInterface::class, fn () => new BookCopyRepository($db(), $prefix()));
    }

    public function boot(): void
    {
        $this->registerRoutes();
    }

    public function getName(): string
    {
        return 'BookPosition';
    }

    /**
     * Admin CRUD đặt sách trong kho — prefix /api/admin nên được
     * AdminAuthMiddleware bảo vệ (path-only).
     */
    private function registerRoutes(): void
    {
        $cachePath = $this->app->storagePath('framework/cache/routes.php');
        if (is_file($cachePath)) {
            @unlink($cachePath);
        }

        $registry = $this->app->make(RouteRegistryInterface::class);
        assert($registry instanceof RouteRegistryInterface);
        $base = '/api/admin/book-position';

        $routes = [
            // --- Positions (ô kệ) ---
            ['method' => 'GET', 'path' => "{$base}/positions", 'action' => [BookPositionController::class, 'positions']],
            ['method' => 'POST', 'path' => "{$base}/positions", 'action' => [BookPositionController::class, 'savePosition']],
            ['method' => 'GET', 'path' => "{$base}/positions/{code}", 'action' => [BookPositionController::class, 'getPosition']],
            ['method' => 'PUT', 'path' => "{$base}/positions/{code}", 'action' => [BookPositionController::class, 'savePosition']],
            ['method' => 'DELETE', 'path' => "{$base}/positions/{code}", 'action' => [BookPositionController::class, 'deletePosition']],

            // --- Titles (đầu sách: tên + tác giả + NXB + năm) ---
            ['method' => 'GET', 'path' => "{$base}/titles", 'action' => [BookPositionController::class, 'titles']],
            ['method' => 'POST', 'path' => "{$base}/titles", 'action' => [BookPositionController::class, 'saveTitle']],
            ['method' => 'GET', 'path' => "{$base}/titles/{id}", 'action' => [BookPositionController::class, 'getTitle']],
            ['method' => 'PUT', 'path' => "{$base}/titles/{id}", 'action' => [BookPositionController::class, 'saveTitle']],
            ['method' => 'DELETE', 'path' => "{$base}/titles/{id}", 'action' => [BookPositionController::class, 'deleteTitle']],
            ['method' => 'GET', 'path' => "{$base}/titles/by-key", 'action' => [BookPositionController::class, 'titleByKey']],

            // --- Book copies (quyển sách/lô sách) ---
            ['method' => 'GET', 'path' => "{$base}/copies", 'action' => [BookPositionController::class, 'copies']],
            ['method' => 'POST', 'path' => "{$base}/copies", 'action' => [BookPositionController::class, 'saveCopy']],
            ['method' => 'GET', 'path' => "{$base}/copies/{id}", 'action' => [BookPositionController::class, 'getCopy']],
            ['method' => 'PUT', 'path' => "{$base}/copies/{id}", 'action' => [BookPositionController::class, 'saveCopy']],
            ['method' => 'DELETE', 'path' => "{$base}/copies/{id}", 'action' => [BookPositionController::class, 'deleteCopy']],

            // --- Quyển sách tại một ô ---
            ['method' => 'GET', 'path' => "{$base}/positions/{code}/copies", 'action' => [BookPositionController::class, 'copiesByPosition']],
        ];

        $registry->addRoutes($routes, RouteRegistryInterface::PRIORITY_MODULE);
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
