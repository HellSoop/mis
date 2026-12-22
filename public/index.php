<?php

declare(strict_types=1);

use App\Core\Router;

$path = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
if (PHP_SAPI === 'cli-server' && str_starts_with($path, '/assets/')) {
    $file = realpath(__DIR__ . rawurldecode($path));
    if ($file && str_starts_with($file, __DIR__ . '/assets/') && is_file($file)) {
        return false;
    }
}

require dirname(__DIR__) . '/bootstrap.php';

header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !\App\Core\Csrf::valid()) {
    http_response_code(403);
    exit('Форма устарела. Обновите страницу.');
}
\App\Core\Session::resume();
if (!\App\Core\Session::$donor && in_array($path, ['/profile','/statistics','/notifications','/activity','/logout'], true)) {
    if ($path === '/activity') http_response_code(401);
    else header('Location: /login', true, 303);
    exit;
}
$router = new Router();
require dirname(__DIR__) . '/routes/web.php';
$router->dispatch($_SERVER['REQUEST_METHOD'], $path);
