<?php

namespace App\Controllers;

use App\Core\View;
use App\Services\AuthService;
use App\Validators\AuthValidator;

final class AuthController
{
    public function __construct(
        private readonly View $view,
        private readonly AuthService $auth,
        private readonly AuthValidator $validator,
    ) {
    }

    public function showLogin(array $values = [], array $errors = []): void
    {
        $this->view->render('auth/login', 'Вход', compact('errors', 'values'));
    }

    public function login(): void
    {
        [$values, $password, $errors] = $this->validator->login($_POST);
        if (!$errors && $this->auth->login($values['email'], $password)) {
            header('Location: /', true, 303);
            return;
        }

        http_response_code(422);
        $this->showLogin($values, $errors ?: [AuthValidator::INVALID_CREDENTIALS]);
    }

    public function showRegistration(array $values = [], array $errors = []): void
    {
        $this->view->render('auth/register', 'Регистрация', compact('errors', 'values'));
    }

    public function register(): void
    {
        [$values, $password, $errors] = $this->validator->registration($_POST);
        if (!$errors && $this->auth->register($values, $password)) {
            header('Location: /login?registered=1', true, 303);
            return;
        }

        http_response_code(422);
        $this->showRegistration($values, $errors ?: ['Этот адрес уже зарегистрирован.']);
    }

    public function logout(): void
    {
        $this->auth->logout();
        header('Location: /login', true, 303);
    }

    public function sessionStatus(): void
    {
        header('Content-Type: application/json');
        echo json_encode($this->auth->sessionStatus(), JSON_THROW_ON_ERROR);
    }
}
