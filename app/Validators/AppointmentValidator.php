<?php

namespace App\Validators;

use DomainException;

final class AppointmentValidator
{
    public function uuid(array $input, string $key): string
    {
        $value = $input[$key] ?? null;
        if (!Uuid::valid($value)) {
            throw new DomainException('Проверьте параметры записи.');
        }
        return strtolower($value);
    }
}
