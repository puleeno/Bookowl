<?php

declare(strict_types=1);

use Bookowl\Demo\Controllers\HomeController;
use Bookowl\Demo\Http\Request;
use Bookowl\Demo\Http\Response;
use Bookowl\Demo\Http\Router;
use Bookowl\Demo\Http\View;

require __DIR__ . '/../bootstrap/autoload.php';

$view = new View(__DIR__ . '/../resources/views');
$router = new Router();

$router->get('/', static function () use ($view): Response {
    return (new HomeController($view))->index();
});

$router->get('/home', static function () use ($view): Response {
    return (new HomeController($view))->index();
});

$request = Request::capture();
$match = $router->match($request->method, $request->path);

if ($match === null) {
    return Response::html($view->render('layouts.app', [
        'title' => 'Không tìm thấy',
        'slot' => '<main class="mx-auto max-w-3xl px-4 py-16"><h1 class="text-2xl font-semibold">404 - Không tìm thấy</h1></main>',
    ]))->withStatus(404)->withSecurityHeaders();
}

$handler = $match['handler'];
$resp = $handler($match['params'] ?? []);

if ($resp instanceof Response) {
    $resp->send();
    exit;
}

echo (string)$resp;
