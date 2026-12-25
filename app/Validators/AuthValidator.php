<?php

namespace App\Validators;

use DateTimeImmutable;
use DateTimeZone;

final class AuthValidator
{
    public const INVALID_CREDENTIALS = 'Неверный адрес электронной почты или пароль';

    public function __construct(private readonly int $maxPasswordBytes)
    {
    }

    private function credentials(array $input): array
    {
        $email = is_string($input['email'] ?? null) ? strtolower(trim($input['email'])) : '';
        $password = is_string($input['password'] ?? null) ? $input['password'] : '';
        return [$email, $password];
    }

    private function validPassword(string $password): bool
    {
        return $password !== '' && strlen($password) <= $this->maxPasswordBytes && !str_contains($password, "\0");
    }

    public function login(array $input): array
    {
        [$email, $password] = $this->credentials($input);
        $valid = filter_var($email, FILTER_VALIDATE_EMAIL) && $this->validPassword($password);
        return [['email' => $email], $password, $valid ? [] : [self::INVALID_CREDENTIALS]];
    }

    public function registration(array $input): array
    {
        [$email, $password] = $this->credentials($input);
        $values = ['email' => $email];
        foreach (['last_name', 'first_name', 'middle_name', 'birth_date', 'sex', 'consent'] as $key) {
            $values[$key] = is_string($input[$key] ?? null) ? trim($input[$key]) : '';
        }

        $errors = [];
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Введите действующий адрес электронной почты.';
        }
        if (!$values['last_name'] || !$values['first_name']) {
            $errors[] = 'Введите фамилию и имя.';
        }
        if (!in_array($values['sex'], ['female', 'male'], true)) {
            $errors[] = 'Выберите пол.';
        }
        $birthDate = $values['birth_date'];
        $date = str_contains($birthDate, "\0")
            ? false
            : DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate, new DateTimeZone('Europe/Moscow'));
        if (!$date || $date->format('Y-m-d') !== $birthDate || $date->format('Y') === '0000' || $date > new DateTimeImmutable()) {
            $errors[] = 'Проверьте дату рождения.';
        }
        if ($values['consent'] !== '1') {
            $errors[] = 'Подтвердите согласие на обработку персональных данных.';
        }
        if (!$this->validPassword($password)) {
            $errors[] = "Введите пароль длиной до {$this->maxPasswordBytes} байт.";
        }
        return [$values, $password, $errors];
    }
}
