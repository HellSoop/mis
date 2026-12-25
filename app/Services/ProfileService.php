<?php

namespace App\Services;

use App\Core\Database;
use App\Repositories\{DonorRepository, SessionRepository};
use PDOException;

final class ProfileService
{
    private const INVALID_PASSWORD = 'Неверный текущий пароль.';
    private const CHANGED_CREDENTIALS = 'Данные входа изменились. Войдите снова и повторите действие.';

    public function __construct(
        private readonly DonorRepository $donors,
        private readonly SessionRepository $sessions,
        private readonly array $config,
    ) {
    }

    public function updatePersonalDetails(string $donorId, array $values): bool
    {
        return $this->donors->updatePersonalDetails($donorId, $values);
    }

    public function updateGuideMode(string $donorId, bool $adaptive): bool
    {
        return $this->donors->updateGuideMode($donorId, $adaptive);
    }

    public function changeEmail(string $donorId, string $email, string $currentPassword): ?string
    {
        $hash = $this->verifyPassword($donorId, $currentPassword);
        if ($hash === null) {
            return self::INVALID_PASSWORD;
        }
        try {
            return $this->donors->updateEmail($donorId, $email, $hash) ? null : self::CHANGED_CREDENTIALS;
        } catch (PDOException $error) {
            if ($error->getCode() === '23505') {
                return 'Этот адрес уже зарегистрирован.';
            }
            throw $error;
        }
    }

    public function changePassword(string $donorId, string $currentPassword, string $newPassword): ?string
    {
        $hash = $this->verifyPassword($donorId, $currentPassword);
        if ($hash === null) {
            return self::INVALID_PASSWORD;
        }
        $newHash = password_hash($newPassword, $this->config['password_algorithm']);
        return Database::transaction(function () use ($donorId, $newHash, $hash) {
            if (!$this->donors->updatePassword($donorId, $newHash, $hash)) {
                return self::CHANGED_CREDENTIALS;
            }
            $this->sessions->deleteForDonor($donorId);
            return null;
        });
    }

    public function deleteAccount(string $donorId, string $currentPassword): ?string
    {
        $hash = $this->verifyPassword($donorId, $currentPassword);
        if ($hash === null) {
            return self::INVALID_PASSWORD;
        }
        return Database::transaction(function () use ($donorId, $hash) {
            if (!$this->donors->anonymize($donorId, $hash)) {
                return self::CHANGED_CREDENTIALS;
            }
            $this->sessions->deleteForDonor($donorId);
            return null;
        });
    }

    private function verifyPassword(string $donorId, string $password): ?string
    {
        $hash = $this->donors->passwordHash($donorId);
        return $hash !== null && password_verify($password, $hash) ? $hash : null;
    }
}
