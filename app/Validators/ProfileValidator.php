<?php

namespace App\Validators;

final class ProfileValidator
{
    public function __construct(private readonly int $maxPasswordBytes)
    {
    }

    public function personalDetails(array $input): array
    {
        [$values, $errors] = DonorFields::personalDetails($input);
        foreach (['height_cm' => 'рост', 'weight_kg' => 'вес'] as $key => $label) {
            $raw = $input[$key] ?? '';
            $value = str_replace(',', '.', DonorFields::text($input, $key));
            if (!is_string($raw) || ($value !== '' && (!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D', $value) || (float) $value < 0.01))) {
                $errors[] = "Укажите {$label} числом от 0,01 до 999,99 с точностью до двух знаков.";
            }
            $values[$key] = $value === '' ? null : $value;
        }
        return [$values, $errors];
    }

    public function guideMode(array $input): ?bool
    {
        return match ($input['guide_adaptive'] ?? null) {
            '1' => true,
            '0' => false,
            default => null,
        };
    }

    public function currentPassword(array $input): ?string
    {
        $password = $input['current_password'] ?? null;
        return is_string($password) && DonorFields::validPassword($password, $this->maxPasswordBytes)
            ? $password
            : null;
    }

    public function emailChange(array $input): array
    {
        $email = DonorFields::email($input);
        $errors = filter_var($email, FILTER_VALIDATE_EMAIL) ? [] : ['Введите действующий адрес электронной почты.'];
        return [$email, $errors];
    }

    public function passwordChange(array $input, string $currentPassword): array
    {
        $password = $input['new_password'] ?? '';
        if (!is_string($password) || !DonorFields::validPassword($password, $this->maxPasswordBytes)) {
            return ['', ["Введите новый пароль длиной до {$this->maxPasswordBytes} байт."]];
        }
        if ($password !== ($input['password_confirmation'] ?? null)) {
            return ['', ['Подтверждение нового пароля не совпадает.']];
        }
        if ($password === $currentPassword) {
            return ['', ['Новый пароль должен отличаться от текущего.']];
        }
        return [$password, []];
    }
}
