<?php

namespace App\Controllers;

use App\Core\{Session, View};
use App\Repositories\NotificationRepository;
use App\Services\NotificationService;

final class NotificationController
{
    public function __construct(
        private readonly View $view,
        private readonly Session $session,
        private readonly NotificationRepository $notifications,
        private readonly NotificationService $service,
    ) {
    }

    public function index(): void
    {
        $id = $this->session->donor()['id'];
        $this->view->render('notifications/index', 'Уведомления', [
            'messages' => $this->notifications->inbox($id),
            'intervalEnabled' => $this->notifications->intervalEnabled($id),
        ]);
    }

    public function count(): void
    {
        header('Content-Type: application/json');
        echo json_encode($this->notifications->unread($this->session->donor()['id']));
    }

    public function read(): void
    {
        $id = $_POST['id'] ?? '';
        if ($id !== 'all' && (!is_string($id) || !preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/iD', $id))) {
            http_response_code(400);
            return;
        }
        $this->notifications->markRead($this->session->donor()['id'], $id === 'all' ? null : $id);
        http_response_code(204);
    }

    public function preferences(): void
    {
        $enabled = $_POST['notify_interval_end'] ?? null;
        if (!in_array($enabled, ['0', '1'], true)) {
            http_response_code(422);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['errors' => ['Укажите, получать ли уведомления об окончании интервала.']]);
            return;
        }
        $this->service->setIntervalEnabled($this->session->donor()['id'], $enabled === '1');
        http_response_code(204);
    }
}
