<?php

namespace App\Validators;

use DateTimeImmutable;
use DateTimeZone;

final class DonorFields
{
    public static function text(array $input, string $key): string
    {
        return is_string($input[$key] ?? null) ? trim($input[$key]) : '';
    }

    public static function email(array $input): string
    {
        return strtolower(self::text($input, 'email'));
    }

    public static function validPassword(string $password, int $maxBytes): bool
    {
        return $password !== '' && strlen($password) <= $maxBytes && !str_contains($password, "\0");
    }

    public static function personalDetails(array $input): array
    {
        $values = [];
        foreach (['last_name', 'first_name', 'middle_name', 'birth_date', 'sex'] as $key) {
            $values[$key] = self::text($input, $key);
        }

        $errors = [];
        if ($values['last_name'] === '' || $values['first_name'] === '') {
            $errors[] = 'Введите фамилию и имя.';
        }
        foreach (['last_name', 'first_name', 'middle_name'] as $key) {
            if (str_contains($values[$key], "\0") || !mb_check_encoding($values[$key], 'UTF-8')) {
                $errors[] = 'Проверьте фамилию, имя и отчество.';
                break;
            }
        }
        if (!in_array($values['sex'], ['female', 'male'], true)) {
            $errors[] = 'Выберите пол.';
        }

        $birthDate = $values['birth_date'];
        $timezone = new DateTimeZone('Europe/Moscow');
        $date = str_contains($birthDate, "\0")
            ? false
            : DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate, $timezone);
        if (!$date || $date->format('Y-m-d') !== $birthDate || $date->format('Y') === '0000'
            || $date > new DateTimeImmutable('today', $timezone)) {
            $errors[] = 'Проверьте дату рождения.';
        }

        return [$values, $errors];
    }
}
