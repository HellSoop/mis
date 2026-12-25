<?php

namespace App\Core;

use RuntimeException;

final class Config
{
    private static function load(string $name, array $required): array
    {
        $values = require dirname(__DIR__, 2) . "/config/$name.php";
        foreach ($required as $key) {
            if (!isset($values[$key]) || $values[$key] === '') {
                throw new RuntimeException("Не задан параметр $name.$key");
            }
        }
        return $values;
    }

    public static function app(): array
    {
        return self::load('app', ['debug']);
    }

    public static function auth(): array
    {
        $config = self::load('auth', ['idle_seconds', 'lifetime_seconds', 'password_algorithm', 'password_max_bytes']);
        foreach (['idle_seconds', 'lifetime_seconds', 'password_max_bytes'] as $key) {
            if (!is_int($config[$key]) || $config[$key] < 1) {
                throw new RuntimeException("Некорректный параметр auth.$key");
            }
        }
        if (!in_array($config['password_algorithm'], password_algos(), true)
            || ($config['password_algorithm'] === PASSWORD_BCRYPT && $config['password_max_bytes'] > 72)) {
            throw new RuntimeException('Проверьте алгоритм и ограничение длины пароля.');
        }
        return $config;
    }

    public static function database(): array
    {
        $config = self::load('database', ['host', 'port', 'name', 'user', 'password']);
        foreach ($config as $key => $value) {
            if ($value === false) {
                throw new RuntimeException("Не задан параметр database.$key");
            }
        }
        if (!filter_var($config['port'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]])) {
            throw new RuntimeException('Некорректный порт PostgreSQL.');
        }
        return $config;
    }
}
