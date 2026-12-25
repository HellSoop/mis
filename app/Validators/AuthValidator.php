<?php

namespace App\Validators;

final class AuthValidator
{
    public const INVALID_CREDENTIALS = 'Неверный адрес электронной почты или пароль';

    public function __construct(private readonly int $maxPasswordBytes)
    {
    }

    private function credentials(array $input): array
    {
        $email = DonorFields::email($input);
        $password = is_string($input['password'] ?? null) ? $input['password'] : '';
        return [$email, $password];
    }

    public function login(array $input): array
    {
        [$email, $password] = $this->credentials($input);
        $valid = filter_var($email, FILTER_VALIDATE_EMAIL) && DonorFields::validPassword($password, $this->maxPasswordBytes);
        return [['email' => $email], $password, $valid ? [] : [self::INVALID_CREDENTIALS]];
    }

    public function registration(array $input): array
    {
        [$email, $password] = $this->credentials($input);
        [$values, $errors] = DonorFields::personalDetails($input);
        $values['email'] = $email;
        $values['consent'] = DonorFields::text($input, 'consent');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Введите действующий адрес электронной почты.';
        }
        if ($values['consent'] !== '1') {
            $errors[] = 'Подтвердите согласие на обработку персональных данных.';
        }
        if (!DonorFields::validPassword($password, $this->maxPasswordBytes)) {
            $errors[] = "Введите пароль длиной до {$this->maxPasswordBytes} байт.";
        }
        return [$values, $password, $errors];
    }
}
