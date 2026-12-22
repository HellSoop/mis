<?php

namespace App\Core;

final class View
{
    public static function render(string $template, string $title, array $data = []): void
    {
        $donor = Session::$donor;
        $csrf = Csrf::token();
        if ($donor) $data['donor'] = $donor;
        $escape = static fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        require dirname(__DIR__, 2) . '/views/layouts/main.php';
    }
}
