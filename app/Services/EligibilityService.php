<?php

namespace App\Services;

use DateTimeImmutable;

final class EligibilityService
{
    public function __construct(private readonly array $intervals, private readonly array $limits)
    {
    }

    public function restriction(array $donor, array $history, array $deferrals, string $type): ?string
    {
        return $this->assessment($donor, $history, $deferrals, $type)['message'];
    }

    public function assessment(array $donor, array $history, array $deferrals, string $type): array
    {
        $blocked = static fn (string $message) => [
            'message' => $message, 'days' => null, 'limits' => [], 'ready_on' => null, 'plasma_warning' => null,
        ];
        $today = $donor['today'];
        $date = new DateTimeImmutable($today);
        $weight = $donor['weight_kg'];
        $height = $donor['height_cm'];
        if ($weight !== null && $weight < $this->limits['min_weight']) {
            return $blocked('Запись недоступна по указанному весу. Проверьте данные профиля.');
        }
        if ($weight && $height) {
            $bmi = $weight / (($height / 100) ** 2);
            if ($bmi < $this->limits['min_bmi'] || $bmi > $this->limits['max_bmi']) {
                return $blocked('Запись недоступна по индексу массы тела. Проверьте рост и вес в профиле.');
            }
        }

        $earliest = (new DateTimeImmutable($donor['birth_date']))->modify('+' . $this->limits['min_age'] . ' years');
        $next = $type === 'combined' ? $this->limits['combined'] : [$type];
        $totals = [];
        $annualLimits = [
            'whole_blood' => $this->limits['whole_blood'][$donor['sex']],
            'granulocytes' => $this->limits['granulocytes'],
            'plasma' => $this->limits['plasma_ml'],
        ];
        foreach ($history as $row) {
            $previous = $row['component'] ?? $row['code'];
            if ($previous === 'combined') {
                $afterLookback = (new DateTimeImmutable($row['date']))->modify('+367 days');
                if ($afterLookback > $date) {
                    return $blocked('Для расчёта интервала нужны данные о составе комбинированной донации.');
                }
                $earliest = max($earliest, $afterLookback);
                continue;
            }
            if (isset($annualLimits[$previous])) {
                $year = substr($row['date'], 0, 4);
                $amount = $previous === 'plasma' ? ($row['volume_ml'] ?? $this->limits['planned_plasma_ml']) : 1;
                $totals[$year][$previous] = ($totals[$year][$previous] ?? 0) + $amount;
            }
            if ($previous === 'red_cells' && $row['unit_count'] >= 2) {
                $previous = 'double_red_cells';
            }
            foreach ($next as $component) {
                $days = $this->intervals[$previous][$component];
                $earliest = max($earliest, (new DateTimeImmutable($row['date']))->modify("+$days days"));
            }
        }
        $reachedByYear = [];
        foreach ($totals as $year => $totalsForYear) {
            foreach ($next as $component) {
                if (isset($annualLimits[$component])
                    && round($totalsForYear[$component] ?? 0, 2) >= $annualLimits[$component]) {
                    $reachedByYear[$year][] = $component;
                }
            }
        }

        $year = $date->format('Y');
        $reached = $reachedByYear[$year] ?? [];
        // Для уведомлений сохраняем фактическую дату окончания срока и после её наступления.
        $readyOn = $this->firstEligibleDay($earliest, $deferrals, $reachedByYear);
        $upcoming = $this->firstEligibleDay(max($earliest, $date), $deferrals, $reachedByYear);
        if ($upcoming === null) {
            return ['message' => 'Запись недоступна до снятия медицинского отвода.',
                'days' => null, 'limits' => $reached, 'ready_on' => null, 'plasma_warning' => null];
        }
        $days = $date->diff($upcoming)->days;
        $message = $days ? 'Запись доступна с ' . $upcoming->format('d.m.Y') . " (осталось $days дн.)." : null;
        if (in_array('plasma', $reached, true)) {
            $message = 'Расчётный годовой лимит плазмы исчерпан. ' . $message;
        }

        $plasmaWarning = null;
        if ($days === 0 && in_array('plasma', $next, true)) {
            $donated = round($totals[$year]['plasma'] ?? 0, 2);
            $remaining = round($annualLimits['plasma'] - $donated, 2);
            if ($remaining > 0 && $remaining < $this->limits['planned_plasma_ml']) {
                $plasmaWarning = [
                    'year' => $year,
                    'donatedMl' => $donated,
                    'remainingMl' => $remaining,
                    'referenceMl' => $this->limits['planned_plasma_ml'],
                ];
            }
        }
        return [
            'message' => $message, 'days' => $days, 'limits' => $reached,
            'ready_on' => $readyOn?->format('Y-m-d'), 'plasma_warning' => $plasmaWarning,
        ];
    }

    private function firstEligibleDay(DateTimeImmutable $day, array $deferrals, array $reachedByYear): ?DateTimeImmutable
    {
        $skipLimitedYears = static function (DateTimeImmutable $day) use ($reachedByYear): DateTimeImmutable {
            while (isset($reachedByYear[$day->format('Y')])) {
                $day = $day->modify('first day of January next year');
            }
            return $day;
        };
        $day = $skipLimitedYears($day);
        foreach ($deferrals as $row) {
            if ($row['starts_on'] > $day->format('Y-m-d')) {
                break;
            }
            if ($row['resumes'] === null) {
                return null;
            }
            $day = $skipLimitedYears(max($day, new DateTimeImmutable($row['resumes'])));
        }
        return $day;
    }
}
