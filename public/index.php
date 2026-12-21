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

$router = new Router();
require dirname(__DIR__) . '/routes/web.php';
$router->dispatch($_SERVER['REQUEST_METHOD'], $path);
