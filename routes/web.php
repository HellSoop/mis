<?php

use App\Controllers\GuideController;
use App\Controllers\NotificationController;
use App\Controllers\HomeController;
use App\Controllers\ProfileController;
use App\Controllers\StatisticsController;

$router->get('/', [new HomeController(), 'index']);
$router->get('/guide', [new GuideController(), 'index']);
$router->get('/profile', [new ProfileController(), 'index']);
$router->get('/statistics', [new StatisticsController(), 'index']);
$router->get('/notifications', [new NotificationController(), 'index']);
$router->get('/demo/', static function (): void {
    header('Location: /');
});
