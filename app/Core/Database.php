<?php
namespace App\Core;

use PDO;

final class Database
{
    public static function connection(): PDO
    {
        static $pdo;
        return $pdo ??= new PDO(
            sprintf('pgsql:host=%s;port=%s;dbname=%s', getenv('DB_HOST'), getenv('DB_PORT'), getenv('DB_NAME')),
            getenv('DB_USER'), getenv('DB_PASSWORD'),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
        );
    }
}
