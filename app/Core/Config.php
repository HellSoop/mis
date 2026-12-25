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

    public static function guide(): array
    {
        $keys = ['recovery_days', 'preparation_days', 'award_distance', 'home_count'];
        $config = self::load('guide', $keys);
        foreach ($keys as $key) {
            if (!is_int($config[$key]) || $config[$key] < 1) {
                throw new RuntimeException("Некорректный параметр guide.$key");
            }
        }
        return $config;
    }

    public static function statistics(): array
    {
        $config = self::load('statistics', ['streak_months']);
        if (!is_int($config['streak_months']) || $config['streak_months'] < 1) {
            throw new RuntimeException('Некорректный параметр statistics.streak_months');
        }
        return $config;
    }

    public static function honorary(): array
    {
        $rules = self::load('rules/honorary', ['russia', 'moscow']);
        foreach ($rules as $region => $rule) {
            foreach (['blood', 'plasma', 'mixed_threshold'] as $key) {
                if (!is_int($rule[$key] ?? null) || $rule[$key] < 1) {
                    throw new RuntimeException("Некорректный параметр honorary.$region.$key");
                }
            }
        }
        return $rules;
    }

    public static function intervals(): array
    {
        return self::load('rules/intervals', ['whole_blood', 'red_cells', 'double_red_cells', 'plasma', 'platelets', 'granulocytes']);
    }

    public static function limits(): array
    {
        return self::load('rules/limits', [
            'whole_blood', 'granulocytes', 'plasma_ml', 'planned_plasma_ml', 'combined',
            'min_age', 'min_weight', 'min_bmi', 'max_bmi',
        ]);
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
