<?php

namespace App\Controllers;

use App\Core\{Session, View};
use App\Repositories\NotificationRepository;
use App\Services\NotificationService;
use App\Validators\NotificationValidator;

final class NotificationController
{
    public function __construct(
        private readonly View $view,
        private readonly Session $session,
        private readonly NotificationRepository $notifications,
        private readonly NotificationService $service,
        private readonly NotificationValidator $validator,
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
        $id = $this->validator->readTarget($_POST);
        if ($id === null) {
            http_response_code(400);
            return;
        }
        $this->notifications->markRead($this->session->donor()['id'], $id === 'all' ? null : $id);
        http_response_code(204);
    }

    public function preferences(): void
    {
        $enabled = $this->validator->intervalEnabled($_POST);
        if ($enabled === null) {
            http_response_code(422);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['errors' => ['Укажите, получать ли уведомления об окончании интервала.']]);
            return;
        }
        $this->service->setIntervalEnabled($this->session->donor()['id'], $enabled);
        http_response_code(204);
    }
}
