<?php

namespace App\Controllers;

use App\Core\{Session, View};
use App\Repositories\NotificationRepository;

final class NotificationController
{
    public function __construct(
        private readonly View $view,
        private readonly Session $session,
        private readonly NotificationRepository $notifications,
    ) {
    }

    public function index(): void
    {
        $data = require dirname(__DIR__, 2) . '/mocks/home.php';
        $data['messages'] = $this->notifications->inbox($this->session->donor()['id']);
        $this->view->render('notifications/index', 'Уведомления', $data);
    }

    public function count(): void
    {
        header('Content-Type: application/json');
        echo json_encode($this->notifications->unread($this->session->donor()['id']));
    }

    public function read(): void
    {
        $id = $_POST['id'] ?? '';
        if (!is_string($id) || $id === '') {
            http_response_code(400);
            return;
        }
        $this->notifications->markRead($this->session->donor()['id'], $id === 'all' ? null : $id);
        http_response_code(204);
    }
}
