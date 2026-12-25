<?php

namespace App\Repositories;

use App\Core\Database;

final class DonorRepository
{
    public function create(array $donor, string $passwordHash): bool
    {
        $insert = Database::connection()->prepare('
            INSERT INTO donors (email, password_hash, last_name, first_name, middle_name, birth_date, sex)
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON CONFLICT (email) DO NOTHING
        ');
        $insert->execute([
            $donor['email'], $passwordHash, $donor['last_name'], $donor['first_name'],
            $donor['middle_name'] === '' ? null : $donor['middle_name'], $donor['birth_date'], $donor['sex'],
        ]);
        return $insert->rowCount() === 1;
    }

    public function findByEmail(string $email): ?array
    {
        $query = Database::connection()->prepare('SELECT id, password_hash FROM donors WHERE email = ?');
        $query->execute([$email]);
        return $query->fetch() ?: null;
    }
}
