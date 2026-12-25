<?php

namespace App\Repositories;

use App\Core\Database;

final class DonationRepository
{
    public function history(string $donorId, string $today, int $streakMonths): array
    {
        $statement = Database::connection()->prepare(<<<'SQL'
            WITH history AS (
                SELECT id, donation_date, donation_type_id, center_id, is_unpaid
                FROM donations
                WHERE donor_id = :donor AND donation_date <= :today
            ), recipients_by_donation AS (
                SELECT r.donation_id, r.recipient_id
                FROM donation_recipients r
                JOIN history h ON h.id = r.donation_id
            )
            SELECT h.donation_date AS date,
                   (h.donation_date + make_interval(months => :months))::date AS streak_until,
                   t.code, t.name AS type, b.id AS center_id, b.name AS center, b.address,
                   lower(trim(h.is_unpaid)) AS payment,
                   (SELECT count(DISTINCT recipient_id) FROM recipients_by_donation) AS total_recipients,
                   r.recipients, parts.volume, parts.components
            FROM history h
            JOIN donation_types t ON t.id = h.donation_type_id
            JOIN blood_centers b ON b.id = h.center_id
            LEFT JOIN (
                SELECT donation_id, count(*) AS recipients
                FROM recipients_by_donation
                GROUP BY donation_id
            ) r ON r.donation_id = h.id
            LEFT JOIN LATERAL (
                SELECT sum(dc.volume_ml) AS volume,
                       json_agg(json_build_object(
                           'code', c.code, 'name', c.name, 'volume', dc.volume_ml, 'units', dc.unit_count
                       ) ORDER BY c.code) AS components
                FROM donation_components dc
                JOIN components c ON c.id = dc.component_id
                WHERE dc.donation_id = h.id
            ) parts ON true
            ORDER BY h.donation_date, h.id
            SQL);
        $statement->execute(['donor' => $donorId, 'today' => $today, 'months' => $streakMonths]);
        return $statement->fetchAll();
    }
}
