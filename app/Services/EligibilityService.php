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
        $blocked = static fn (string $message) => ['message' => $message, 'days' => null, 'limits' => []];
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
        $totals = ['whole_blood' => 0, 'plasma' => 0, 'granulocytes' => 0];
        foreach ($history as $row) {
            $previous = $row['component'] ?? $row['code'];
            if ($previous === 'combined') {
                return $blocked('Для расчёта интервала нужны данные о составе комбинированной донации.');
            }
            if (substr($row['date'], 0, 4) === $date->format('Y') && isset($totals[$previous])) {
                $totals[$previous] += $previous === 'plasma'
                    ? ($row['volume_ml'] ?? $this->limits['planned_plasma_ml']) : 1;
            }
            if ($previous === 'red_cells' && $row['unit_count'] >= 2) {
                $previous = 'double_red_cells';
            }
            foreach ($next as $component) {
                $days = $this->intervals[$previous][$component];
                $earliest = max($earliest, (new DateTimeImmutable($row['date']))->modify("+$days days"));
            }
        }
        $limits = [
            'whole_blood' => $this->limits['whole_blood'][$donor['sex']],
            'granulocytes' => $this->limits['granulocytes'],
            'plasma' => $this->limits['plasma_ml'],
        ];
        $reached = [];
        foreach ($next as $component) {
            $amount = $component === 'plasma' ? $this->limits['planned_plasma_ml'] : 1;
            if (isset($limits[$component]) && round($totals[$component] + $amount, 2) > $limits[$component]) {
                $reached[] = $component;
                $earliest = max($earliest, $date->modify('first day of January next year'));
            }
        }

        $earliest = max($earliest, $date);
        foreach ($deferrals as $row) {
            if ($row['starts_on'] > $earliest->format('Y-m-d')) {
                break;
            }
            if ($row['resumes'] === null) {
                return ['message' => 'Запись недоступна до снятия медицинского отвода.', 'days' => null, 'limits' => $reached];
            }
            $earliest = max($earliest, new DateTimeImmutable($row['resumes']));
        }
        $days = $date->diff($earliest)->days;
        $message = $days ? 'Запись доступна с ' . $earliest->format('d.m.Y') . " (осталось $days дн.)." : null;
        return ['message' => $message, 'days' => $days, 'limits' => $reached];
    }
}
