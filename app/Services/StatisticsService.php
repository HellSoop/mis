<?php

namespace App\Services;

use App\Repositories\DonationRepository;
use DateTimeImmutable;
use DateTimeZone;

final class StatisticsService
{
    public function __construct(
        private readonly DonationRepository $donations,
        private readonly HonoraryDonorService $honorary,
        private readonly int $streakMonths,
    ) {
    }

    public function forDonor(string $donorId): array
    {
        $zone = new DateTimeZone('Europe/Moscow');
        $today = new DateTimeImmutable('today', $zone);
        $date = $today->format('Y-m-d');
        $rows = $this->donations->history($donorId, $date, $this->streakMonths);
        $history = [];
        $streak = $best = 0;
        $deadline = null;

        foreach ($rows as $row) {
            $streak = $row['date'] <= $deadline ? $streak + 1 : 1;
            $best = max($best, $streak);
            $deadline = $row['streak_until'];
            $row['unpaid'] = match ($row['payment']) {
                'true', 't', '1', 'yes', 'unpaid', 'да', 'безвозмездно', 'безвозмездная' => true,
                'false', 'f', '0', 'no', 'paid', 'нет', 'платно', 'платная' => false,
                default => null,
            };
            $row['components'] = json_decode($row['components'] ?? '[]', true, flags: JSON_THROW_ON_ERROR);
            unset($row['payment'], $row['streak_until'], $row['total_recipients']);
            $history[] = $row;
        }

        return [
            'history' => $history,
            'donations' => count($history),
            'recipients' => ($rows[0]['total_recipients'] ?? 0) ?: null,
            'years' => $history ? (new DateTimeImmutable($history[0]['date'], $zone))->diff($today)->y : 0,
            'streak' => $date <= $deadline ? $streak : 0,
            'best' => $best,
            'awards' => $this->honorary->progress($history),
        ];
    }
}
