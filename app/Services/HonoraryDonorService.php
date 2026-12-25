<?php

namespace App\Services;

final class HonoraryDonorService
{
    public function __construct(private readonly array $rules)
    {
    }

    public function progress(array $history): array
    {
        $awards = [];
        foreach ($this->rules as $region => $rule) {
            $blood = $plasma = 0;
            foreach ($history as $donation) {
                if (!$donation['unpaid']) {
                    continue;
                }
                $types = $donation['code'] === 'combined'
                    ? array_column($donation['components'], 'code')
                    : [$donation['code']];
                // За один визит начисляем один зачёт, отдавая приоритет клеточным компонентам.
                if (array_intersect($types, $rule['blood_types'])) {
                    $blood++;
                } elseif (in_array('plasma', $types, true)) {
                    $plasma++;
                }
            }

            $awards[$region] = $this->bestPath($rule, $blood, $plasma);
            $awards[$region]['mixed'] = $blood > 0 && $plasma > 0;
        }
        return $awards;
    }

    private function bestPath(array $rule, int $blood, int $plasma): array
    {
        $paths = [
            ['Кровь и клеточные компоненты', $blood, $rule['blood']],
            ['Плазма', $plasma, $rule['plasma']],
        ];
        if ($blood && $plasma) {
            // Два смешанных пути взаимоисключающие.
            $goal = $blood >= $rule['mixed_threshold'] ? $rule['blood'] : $rule['plasma'];
            $paths[] = ["Смешанный · кровь и клетки — $blood, плазма — $plasma", $blood + $plasma, $goal];
        }

        $best = -1;
        foreach ($paths as [$path, $count, $goal]) {
            $progress = min(1, $count / $goal);
            if ($progress > $best) {
                $best = $progress;
                $award = [
                    'title' => $rule['title'],
                    'path' => $path,
                    'count' => $count,
                    'goal' => $goal,
                    'percent' => round(100 * $progress),
                ];
            }
        }
        return $award;
    }
}
