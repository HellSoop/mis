<?php

use App\Controllers\{GuideController, HomeController, NotificationController, StatisticsController};
use App\Core\Router;
use App\Validators\NotificationValidator;

$home = new HomeController($view, $session, $statistics, $appointments, $guide);
$router->get('/appointments/slots', [$booking, 'slots'], Router::DONOR_API, activity: true);
$router->post('/appointments', [$booking, 'create'], Router::DONOR_API, activity: true);
$router->post('/appointments/cancel', [$booking, 'cancel'], Router::DONOR_API, activity: true);
$router->post('/appointments/plan', [$booking, 'plan'], Router::DONOR_API, activity: true);
$router->get('/', [$home, 'index'], Router::PUBLIC, activity: true);
$router->get('/demo/', [$home, 'redirect'], Router::PUBLIC);
$guideController = new GuideController($view, $session, $statistics, $appointments, $guide);
$router->get('/guide', [$guideController, 'index'], Router::PUBLIC, activity: true);
$router->get('/profile', [$profile, 'index'], Router::DONOR, activity: true);
$router->post('/profile', [$profile, 'update'], Router::DONOR_API, activity: true);
$router->post('/profile/email', [$profile, 'changeEmail'], Router::DONOR_API, activity: true);
$router->post('/profile/password', [$profile, 'changePassword'], Router::DONOR_API, activity: true);
$router->post('/profile/delete', [$profile, 'delete'], Router::DONOR_API, activity: true);
$router->post('/profile/guide', [$profile, 'updateGuideMode'], Router::DONOR_API, activity: true);
$router->get('/statistics', [new StatisticsController($view, $session, $statistics), 'index'], Router::DONOR, activity: true);
$notifications = new NotificationController($view, $session, $notificationRepository, $notificationService, new NotificationValidator());
$router->get('/notifications', [$notifications, 'index'], Router::DONOR, activity: true);
$router->get('/notifications/count', [$notifications, 'count'], Router::DONOR_API);
$router->post('/notifications/read', [$notifications, 'read'], Router::DONOR_API, activity: true);
$router->post('/notifications/preferences', [$notifications, 'preferences'], Router::DONOR_API, activity: true);

$router->get('/register', [$auth, 'showRegistration'], Router::GUEST);
$router->post('/register', [$auth, 'register'], Router::GUEST);
$router->get('/login', [$auth, 'showLogin'], Router::GUEST);
$router->post('/login', [$auth, 'login'], Router::GUEST);
$router->post('/logout', [$auth, 'logout'], Router::DONOR);
$router->post('/activity', [$auth, 'sessionStatus'], Router::DONOR_API, activity: true);
$router->get('/session', [$auth, 'sessionStatus'], Router::DONOR_API);
