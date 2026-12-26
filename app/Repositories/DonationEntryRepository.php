<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use DomainException;
use PDOStatement;

final class DonationEntryRepository
{
    private function query(string $sql, array $args = []): PDOStatement
    {
        $statement = Database::connection()->prepare($sql);
        $statement->execute($args);
        return $statement;
    }

    public function donor(string $id, bool $lock = false): ?array
    {
        $sql = "SELECT concat_ws(' ', last_name, first_name, middle_name) AS name, birth_date
                FROM donors WHERE id = ? AND sex <> 'unknown'";
        return $this->query($sql . ($lock ? ' FOR NO KEY UPDATE' : ''), [$id])->fetch() ?: null;
    }

    public function appointment(string $donor, string $id): ?array
    {
        return $this->query(<<<'SQL'
            SELECT s.center_id, s.donation_type_id,
                   (s.starts_at AT TIME ZONE 'Europe/Moscow')::date AS day,
                   to_char(s.starts_at AT TIME ZONE 'Europe/Moscow', 'DD.MM.YYYY HH24:MI') AS time,
                   b.name AS center, t.name AS type
            FROM appointments a JOIN time_slots s ON s.id = a.slot_id
            JOIN blood_centers b ON b.id = s.center_id JOIN donation_types t ON t.id = s.donation_type_id
            WHERE a.id = ? AND a.donor_id = ? AND NOT a.is_cancelled
              AND NOT EXISTS (SELECT FROM donations WHERE appointment_id = a.id)
            SQL, [$id, $donor])->fetch() ?: null;
    }

    public function centers(): array
    {
        return $this->query("SELECT id, concat(name, ' · ', address, CASE WHEN NOT is_active THEN ' (архив)' END) AS name
                             FROM blood_centers ORDER BY name, id")->fetchAll();
    }

    public function components(): array
    {
        return $this->query('SELECT id, code, name FROM components ORDER BY name, id')->fetchAll();
    }

    public function warnings(array $entry): array
    {
        $warnings = $this->query(<<<'SQL'
            SELECT concat('Будет отменена заявка ', a.id, ' · ', b.name, ' · ',
                          to_char(s.starts_at AT TIME ZONE 'Europe/Moscow', 'DD.MM.YYYY HH24:MI')) AS message
            FROM appointments a JOIN time_slots s ON s.id = a.slot_id JOIN blood_centers b ON b.id = s.center_id
            WHERE a.donor_id = ? AND a.id IS DISTINCT FROM ?::uuid AND NOT a.is_cancelled
              AND s.ends_at > statement_timestamp() AND NOT EXISTS (SELECT FROM donations WHERE appointment_id = a.id)
            ORDER BY a.id
            SQL, [$entry['donor'], $entry['appointment']])->fetchAll(\PDO::FETCH_COLUMN);
        if ($entry['appointment'] === null) {
            $duplicates = $this->query(<<<'SQL'
                SELECT concat('Возможный повтор донации ', d.id)
                FROM donations d WHERE donor_id = ? AND donation_date = ? AND center_id = ? AND donation_type_id = ?
                  AND (SELECT jsonb_object_agg(component_id, jsonb_build_array(volume_ml, unit_count))
                       FROM donation_components WHERE donation_id = d.id) =
                      (SELECT jsonb_object_agg(id, jsonb_build_array(volume, units))
                       FROM jsonb_to_recordset(?::jsonb) AS p(id uuid, volume numeric, units int))
                ORDER BY d.id
                SQL, [$entry['donor'], $entry['day'], $entry['center'], $entry['type'],
                      json_encode($entry['parts'], JSON_THROW_ON_ERROR)])->fetchAll(\PDO::FETCH_COLUMN);
            array_push($warnings, ...$duplicates);
        }
        return $warnings;
    }

    // A changed preview requires a fresh confirmation outside the transaction.
    public function save(array $entry, array $confirmedWarnings): ?string
    {
        return Database::transaction(function () use ($entry, $confirmedWarnings) {
            $donor = $entry['donor'];
            $appointment = $entry['appointment'];
            if (!$this->donor($donor, true)) {
                throw new DomainException('Донор больше недоступен.');
            }
            if ($appointment !== null && !$this->appointment($donor, $appointment)) {
                throw new DomainException('Заявка уже отменена или по ней внесена донация.');
            }
            if ($this->warnings($entry) !== $confirmedWarnings) {
                return null;
            }
            $id = $this->query('INSERT INTO donations (donor_id, appointment_id, donation_date, center_id, donation_type_id, is_unpaid)
                                VALUES (?, ?, ?, ?, ?, ?) RETURNING id',
                [$donor, $appointment, $entry['day'], $entry['center'], $entry['type'], $entry['payment']])->fetchColumn();
            foreach ($entry['parts'] as $part) {
                $this->query('INSERT INTO donation_components (donation_id, component_id, volume_ml, unit_count) VALUES (?, ?, ?, ?)',
                    [$id, $part['id'], $part['volume'], $part['units']]);
            }
            foreach ($entry['recipients'] as $key) {
                $recipient = $this->query('INSERT INTO recipients (anonymous_key) VALUES (?)
                    ON CONFLICT (anonymous_key) DO UPDATE SET anonymous_key = EXCLUDED.anonymous_key RETURNING id', [$key])->fetchColumn();
                $this->query('INSERT INTO donation_recipients (donation_id, recipient_id) VALUES (?, ?)', [$id, $recipient]);
            }
            return $id;
        });
    }
}
