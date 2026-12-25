<?php

namespace App\Repositories;

use App\Core\Database;

final class NotificationRepository
{
    public function inbox(string $donor): array
    {
        $statement = Database::connection()->prepare(<<<'SQL'
            SELECT n.id, t.name AS title, n.body, n.read_at IS NOT NULL AS seen,
                   to_char(n.created_at AT TIME ZONE 'Europe/Moscow', 'DD.MM.YYYY HH24:MI') AS date
            FROM notifications n JOIN notification_types t ON t.id = n.notification_type_id
            WHERE n.donor_id = ? ORDER BY n.created_at DESC, n.id
            SQL);
        $statement->execute([$donor]);
        return $statement->fetchAll();
    }

    public function unread(string $donor): int
    {
        $statement = Database::connection()->prepare('SELECT count(*) FROM notifications WHERE donor_id = ? AND read_at IS NULL');
        $statement->execute([$donor]);
        return (int) $statement->fetchColumn();
    }

    public function markRead(string $donor, ?string $id): void
    {
        $sql = 'UPDATE notifications SET read_at = now() WHERE donor_id = ? AND read_at IS NULL';
        $statement = Database::connection()->prepare($sql . ($id === null ? '' : ' AND id::text = ?'));
        $statement->execute($id === null ? [$donor] : [$donor, $id]);
    }
}
