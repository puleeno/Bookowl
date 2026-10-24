<?php

declare(strict_types=1);

use App\Http\Routing\Contracts\RouterInterface;
use App\Http\Controllers\Admin\PostsController;
use App\Http\Controllers\Admin\PluginsController;
use App\Http\Controllers\Admin\ThemesController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DatabaseHealthController;
use App\Http\Controllers\Admin\UsersController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Api\InventoryController;

/** @var RouterInterface $router */

$router->get('/api/admin/initial-state', [\App\Http\Controllers\Admin\SpaController::class, 'initialState']);
$router->get('/api/admin/menu', [\App\Http\Controllers\Admin\SpaController::class, 'menu']);
$router->get('/api/admin/dashboard/widgets', [\App\Http\Controllers\Admin\SpaController::class, 'dashboardWidgets']);
$router->get('/api/admin/screens/{screenId}', [\App\Http\Controllers\Admin\SpaController::class, 'screenData']);
$router->get('/api/admin/dashboard/screens', [\App\Http\Controllers\Admin\SpaController::class, 'dashboardScreens']);

$router->get('/api/admin/posts', [PostsController::class, 'posts']);
$router->get('/api/admin/posts/{id}', [PostsController::class, 'getPost']);
$router->post('/api/admin/posts', [PostsController::class, 'createPostApi']);
$router->put('/api/admin/posts/{id}', [PostsController::class, 'updatePostApi']);
$router->get('/api/admin/categories', [PostsController::class, 'categories']);
$router->get('/api/admin/tags', [PostsController::class, 'tags']);
$router->get('/api/admin/plugins', [PluginsController::class, 'plugins']);
$router->get('/api/admin/plugins/browse', [PluginsController::class, 'browse']);
$router->post('/api/admin/plugins/install', [PluginsController::class, 'install']);
$router->post('/api/admin/plugins/toggle', [PluginsController::class, 'toggle']);
$router->post('/api/admin/plugins/update', [PluginsController::class, 'update']);
$router->get('/api/admin/themes', [ThemesController::class, 'themes']);
$router->post('/api/admin/themes/activate', [ThemesController::class, 'activateTheme']);
$router->get('/api/admin/stats', [DashboardController::class, 'stats']);
$router->get('/api/admin/activities', [DashboardController::class, 'activities']);
$router->get('/api/admin/database/health', [DatabaseHealthController::class, 'health']);
$router->get('/api/admin/database/tables', [DatabaseHealthController::class, 'tables']);

// Cache manager (dashboard screen "cache")
$router->get('/api/admin/cache/stats', [\App\Http\Controllers\Admin\CacheAdminController::class, 'stats']);
$router->post('/api/admin/cache/purge', [\App\Http\Controllers\Admin\CacheAdminController::class, 'purge']);
$router->post('/api/admin/cache/settings', [\App\Http\Controllers\Admin\CacheAdminController::class, 'settings']);
$router->get('/api/admin/users', [UsersController::class, 'users']);
$router->get('/api/admin/media', [MediaController::class, 'media']);
$router->post('/api/admin/media/upload', [MediaController::class, 'uploadMedia']);
$router->post('/api/admin/media/{id}/offload', [MediaController::class, 'offloadMedia']);

// Settings routes
$router->get("/api/admin/settings/general", [\App\Http\Controllers\Admin\SettingsController::class, "getGeneral"]);
$router->get("/api/admin/settings/writing", [\App\Http\Controllers\Admin\SettingsController::class, "getWriting"]);
$router->get("/api/admin/settings/reading", [\App\Http\Controllers\Admin\SettingsController::class, "getReading"]);
$router->get("/api/admin/settings/discussion", [\App\Http\Controllers\Admin\SettingsController::class, "getDiscussion"]);
$router->get("/api/admin/settings/media", [\App\Http\Controllers\Admin\SettingsController::class, "getMedia"]);
$router->get("/api/admin/settings/permalink", [\App\Http\Controllers\Admin\SettingsController::class, "getPermalink"]);
$router->get("/api/admin/settings/privacy", [\App\Http\Controllers\Admin\SettingsController::class, "getPrivacy"]);
$router->post("/api/admin/settings/general", [\App\Http\Controllers\Admin\SettingsController::class, "saveGeneral"]);
$router->post("/api/admin/settings/writing", [\App\Http\Controllers\Admin\SettingsController::class, "saveWriting"]);
$router->post("/api/admin/settings/reading", [\App\Http\Controllers\Admin\SettingsController::class, "saveReading"]);
$router->post("/api/admin/settings/discussion", [\App\Http\Controllers\Admin\SettingsController::class, "saveDiscussion"]);
$router->post("/api/admin/settings/media", [\App\Http\Controllers\Admin\SettingsController::class, "saveMedia"]);
$router->post("/api/admin/settings/permalink", [\App\Http\Controllers\Admin\SettingsController::class, "savePermalink"]);
$router->post("/api/admin/settings/privacy", [\App\Http\Controllers\Admin\SettingsController::class, "savePrivacy"]);

// Setup routes (accessible before installation)
$router->post('/api/setup/install', [\App\Http\Controllers\Api\SetupController::class, 'install']);

// Setup routes (accessible before installation)
$router->get('/api/setup/check-installed', [\App\Http\Controllers\Api\SetupController::class, 'checkInstalled']);
$router->get('/api/setup/env', [\App\Http\Controllers\Api\SetupController::class, 'env']);
$router->post('/api/setup/test-db', [\App\Http\Controllers\Api\SetupController::class, 'testDb']);
$router->get('/api/setup/themes', [\App\Http\Controllers\Api\SetupController::class, 'themes']);
$router->get('/api/setup/modules', [\App\Http\Controllers\Api\SetupController::class, 'modules']);

// Public Inventory API — real-time stock query for connected channels
$router->get('/api/inventory/stock/{variantExternalId}', [InventoryController::class, 'handle']);
$router->get('/api/inventory/stock', [InventoryController::class, 'handle']);

// Context Editor data API — /api/admin/context/* (Site Editor standalone page)
$router->get('/api/admin/context/types', [\App\Http\Controllers\ContextApiController::class, 'types']);
$router->get('/api/admin/context/blocks', [\App\Http\Controllers\ContextApiController::class, 'blocks']);
$router->get('/api/admin/context/layout/{contextType::[a-z0-9\-]+}', [\App\Http\Controllers\ContextApiController::class, 'getLayout']);
$router->post('/api/admin/context/layout/{contextType::[a-z0-9\-]+}', [\App\Http\Controllers\ContextApiController::class, 'saveLayout']);

// GraphQL endpoint — SSR/CSR data for BookOwl frontend
$router->post('/graphql', function ($request) {
    // Ensure FeedProvider is registered in the GraphQL schema
    \PrestoWorld\Modules\GraphQL\Providers\ProviderRegistry::register(
        \PrestoWorld\Modules\GraphQL\Providers\FeedProvider::class
    );

    $factory = new \Nyholm\Psr7\Factory\Psr17Factory();
    $body = $request->body() ?? '';
    $parsed = json_decode($body, true) ?? [];

    $psr7Request = $factory->createServerRequest('POST', 'http://localhost/graphql');
    $psr7Request = $psr7Request->withHeader('Content-Type', 'application/json');
    $psr7Request = $psr7Request->withParsedBody($parsed);
    $psr7Request = $psr7Request->withBody($factory->createStream($body));

    $controller = $this->app->make(\PrestoWorld\Modules\GraphQL\Http\GraphQLController::class);
    $psr7Response = $controller->handle($psr7Request);

    $responseBody = (string) $psr7Response->getBody();
    $status = $psr7Response->getStatusCode();
    $headers = [];
    foreach ($psr7Response->getHeaders() as $name => $values) {
        $headers[$name] = implode(', ', $values);
    }

    return new \Witals\Framework\Http\Response($responseBody, $status, $headers);
});
$router->post('/api/admin/context/render/{contextType::[a-z0-9\-]+}', [\App\Http\Controllers\ContextApiController::class, 'render']);
