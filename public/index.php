<?php

declare(strict_types=1);

use App\Controllers\{AppointmentController, AuthController, ProfileController};
use App\Repositories\AppointmentRepository;
use App\Repositories\GuideRepository;
use App\Services\GuideService;
use App\Services\{AppointmentService, EligibilityService};
use App\Validators\AppointmentValidator;
use App\Core\{Config, Router, Session, View};
use App\Repositories\{DonationRepository, DonorRepository, NotificationRepository, SessionRepository};
use App\Services\{AuthService, HonoraryDonorService, NotificationService, ProfileService, StatisticsService};
use App\Validators\{AuthValidator, ProfileValidator};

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
    $donors = new DonorRepository();
    $sessions = new SessionRepository($config);
    $session = new Session($sessions);
    $view = new View($session);
    $auth = new AuthController(
        $view,
        new AuthService($donors, $session, $config),
        new AuthValidator($config['password_max_bytes'])
    );
    $profile = new ProfileController(
        $view,
        $session,
        new ProfileService($donors, $sessions, $config),
        new ProfileValidator($config['password_max_bytes'])
    );
    $statistics = new StatisticsService(
        new DonationRepository(),
        new HonoraryDonorService(Config::honorary()),
        Config::statistics()['streak_months']
    );
    $appointmentRepository = new AppointmentRepository();
    $eligibility = new EligibilityService(Config::intervals(), Config::limits());
    $notificationRepository = new NotificationRepository();
    $notificationService = new NotificationService($notificationRepository, $appointmentRepository, $eligibility);
    $appointments = new AppointmentService($appointmentRepository, $eligibility, $notificationRepository, $notificationService);
    $booking = new AppointmentController($session, $appointments, new AppointmentValidator());
    $guide = new GuideService(new GuideRepository(), Config::guide(), Config::limits());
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
