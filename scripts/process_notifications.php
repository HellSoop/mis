<?php

declare(strict_types=1);

use App\Core\Config;
use App\Repositories\{AppointmentRepository, NotificationRepository};
use App\Services\{EligibilityService, NotificationService};

require dirname(__DIR__) . '/bootstrap.php';

ini_set('zend.exception_ignore_args', '1');
$service = new NotificationService(
    new NotificationRepository(),
    new AppointmentRepository(),
    new EligibilityService(Config::intervals(), Config::limits()),
);

do {
    try {
        $ok = $service->process();
    } catch (Throwable $error) {
        error_log((string) $error);
        exit(1);
    }
    if (($argv[1] ?? '') !== '--watch') {
        exit($ok ? 0 : 1);
    }
    sleep(60);
} while (true);
