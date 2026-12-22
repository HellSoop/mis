<?php
use App\Controllers\{AuthController, GuideController, HomeController, NotificationController, ProfileController, StatisticsController};
use App\Core\{Session, View};

$router->get('/', static function () {
    if (Session::$donor) (new HomeController())->index();
    else View::render('home/guest', 'Личный кабинет донора');
});
$router->get('/guide', [new GuideController(), 'index']);
$router->get('/profile', [new ProfileController(), 'index']);
$router->get('/statistics', [new StatisticsController(), 'index']);
$router->get('/notifications', [new NotificationController(), 'index']);
foreach (['/register', '/login'] as $pathName) {
    $form = static function () use ($pathName) {
        if (Session::$donor) header('Location: /', true, 303);
        else (new AuthController())->form($pathName === '/register');
    };
    $router->get($pathName, $form);
    $router->post($pathName, $form);
}
$router->post('/logout', static function () {
    Session::logout();
    header('Location: /login', true, 303);
});
$router->post('/activity', static function () {
    header('Content-Type: application/json');
    echo json_encode(['remaining' => Session::$remaining, 'donor' => Session::$donor['id']]);
});
$router->get('/demo/', static function () { header('Location: /'); });
