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

    public function passwordHash(string $donorId): ?string
    {
        $query = Database::connection()->prepare('SELECT password_hash FROM donors WHERE id = ?');
        $query->execute([$donorId]);
        $hash = $query->fetchColumn();
        return $hash === false ? null : $hash;
    }

    public function updatePersonalDetails(string $donorId, array $values): bool
    {
        $query = Database::connection()->prepare("
            UPDATE donors
            SET last_name = ?, first_name = ?, middle_name = NULLIF(?, ''),
                birth_date = ?, sex = ?, height_cm = ?, weight_kg = ?
            WHERE id = ? AND password_hash <> '!'
        ");
        $query->execute([
            $values['last_name'], $values['first_name'], $values['middle_name'], $values['birth_date'],
            $values['sex'], $values['height_cm'], $values['weight_kg'], $donorId,
        ]);
        return $query->rowCount() === 1;
    }

    public function updateGuideMode(string $donorId, bool $adaptive): bool
    {
        $query = Database::connection()->prepare("
            UPDATE donors SET guide_adaptive = CAST(? AS boolean)
            WHERE id = ? AND password_hash <> '!'
        ");
        $query->execute([$adaptive ? 'true' : 'false', $donorId]);
        return $query->rowCount() === 1;
    }

    public function updateEmail(string $donorId, string $email, string $verifiedHash): bool
    {
        $query = Database::connection()->prepare('UPDATE donors SET email = ? WHERE id = ? AND password_hash = ?');
        $query->execute([$email, $donorId, $verifiedHash]);
        return $query->rowCount() === 1;
    }

    public function updatePassword(string $donorId, string $newHash, string $verifiedHash): bool
    {
        $query = Database::connection()->prepare('UPDATE donors SET password_hash = ? WHERE id = ? AND password_hash = ?');
        $query->execute([$newHash, $donorId, $verifiedHash]);
        return $query->rowCount() === 1;
    }

    public function anonymize(string $donorId, string $verifiedHash): bool
    {
        $pdo = Database::connection();
        // Сохраняем идентификатор для истории сдач и освобождаем адрес электронной почты.
        $query = $pdo->prepare("
            UPDATE donors
            SET email = 'deleted:' || id, password_hash = '!',
                last_name = 'Удалённый', first_name = 'Донор', middle_name = NULL,
                birth_date = DATE '1900-01-01', sex = 'unknown', height_cm = NULL, weight_kg = NULL,
                planned_donation_type_id = NULL, guide_adaptive = DEFAULT, notify_interval_end = DEFAULT
            WHERE id = ? AND password_hash = ?
        ");
        $query->execute([$donorId, $verifiedHash]);
        if ($query->rowCount() !== 1) {
            return false;
        }

        $pdo->prepare('
            UPDATE appointments AS a SET is_cancelled = true
            FROM time_slots AS s
            WHERE a.donor_id = ? AND a.slot_id = s.id AND s.ends_at > now() AND NOT a.is_cancelled
              AND NOT EXISTS (SELECT 1 FROM donations WHERE appointment_id = a.id)
        ')->execute([$donorId]);
        $pdo->prepare('DELETE FROM notifications WHERE donor_id = ?')->execute([$donorId]);
        $pdo->prepare('DELETE FROM donor_deferrals WHERE donor_id = ?')->execute([$donorId]);
        return true;
    }
}
