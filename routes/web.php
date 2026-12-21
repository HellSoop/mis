<?php

use App\Controllers\GuideController;
use App\Controllers\HomeController;
use App\Controllers\ProfileController;

$router->get('/', [new HomeController(), 'index']);
$router->get('/guide', [new GuideController(), 'index']);
$router->get('/profile', [new ProfileController(), 'index']);
$router->get('/demo/', static function (): void {
    header('Location: /');
});
