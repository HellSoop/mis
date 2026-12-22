<?php
namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        $token = $_COOKIE['donor_form'] ?? '';
        if (!is_string($token) || !preg_match('/^[0-9a-f]{64}$/D', $token)) {
            $_COOKIE['donor_form'] = $token = bin2hex(random_bytes(32));
            Session::cookie('donor_form', $token);
        }
        return $token;
    }

    public static function valid(): bool
    {
        $submitted = $_POST['csrf'] ?? null;
        return is_string($submitted) && hash_equals(self::token(), $submitted);
    }
}
