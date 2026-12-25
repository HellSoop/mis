<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Core\{Config, Router, Session, View};
use App\Repositories\{DonorRepository, SessionRepository};
use App\Services\AuthService;
use App\Validators\AuthValidator;

$path = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
if (PHP_SAPI === 'cli-server' && str_starts_with($path, '/assets/')) {
    $file = realpath(__DIR__ . rawurldecode($path));
    if ($file && str_starts_with($file, __DIR__ . '/assets/') && is_file($file)) {
        return false;
    }
}

header('Cache-Control: no-store');
ini_set('display_errors', '0');
ini_set('zend.exception_ignore_args', '1');
$debug = false;
ob_start();
try {
    require dirname(__DIR__) . '/bootstrap.php';
    $debug = Config::app()['debug'];
    $config = Config::auth();
    $session = new Session(new SessionRepository($config));
    $view = new View($session);
    $auth = new AuthController(
        $view,
        new AuthService(new DonorRepository(), $session, $config),
        new AuthValidator($config['password_max_bytes'])
    );
    $router = new Router($session, $view);
    require dirname(__DIR__) . '/routes/web.php';
    $router->dispatch($_SERVER['REQUEST_METHOD'], $path);
    ob_end_flush();
} catch (Throwable $error) {
    ob_end_clean();
    error_log((string) $error);
    header_remove('Location');
    http_response_code(500);
    header('Content-Type: text/html; charset=UTF-8');
    require dirname(__DIR__) . '/views/errors/500.php';
}
