<?php

namespace App\Repositories;

use App\Core\Database;

final class SessionRepository
{
    public function __construct(private readonly array $config)
    {
    }

    public function create(string $donorId, string $tokenHash, string $email, string $passwordHash): bool
    {
        // Очистка и создание сессии выполняются атомарно при каждом входе.
        $query = Database::connection()->prepare('
            WITH account AS (
                SELECT id FROM donors WHERE id = ? AND email = ? AND password_hash = ?
                FOR NO KEY UPDATE
            ), expired AS (
                DELETE FROM user_sessions
                WHERE EXISTS (SELECT 1 FROM account)
                  AND (created_at <= now() - make_interval(secs => ?)
                       OR last_seen_at <= now() - make_interval(secs => ?))
            )
            INSERT INTO user_sessions (donor_id, token_hash) SELECT id, ? FROM account
        ');
        $query->execute([
            $donorId, $email, $passwordHash, $this->config['lifetime_seconds'], $this->config['idle_seconds'], $tokenHash,
        ]);
        return $query->rowCount() === 1;
    }

    public function findActive(string $tokenHash, bool $recordActivity): ?array
    {
        $limits = 'WITH limits AS (
            SELECT make_interval(secs => :lifetime) AS lifetime, make_interval(secs => :idle) AS idle
        )';
        $fields = 'd.id, d.first_name, d.last_name, d.middle_name, d.sex, d.email,
                   d.birth_date, d.height_cm, d.weight_kg, d.guide_adaptive,
                   ceil(extract(epoch from least(
                       s.created_at + limits.lifetime, s.last_seen_at + limits.idle
                   ) - now())) AS remaining';
        $filter = 'WHERE s.donor_id = d.id AND s.token_hash = :hash
                     AND s.created_at > now() - limits.lifetime
                     AND s.last_seen_at > now() - limits.idle';

        $sql = $recordActivity
            ? "$limits UPDATE user_sessions s SET last_seen_at = greatest(s.last_seen_at, now())
               FROM donors d, limits $filter RETURNING $fields"
            : "$limits SELECT $fields FROM user_sessions s, donors d, limits $filter";
        $query = Database::connection()->prepare($sql);
        $query->execute([
            'hash' => $tokenHash,
            'lifetime' => $this->config['lifetime_seconds'],
            'idle' => $this->config['idle_seconds'],
        ]);
        return $query->fetch() ?: null;
    }

    public function delete(string $tokenHash): void
    {
        $query = Database::connection()->prepare('DELETE FROM user_sessions WHERE token_hash = ?');
        $query->execute([$tokenHash]);
    }

    public function deleteForDonor(string $donorId): void
    {
        Database::connection()->prepare('DELETE FROM user_sessions WHERE donor_id = ?')->execute([$donorId]);
    }
}
