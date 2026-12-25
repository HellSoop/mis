<?php

namespace App\Controllers;

use App\Core\{Session, View};
use App\Services\ProfileService;
use App\Validators\ProfileValidator;

final class ProfileController
{
    public function __construct(
        private readonly View $view,
        private readonly Session $session,
        private readonly ProfileService $profile,
        private readonly ProfileValidator $validator,
    ) {
    }

    public function index(): void
    {
        $this->view->render('profile/index', 'Профиль');
    }

    public function update(): void
    {
        [$values, $errors] = $this->validator->personalDetails($_POST);
        if ($errors) {
            $this->respond($errors);
            return;
        }
        $this->respond(status: $this->profile->updatePersonalDetails($this->donorId(), $values) ? 200 : 401);
    }

    public function updateGuideMode(): void
    {
        $adaptive = $this->validator->guideMode($_POST);
        if ($adaptive === null) {
            $this->respond(['Выберите режим памятки.']);
            return;
        }
        $this->respond(status: $this->profile->updateGuideMode($this->donorId(), $adaptive) ? 200 : 401);
    }

    public function changeEmail(): void
    {
        [$email, $errors] = $this->validator->emailChange($_POST);
        $currentPassword = $this->validator->currentPassword($_POST);
        if ($currentPassword === null) {
            $errors[] = 'Введите действующий пароль.';
        }
        if ($errors) {
            $this->respond($errors);
            return;
        }
        $error = $this->profile->changeEmail($this->donorId(), $email, $currentPassword);
        $this->respond($error === null ? [] : [$error]);
    }

    public function changePassword(): void
    {
        $currentPassword = $this->validator->currentPassword($_POST);
        if ($currentPassword === null) {
            $this->respond(['Введите действующий пароль.']);
            return;
        }
        [$newPassword, $errors] = $this->validator->passwordChange($_POST, $currentPassword);
        if ($errors) {
            $this->respond($errors);
            return;
        }
        $this->finishAccountAction($this->profile->changePassword($this->donorId(), $currentPassword, $newPassword));
    }

    public function delete(): void
    {
        $currentPassword = $this->validator->currentPassword($_POST);
        if ($currentPassword === null) {
            $this->respond(['Введите действующий пароль.']);
            return;
        }
        $this->finishAccountAction($this->profile->deleteAccount($this->donorId(), $currentPassword));
    }

    private function finishAccountAction(?string $error): void
    {
        if ($error !== null) {
            $this->respond([$error]);
            return;
        }
        $this->session->clear();
        $this->respond();
    }

    private function donorId(): string
    {
        return $this->session->donor()['id'];
    }

    private function respond(array $errors = [], int $status = 200): void
    {
        http_response_code($errors ? 422 : $status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['errors' => $errors], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}
