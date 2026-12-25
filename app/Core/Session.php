<?php

namespace App\Core;

use App\Repositories\SessionRepository;

final class Session
{
    private ?array $donor = null;
    private int $remaining = 0;

    public function __construct(private readonly SessionRepository $sessions)
    {
    }

    public function donor(): ?array
    {
        return $this->donor;
    }

    public function remaining(): int
    {
        return $this->remaining;
    }

    public static function cookie(string $name, string $value, int $expires = 0): void
    {
        setcookie($name, $value, [
            'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'expires' => $expires,
        ]);
    }

    public function resume(bool $recordActivity): void
    {
        $token = $_COOKIE['donor_session'] ?? '';
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
            return;
        }

        $row = $this->sessions->findActive(hash('sha256', $token), $recordActivity);
        if (!$row) {
            $this->logout();
            return;
        }

        $this->remaining = (int) $row['remaining'];
        unset($row['remaining']);
        $this->donor = $row;
    }

    public function login(string $donorId, string $email, string $passwordHash): bool
    {
        $token = bin2hex(random_bytes(32));
        if (!$this->sessions->create($donorId, hash('sha256', $token), $email, $passwordHash)) {
            return false;
        }
        self::cookie('donor_session', $token);
        return true;
    }

    public function logout(): void
    {
        $this->sessions->delete(hash('sha256', $_COOKIE['donor_session']));
        $this->clear();
    }

    public function clear(): void
    {
        self::cookie('donor_session', '', 1);
        $this->donor = null;
        $this->remaining = 0;
    }
}
