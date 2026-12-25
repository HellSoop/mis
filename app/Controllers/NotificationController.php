<?php
namespace App\Controllers;

use App\Core\View;

final class NotificationController
{
    public function __construct(private readonly View $view)
    {
    }

    public function index(): void
    {
        $this->view->render('notifications/index', 'Уведомления', require dirname(__DIR__, 2) . '/mocks/home.php');
    }
}
