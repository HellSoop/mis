<?php

namespace App\Repositories;

use App\Core\Database;

final class AppointmentRepository
{
    private function rows(string $sql, array $params = []): array
    {
        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll();
    }

    public function types(): array
    {
        return $this->rows("SELECT id, code, name FROM donation_types ORDER BY code <> 'whole_blood', name");
    }

    public function centers(): array
    {
        return $this->rows('SELECT id, name, address FROM blood_centers WHERE is_active ORDER BY name');
    }

    public function donor(string $id, bool $lock = false): ?array
    {
        $sql = "SELECT planned_donation_type_id, birth_date, sex, height_cm, weight_kg,
                       (statement_timestamp() AT TIME ZONE 'Europe/Moscow')::date AS today
                FROM donors WHERE id = ? AND sex <> 'unknown'";
        return $this->rows($sql . ($lock ? ' FOR UPDATE' : ''), [$id])[0] ?? null;
    }

    public function plan(string $donor, string $type): bool
    {
        return (bool) $this->rows(<<<'SQL'
            UPDATE donors SET planned_donation_type_id = t.id
            FROM donation_types t WHERE donors.id = ? AND t.id = ? AND sex <> 'unknown'
            RETURNING donors.id
            SQL, [$donor, $type]);
    }

    public function deferrals(string $donor): array
    {
        return $this->rows(<<<'SQL'
            SELECT starts_on, least(ends_on + 1, revoked_from) AS resumes,
                   lower(trim(deferral_type)) AS kind, lower(trim(reason)) AS reason
            FROM donor_deferrals WHERE donor_id = ? ORDER BY starts_on
            SQL, [$donor]);
    }

    public function history(string $donor, string $today): array
    {
        return $this->rows(<<<'SQL'
            SELECT d.donation_date AS date, t.code, c.code AS component, dc.unit_count, dc.volume_ml
            FROM donations d
            JOIN donation_types t ON t.id = d.donation_type_id
            LEFT JOIN donation_components dc ON dc.donation_id = d.id
            LEFT JOIN components c ON c.id = dc.component_id
            WHERE d.donor_id = ? AND d.donation_date BETWEEN ?::date - 366 AND ?::date
            SQL, [$donor, $today, $today]);
    }

    public function current(string $donor): ?array
    {
        return $this->rows(<<<'SQL'
            SELECT a.id, concat_ws(' · ', t.name, b.name, b.address,
                   to_char(s.starts_at AT TIME ZONE 'Europe/Moscow', 'DD.MM.YYYY HH24:MI')) AS label,
                   ceil(extract(epoch FROM s.ends_at - statement_timestamp()))::bigint AS remaining
            FROM appointments a
            JOIN time_slots s ON s.id = a.slot_id
            JOIN donation_types t ON t.id = s.donation_type_id
            JOIN blood_centers b ON b.id = s.center_id
            WHERE a.donor_id = ? AND NOT a.is_cancelled AND s.ends_at > statement_timestamp()
              AND NOT EXISTS (SELECT FROM donations WHERE appointment_id = a.id)
            ORDER BY s.starts_at LIMIT 1
            SQL, [$donor])[0] ?? null;
    }

    public function lockSlot(string $slot): void
    {
        // После ожидания блокировки подсчёт мест выполняется отдельным запросом с новым снимком.
        $this->rows('SELECT s.id FROM time_slots s JOIN blood_centers b ON b.id = s.center_id
                     WHERE s.id = ? FOR UPDATE OF s FOR SHARE OF b', [$slot]);
    }

    public function slots(string $donor, string $type, string $center, ?string $slot = null): array
    {
        $sql = <<<'SQL'
            SELECT s.id, to_char(local_start, 'YYYY-MM-DD') AS day, to_char(local_start, 'HH24:MI') AS time
            FROM time_slots s
            JOIN blood_centers b ON b.id = s.center_id
            CROSS JOIN LATERAL (SELECT s.starts_at AT TIME ZONE 'Europe/Moscow' AS local_start) local_time
            WHERE s.donation_type_id = ? AND s.center_id = ? AND s.is_open AND b.is_active
              AND s.starts_at > statement_timestamp()
              AND s.capacity > (SELECT count(*) FROM appointments WHERE slot_id = s.id AND NOT is_cancelled)
              AND NOT EXISTS (
                  SELECT FROM donor_deferrals
                  WHERE donor_id = ? AND starts_on <= local_start::date
                    AND (ends_on IS NULL OR ends_on >= local_start::date)
                    AND (revoked_from IS NULL OR revoked_from > local_start::date)
              )
            SQL;
        $params = [$type, $center, $donor];
        if ($slot !== null) {
            $sql .= ' AND s.id = ?';
            $params[] = $slot;
        }
        return $this->rows($sql . ' ORDER BY s.starts_at', $params);
    }

    public function create(string $donor, string $slot): string
    {
        return $this->rows('INSERT INTO appointments (donor_id, slot_id) VALUES (?, ?) RETURNING id',
            [$donor, $slot])[0]['id'];
    }

    public function cancel(string $donor, string $appointment): bool
    {
        return (bool) $this->rows(<<<'SQL'
            UPDATE appointments a SET is_cancelled = true FROM time_slots s
            WHERE a.id = ? AND a.donor_id = ? AND NOT a.is_cancelled
              AND s.id = a.slot_id AND s.ends_at > statement_timestamp()
              AND NOT EXISTS (SELECT FROM donations WHERE appointment_id = a.id)
            RETURNING a.id
            SQL, [$appointment, $donor]);
    }

    public function notify(string $appointment, string $event): void
    {
        $this->rows(<<<'SQL'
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
            SQL, [$event, $appointment]);
    }
}
