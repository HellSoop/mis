<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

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
        $statement = Database::connection()->prepare($sql . ($id === null ? '' : ' AND id = ?'));
        $statement->execute($id === null ? [$donor] : [$donor, $id]);
    }

    public function intervalEnabled(string $donor): bool
    {
        $statement = Database::connection()->prepare('SELECT notify_interval_end FROM donors WHERE id = ?');
        $statement->execute([$donor]);
        return (bool) $statement->fetchColumn();
    }

    public function setIntervalEnabled(string $donor, bool $enabled): void
    {
        $statement = Database::connection()->prepare("UPDATE donors SET notify_interval_end = ?
            WHERE id = ? AND sex <> 'unknown'");
        $statement->bindValue(1, $enabled, PDO::PARAM_BOOL);
        $statement->bindValue(2, $donor);
        $statement->execute();
    }

    public function candidates(): array
    {
        return Database::connection()->query(<<<'SQL'
            SELECT d.id FROM donors d
            WHERE sex <> 'unknown' AND (
                (notify_interval_end AND planned_donation_type_id IS NOT NULL
                    AND EXISTS (SELECT FROM donations WHERE donor_id = d.id))
                OR EXISTS (SELECT FROM donor_deferrals WHERE donor_id = d.id)
            )
            SQL)->fetchAll(PDO::FETCH_COLUMN);
    }

    public function intervalEnded(string $donor, string $type, string $key, string $body): void
    {
        $statement = Database::connection()->prepare(<<<'SQL'
            INSERT INTO notifications (donor_id, notification_type_id, donation_type_id, event_key, body)
            SELECT ?, id, ?, ?, ? FROM notification_types WHERE code = 'interval_end'
            ON CONFLICT (donor_id, event_key) DO NOTHING
            SQL);
        $statement->execute([$donor, $type, $key, $body]);
    }

    public function deferralsEnded(string $donor, string $today): void
    {
        $statement = Database::connection()->prepare(<<<'SQL'
            INSERT INTO notifications (donor_id, notification_type_id, event_key, body)
            SELECT d.donor_id, t.id, 'deferral:' || d.id,
                   format('Медотвод от %s завершён %s. Причина отвода — %s. Возможность записи зависит от остальных ограничений. Проверьте доступность записи на главной странице.',
                          to_char(d.starts_on, 'DD.MM.YYYY'), to_char(e.resumes, 'DD.MM.YYYY'), d.reason)
            FROM donor_deferrals d
            CROSS JOIN LATERAL (SELECT least(d.ends_on + 1, d.revoked_from) AS resumes) e
            JOIN notification_types t ON t.code = 'deferral'
            WHERE d.donor_id = ? AND e.resumes > d.starts_on AND e.resumes <= ?::date
              AND lower(trim(d.deferral_type)) NOT IN ('permanent', 'постоянный', 'постоянный отвод')
            ON CONFLICT (donor_id, event_key) DO NOTHING
            SQL);
        $statement->execute([$donor, $today]);
    }

    public function appointmentChanged(string $appointment, string $event): void
    {
        $statement = Database::connection()->prepare(<<<'SQL'
            INSERT INTO notifications (donor_id, notification_type_id, appointment_id, donation_type_id, event_key, body)
            SELECT a.donor_id, n.id, a.id, t.id, n.code || ':' || a.id,
                   concat_ws(' · ', CASE WHEN a.is_cancelled THEN 'Запись отменена' ELSE 'Вы записаны на донацию' END,
                       t.name, b.name, b.address, to_char(s.starts_at AT TIME ZONE 'Europe/Moscow', 'DD.MM.YYYY HH24:MI'))
            FROM appointments a
            JOIN time_slots s ON s.id = a.slot_id
            JOIN blood_centers b ON b.id = s.center_id
            JOIN donation_types t ON t.id = s.donation_type_id
            JOIN notification_types n ON n.code = ?
            WHERE a.id = ?
            SQL);
        $statement->execute([$event, $appointment]);
    }
}
