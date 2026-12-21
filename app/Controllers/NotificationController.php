<?php
namespace App\Controllers;

use App\Core\View;

final class NotificationController
{
    public function index(): void
    {
        View::render('notifications/index', 'Уведомления', require dirname(__DIR__, 2) . '/mocks/home.php');
    }
}
