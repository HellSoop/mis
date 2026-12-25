<?php

namespace App\Controllers;

use App\Core\Session;
use App\Services\AppointmentService;
use App\Validators\AppointmentValidator;
use DomainException;

final class AppointmentController
{
    public function __construct(
        private readonly Session $session,
        private readonly AppointmentService $service,
        private readonly AppointmentValidator $validator,
    ) {
    }

    public function slots(): void
    {
        $this->respond(fn ($id) => $this->service->slots($id,
            $this->validator->uuid($_GET, 'type'), $this->validator->uuid($_GET, 'center')));
    }

    public function create(): void
    {
        $this->respond(fn ($id) => $this->service->create($id, $this->validator->uuid($_POST, 'type'),
            $this->validator->uuid($_POST, 'center'), $this->validator->uuid($_POST, 'slot')));
    }

    public function cancel(): void
    {
        $this->respond(fn ($id) => $this->service->cancel($id, $this->validator->uuid($_POST, 'appointment')));
    }

    public function plan(): void
    {
        $this->respond(fn ($id) => $this->service->plan($id, $this->validator->uuid($_POST, 'type')));
    }

    private function respond(callable $action): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        try {
            $result = $action($this->session->donor()['id']) ?? [];
        } catch (DomainException $error) {
            http_response_code(422);
            $result = ['errors' => [$error->getMessage()]];
        }
        echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
