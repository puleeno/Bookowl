<?php

declare(strict_types=1);

use Witals\Framework\Http\Response;

/* TEST ROUTE */
$router->get('/test', function () {
    return Response::html('test');
});

// Auth
$router->get('/login', [App\Http\Controllers\AuthController::class, 'showLogin']);
$router->post('/login', [App\Http\Controllers\AuthController::class, 'handleLogin']);
$router->get('/logout', [App\Http\Controllers\AuthController::class, 'handleLogout']);

// SSO for cross-domain BookPress sites
$router->get('/sso/init', [App\Http\Controllers\AuthController::class, 'ssoInit']);
$router->get('/sso/callback', [App\Http\Controllers\AuthController::class, 'ssoCallback']);

// Admin SPA entry — dynamic routes: /dashboard, /dashboard/{screen}
$router->get('/dashboard/{screen?::[a-z0-9\-]+}', [\App\Http\Controllers\Admin\SpaController::class, 'dashboard']);

// Deep link to a single record inside a screen (e.g. /dashboard/products/{id})
$router->get('/dashboard/{screen::[a-z0-9\-]+}/{id::[A-Za-z0-9_\-]+}', [\App\Http\Controllers\Admin\SpaController::class, 'dashboardRecord']);

// Context Editor — standalone Site Editor (không qua admin SPA)
$router->get('/site-editor', [\App\Http\Controllers\SiteEditorController::class, 'show']);
$router->get('/site-editor/{contextType::[a-z0-9\-]+}', [\App\Http\Controllers\SiteEditorController::class, 'show']);
$router->get('/site-editor/assets/{path::.*}', [\App\Http\Controllers\SiteEditorController::class, 'asset']);

// Static content files (theme/plugin assets) — extension whitelist only,
// Static content files (theme/plugin assets) - extension whitelist only,
// PHP sources are never exposed or executed (see ContentFileController).
$router->get('/content/{path::.+}', [\App\Http\Controllers\ContentFileController::class, 'serve']);

// Installation routes (check if installed before serving)
$router->get('/install', [App\Http\Controllers\InstallController::class, 'show']);
$router->get('/install/', [App\Http\Controllers\InstallController::class, 'show']);
$router->get('/install/{any}', [App\Http\Controllers\InstallController::class, 'asset']);

// Frontend — Status detail
$router->get('/status/{id::[A-Za-z0-9_\-]+}', [\App\Http\Controllers\StatusController::class, 'show']);

// Frontend — Author profile
$router->get('/author/{id::[A-Za-z0-9_\-]+}', [\App\Http\Controllers\AuthorController::class, 'show']);

// Frontend — Book (master product) detail, e.g. /books/de-kiem-tra-hoc-ki-1.
// The slug is left unconstrained (default [^/]+): legacy URLs may still carry
// diacritics, which the controller normalizes and 301-redirects to the
// canonical ASCII slug.
$router->get('/books/{slug}', [\App\Http\Controllers\BookController::class, 'show']);

// Frontend — Category browse (BISAC), e.g. /the-loai/toan-hoc.
$router->get('/the-loai/{slug}', [\App\Http\Controllers\CategoryController::class, 'show']);

// Frontend — Orders listing. Reads bow_orders directly; falls back to demo
// orders while the table is empty (see OrderDataProvider::demoOrders).
$router->get('/orders', [\App\Http\Controllers\OrderController::class, 'index']);

// Frontend — Cart (Giỏ hàng). One cart per reader (user id) or guest (session).
// Mutations are plain form POSTs that redirect back to /gio-hang.
$router->get('/gio-hang', [\App\Http\Controllers\CartController::class, 'index']);
$router->post('/gio-hang/add', [\App\Http\Controllers\CartController::class, 'add']);
$router->post('/gio-hang/update', [\App\Http\Controllers\CartController::class, 'update']);
$router->post('/gio-hang/remove', [\App\Http\Controllers\CartController::class, 'remove']);
// Frontend — Checkout: cart → bow_orders (status pending, source website).
$router->get('/gio-hang/checkout', [\App\Http\Controllers\CheckoutController::class, 'show']);
$router->post('/gio-hang/checkout', [\App\Http\Controllers\CheckoutController::class, 'place']);

// Public pass-feed — shuffled, de-duplicated list of books listed for resell.
$router->get('/feed/passing', [\App\Http\Controllers\FeedController::class, 'passing']);

// Frontend — Bookshelf (Tủ sách của tôi). Shelf derived ONLY from successfully
// purchased orders (confirmed → delivered, no demo); per-book rating + desired
// pass price live in bow_user_books, permanent ownership tokens (minted by the
// book-tokens daemon) gate passing — see migrations 2026_11_20_000001,
// 2026_11_21_000001 (pass_price) and 2026_11_21_000002 (book_tokens).
$router->get('/bookshelf', [\App\Http\Controllers\BookshelfController::class, 'index']);
$router->post('/bookshelf/rate', [\App\Http\Controllers\BookshelfController::class, 'rate']);
$router->post('/bookshelf/pass', [\App\Http\Controllers\BookshelfController::class, 'pass']);

// Frontend — Collections (Bộ sưu tập). Every reader has many collections but
// exactly one protected default ("Yêu thích") that can neither be renamed nor
// deleted; collections hold the reader's own shelf books.
$router->get('/collections', [\App\Http\Controllers\CollectionController::class, 'index']);
$router->post('/collections/create', [\App\Http\Controllers\CollectionController::class, 'create']);
$router->post('/collections/rename', [\App\Http\Controllers\CollectionController::class, 'rename']);
$router->post('/collections/delete', [\App\Http\Controllers\CollectionController::class, 'delete']);
$router->post('/collections/item/add', [\App\Http\Controllers\CollectionController::class, 'addItem']);
$router->post('/collections/item/remove', [\App\Http\Controllers\CollectionController::class, 'removeItem']);

// Frontend — Messages (Tin nhắn cá nhân). Simple buyer-to-seller / friend chat.
// Multi-channel order chat lives at /bookpress/{siteId}/dashboard/messages.
$router->get('/messages', [\App\Http\Controllers\MessagesController::class, 'index']);
$router->get('/messages/{conversationId}', [\App\Http\Controllers\MessagesController::class, 'show']);

// Routes are dynamically injected by modules and service providers.

// Agents API
$router->get('/api/agents/overview', [App\Http\Controllers\Api\AgentsController::class, 'overview']);
$router->get('/api/agents/hosting', [App\Http\Controllers\Api\AgentsController::class, 'listHosting']);
$router->post('/api/agents/hosting/provision', [App\Http\Controllers\Api\AgentsController::class, 'provisionHosting']);
$router->get('/api/agents/crawlers', [App\Http\Controllers\Api\AgentsController::class, 'listCrawlers']);
$router->get('/api/agents/bloggers', [App\Http\Controllers\Api\AgentsController::class, 'listBloggers']);
$router->get('/api/agents/backups', [App\Http\Controllers\Api\AgentsController::class, 'listBackups']);
$router->post('/api/agents/backups/start', [App\Http\Controllers\Api\AgentsController::class, 'startBackup']);
$router->get('/api/agents/system', [App\Http\Controllers\Api\AgentsController::class, 'systemStatus']);
$router->get('/api/agents/resources', [App\Http\Controllers\Api\AgentsController::class, 'listResources']);
$router->get('/api/agents/apps', [App\Http\Controllers\Api\AgentsController::class, 'listApps']);
$router->get('/api/agents/services', [App\Http\Controllers\Api\AgentsController::class, 'listServices']);
$router->get('/api/agents/processes', [App\Http\Controllers\Api\AgentsController::class, 'listProcesses']);
$router->get('/api/agents/cron', [App\Http\Controllers\Api\AgentsController::class, 'listCron']);
$router->get('/api/agents/logs', [App\Http\Controllers\Api\AgentsController::class, 'listLogs']);
