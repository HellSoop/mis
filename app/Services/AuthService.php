<?php

namespace App\Services;

use App\Core\Session;
use App\Repositories\DonorRepository;

final class AuthService
{
    public function __construct(
        private readonly DonorRepository $donors,
        private readonly Session $session,
        private readonly array $config,
    ) {
    }

    public function register(array $values, string $password): bool
    {
        $hash = password_hash($password, $this->config['password_algorithm']);
        return $this->donors->create($values, $hash);
    }

    public function login(string $email, string $password): bool
    {
        $donor = $this->donors->findByEmail($email);
        if (!$donor || !password_verify($password, $donor['password_hash'])) {
            return false;
        }
        return $this->session->login($donor['id'], $email, $donor['password_hash']);
    }

    public function logout(): void
    {
        $this->session->logout();
    }

    public function sessionStatus(): array
    {
        return [
            'donor' => $this->session->donor()['id'],
            'remaining' => $this->session->remaining(),
        ];
    }
}
