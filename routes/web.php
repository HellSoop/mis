<?php

use App\Controllers\GuideController;
use App\Controllers\HomeController;

$router->get('/', [new HomeController(), 'index']);
$router->get('/guide', [new GuideController(), 'index']);
$router->get('/demo/', static function (): void {
    header('Location: /');
});
