<?php

use App\Controllers\{GuideController, HomeController, NotificationController, StatisticsController};
use App\Core\Router;

$home = new HomeController($view, $session, $statistics);
$router->get('/', [$home, 'index'], Router::PUBLIC, activity: true);
$router->get('/demo/', [$home, 'redirect'], Router::PUBLIC);
$router->get('/guide', [new GuideController($view), 'index'], Router::PUBLIC, activity: true);
$router->get('/profile', [$profile, 'index'], Router::DONOR, activity: true);
$router->post('/profile', [$profile, 'update'], Router::DONOR_API, activity: true);
$router->post('/profile/email', [$profile, 'changeEmail'], Router::DONOR_API, activity: true);
$router->post('/profile/password', [$profile, 'changePassword'], Router::DONOR_API, activity: true);
$router->post('/profile/delete', [$profile, 'delete'], Router::DONOR_API, activity: true);
$router->post('/profile/guide', [$profile, 'updateGuideMode'], Router::DONOR_API, activity: true);
$router->get('/statistics', [new StatisticsController($view, $session, $statistics), 'index'], Router::DONOR, activity: true);
$router->get('/notifications', [new NotificationController($view), 'index'], Router::DONOR, activity: true);

$router->get('/register', [$auth, 'showRegistration'], Router::GUEST);
$router->post('/register', [$auth, 'register'], Router::GUEST);
$router->get('/login', [$auth, 'showLogin'], Router::GUEST);
$router->post('/login', [$auth, 'login'], Router::GUEST);
$router->post('/logout', [$auth, 'logout'], Router::DONOR);
$router->post('/activity', [$auth, 'sessionStatus'], Router::DONOR_API, activity: true);
$router->get('/session', [$auth, 'sessionStatus'], Router::DONOR_API);
