<?php

namespace App\Core;

use PDO;
use Throwable;

final class Database
{
    public static function transaction(callable $work): mixed
    {
        $pdo = self::connection();
        $pdo->beginTransaction();
        try {
            $result = $work();
            $pdo->commit();
            return $result;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }
    }

    public static function connection(): PDO
    {
        static $pdo;
        if (!$pdo) {
            $config = Config::database();
            $pdo = new PDO(
                sprintf('pgsql:host=%s;port=%s;dbname=%s', $config['host'], $config['port'], $config['name']),
                $config['user'],
                $config['password'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        }
        return $pdo;
    }
}
