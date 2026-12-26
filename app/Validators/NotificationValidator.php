<?php

namespace App\Validators;

final class NotificationValidator
{
    public function readTarget(array $input): ?string
    {
        $id = $input['id'] ?? null;
        return $id === 'all' || Uuid::valid($id) ? $id : null;
    }

    public function intervalEnabled(array $input): ?bool
    {
        return match ($input['notify_interval_end'] ?? null) {
            '1' => true,
            '0' => false,
            default => null,
        };
    }
}
