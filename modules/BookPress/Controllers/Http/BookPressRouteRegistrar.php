<?php

declare(strict_types=1);

namespace PrestoWorld\Modules\BookPress\Controllers\Http;

use App\Http\Routing\Contracts\RouteRegistryInterface;
use Witals\Framework\Application;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

final class BookPressRouteRegistrar{
    public function __construct(
        private Application $app,
        private RouteRegistryInterface $registry,
    ) {}

    public function register(): void
    {
        $this->registerSubsiteRoutes();
        $this->registerAssetRoutes();

    }

    private function registerSubsiteRoutes(): void
    {
        $this->registry->addRoute(
            'GET',
            '/bookpress/{siteId}',
            [SubsiteController::class, 'handle'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        $this->registry->addRoute(
            'GET',
            '/bookpress/{siteId}/{pageType}',
            [SubsiteController::class, 'handle'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        $this->registry->addRoute(
            'GET',
            '/bookpress/{siteId}/{pageType}/{slug}',
            [SubsiteController::class, 'handle'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        // Fallback route: any unmatched sub‑site URL is handled by SubsiteController for ContextLoader rendering
        $this->registry->addRoute(
            'GET',
            '/bookpress/{siteId}/{path:.*}',
            [SubsiteController::class, 'handle'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );


    }

    private function registerAssetRoutes(): void
    {
        // Vite build output: /assets/modules/BookPress/ -> public/assets/modules/BookPress/
        $this->registry->addRoute(
            'GET',
            '/assets/modules/BookPress/{path}',
            [$this, 'serveAsset'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );

        // Legacy /bookpress/assets/ for backward compatibility (serves from module public/)
        $this->registry->addRoute(
            'GET',
            '/bookpress/assets/{path}',
            [$this, 'serveAsset'],
            RouteRegistryInterface::PRIORITY_MODULE,
        );
    }

public function serveAsset(Request $request, string $path): Response
    {
        // Vite build: /assets/modules/BookPress/... -> public/assets/modules/BookPress/...
        if (str_starts_with($request->path(), '/assets/modules/BookPress/')) {
            $assetPath = base_path('public/assets/modules/BookPress/' . $path);
        } else {
            // Legacy: /bookpress/assets/... -> modules/BookPress/public/...
            $assetPath = __DIR__ . '/../../public/' . $path;
        }

        if (!is_file($assetPath)) {
            return Response::json(['error' => 'Asset not found'], 404);
        }

        $content = file_get_contents($assetPath);
        if ($content === false) {
            return Response::json(['error' => 'Asset not readable'], 500);
        }

        $mimeType = $this->mimeType($path);

        return Response::html($content, 200, ['Content-Type' => $mimeType]);
    }

    private function mimeType(string $path): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        $types = [
            'css' => 'text/css',
            'js' => 'application/javascript',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
        ];

        return $types[$ext] ?? 'application/octet-stream';

    }
}
