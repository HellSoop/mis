<?php

use App\Controllers\HomeController;

$router->get('/', [new HomeController(), 'index']);
$router->get('/demo/', static function (): void {
    header('Location: /');
});
