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
use App\Http\Controllers\Admin\MediaLibraryController;
use App\Http\Controllers\Api\InventoryController;
use PrestoWorld\Modules\BookPress\Controllers\Http\ChannelPublishController;

/** @var RouterInterface $router */

$router->get('/api/admin/initial-state', [\App\Http\Controllers\Admin\SpaController::class, 'initialState']);
$router->get('/api/admin/menu', [\App\Http\Controllers\Admin\SpaController::class, 'menu']);
$router->get('/api/admin/dashboard/widgets', [\App\Http\Controllers\Admin\SpaController::class, 'dashboardWidgets']);
$router->get('/api/admin/dashboard/data-links', [\App\Http\Controllers\Admin\DataLinksController::class, 'index']);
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
$router->post('/api/admin/plugins/refresh', [PluginsController::class, 'refresh']);
$router->post('/api/admin/plugins/security-scan', [PluginsController::class, 'securityScan']);
$router->get('/api/admin/themes', [ThemesController::class, 'themes']);
$router->get('/api/admin/themes/available', [ThemesController::class, 'available']);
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

// Media Library (bảng {prefix}media + public URL cho agents)
$router->get('/api/admin/media-library', [MediaLibraryController::class, 'index']);
$router->get('/api/admin/media-library/stats', [MediaLibraryController::class, 'stats']);
$router->post('/api/admin/media-library/upload', [MediaLibraryController::class, 'upload']);
$router->post('/api/admin/media-library/{id}', [MediaLibraryController::class, 'update']);
$router->delete('/api/admin/media-library/{id}', [MediaLibraryController::class, 'delete']);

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

// POS auth (user login + bookpress scoping) for desktop POS app
$router->post('/api/pos/login', [\App\Http\Controllers\Api\PosAuthController::class, 'login']);
$router->get('/api/pos/me', [\App\Http\Controllers\Api\PosAuthController::class, 'me']);
$router->get('/api/pos/bookpress', [\App\Http\Controllers\Api\PosAuthController::class, 'bookpress']);

// Setup routes (accessible before installation)
$router->get('/api/setup/check-installed', [\App\Http\Controllers\Api\SetupController::class, 'checkInstalled']);
$router->get('/api/setup/env', [\App\Http\Controllers\Api\SetupController::class, 'env']);
$router->post('/api/setup/test-db', [\App\Http\Controllers\Api\SetupController::class, 'testDb']);
$router->get('/api/setup/themes', [\App\Http\Controllers\Api\SetupController::class, 'themes']);
$router->get('/api/setup/modules', [\App\Http\Controllers\Api\SetupController::class, 'modules']);

// Public Inventory API — real-time stock query for connected channels
$router->get('/api/inventory/stock/{variantExternalId}', [InventoryController::class, 'handle']);
$router->get('/api/inventory/stock', [InventoryController::class, 'handle']);

// BookPress channel publish — Tuyco integration (1 specific Bookpress site).
//   GET  /bookpress/api/{siteId}/channel/pending?platform=oreka
//   POST /bookpress/api/{siteId}/channel/published
$router->get('/bookpress/api/{siteId}/channel/pending', [ChannelPublishController::class, 'handle']);
$router->post('/bookpress/api/{siteId}/channel/published', [ChannelPublishController::class, 'handle']);

// Pomodoro Timer (personalized for authenticated users)
$router->get('/api/pomodoro', [\PrestoWorld\Modules\SocialFeed\Http\Controllers\Api\PomodoroController::class, 'handle']);
$router->post('/api/pomodoro', [\PrestoWorld\Modules\SocialFeed\Http\Controllers\Api\PomodoroController::class, 'handle']);
$router->put('/api/pomodoro', [\PrestoWorld\Modules\SocialFeed\Http\Controllers\Api\PomodoroController::class, 'handle']);
$router->post('/api/pomodoro/session/complete', [\PrestoWorld\Modules\SocialFeed\Http\Controllers\Api\PomodoroController::class, 'handle']);
$router->post('/api/pomodoro/reset-today', [\PrestoWorld\Modules\SocialFeed\Http\Controllers\Api\PomodoroController::class, 'handle']);
// GraphQL endpoint — SSR/CSR data for BookOwl frontend
$router->post('/graphql', function ($request) {
    $controller = app()->make(\PrestoWorld\Modules\GraphQL\Http\GraphQLController::class);
    return $controller->handle($request);
});
// Community feed for the CSR infinite scroll: posts with "Sách Mới & Nổi
// Bật" book blocks interleaved after every 4th post (same cadence as SSR).
// postCount = raw posts in this page — the client advances its offset by
// that, blocks do not affect pagination.
$router->get('/api/feed', function ($request) {
    $provider = app()->make(\App\Services\Frontend\FeedDataProvider::class);

    $limit = (int) $request->query('limit', 10);
    $offset = (int) $request->query('offset', 0);

    // feed=following restricts the feed to users the reader follows.
    // author={id} restricts it to one author's posts (author profile page)
    // and takes precedence over the global book-block interleave.
    $feed = (string) $request->query('feed', 'all');
    $authorId = (string) $request->query('author', '');
    $authorId = $authorId !== '' ? $authorId : null;
    $followingIds = ($authorId === null && $feed === 'following') ? $provider->currentFollowingIds() : null;

    $items = $provider->feedWithBlocks($limit, $offset, $followingIds, $authorId);

    $postCount = 0;
    foreach ($items as $item) {
        if (($item['type'] ?? '') !== 'books_block') {
            $postCount++;
        }
    }

    return \Witals\Framework\Http\Response::json([
        'posts' => $items,
        'postCount' => $postCount,
    ]);
});
// Create a community post (CSR composer → bow_social_posts).
$router->post('/api/feed/posts', [\App\Http\Controllers\Api\FeedPostController::class, 'store']);
// Toggle following an author (author profile header button).
$router->post('/api/follow/{authorId::[A-Za-z0-9_\-]+}', [\App\Http\Controllers\Api\FollowController::class, 'toggle']);
$router->get('/api/admin/context/types', [\App\Http\Controllers\ContextApiController::class, 'types']);
$router->get('/api/admin/context/blocks', [\App\Http\Controllers\ContextApiController::class, 'blocks']);
$router->get('/api/admin/context/layout/{contextType::[a-z0-9\-]+}', [\App\Http\Controllers\ContextApiController::class, 'getLayout']);
$router->post('/api/admin/context/layout/{contextType::[a-z0-9\-]+}', [\App\Http\Controllers\ContextApiController::class, 'saveLayout']);
$router->post('/api/admin/context/render/{contextType::[a-z0-9\-]+}', [\App\Http\Controllers\ContextApiController::class, 'render']);
