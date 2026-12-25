<?php

namespace App\Validators;

use DomainException;

final class AppointmentValidator
{
    public function uuid(array $input, string $key): string
    {
        $value = $input[$key] ?? null;
        if (!is_string($value) || !preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/iD', $value)) {
            throw new DomainException('Проверьте параметры записи.');
        }
        return strtolower($value);
    }
}
