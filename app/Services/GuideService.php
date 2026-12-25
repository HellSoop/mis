<?php

namespace App\Services;

use App\Repositories\GuideRepository;
use DateTimeImmutable;

final class GuideService
{
    public function __construct(
        private readonly GuideRepository $repository,
        private readonly array $config,
        private readonly array $limits,
    ) {
    }

    public function handbook(?array $planning, ?array $stats): array
    {
        $full = $this->repository->collections(false)['full'];
        $modes = ['full' => $full];
        if ($planning !== null) {
            $selected = $planning['donor']['planned_donation_type_id'];
            $conditions = $this->conditions($planning, $stats, $selected);
            $modes['adaptive'] = $this->rank($full, $conditions);
        }
        return $modes;
    }

    // Передаём в браузер только тексты и порядок показа, без медицинских условий.
    public function home(array $planning, array $stats): array
    {
        $collections = $this->repository->collections(true);
        $articles = $tips = $visits = [];
        $ids = static function (array $items) use (&$articles): array {
            foreach ($items as $item) {
                $articles[$item['id']] = ['title' => $item['title'], 'body' => $item['body']];
            }
            return array_column($items, 'id');
        };
        foreach ($planning['types'] as $type) {
            $id = $type['id'];
            $conditions = $this->conditions($planning, $stats, $id);
            $ranked = $this->rank($collections['full'], $conditions);
            $tips[$id] = $ids(array_slice($ranked, 0, $this->config['home_count']));

            $items = $collections['visit_' . $type['code']] ?? [];
            $conditions['form'] = true;
            $conditions['preparation_' . $type['code']] = true;
            $visits[$id] = ['full' => $ids($items), 'adaptive' => $ids($this->rank($items, $conditions))];
        }
        if (!$planning['donor']['planned_donation_type_id']) {
            $ranked = $this->rank($collections['full'], $this->conditions($planning, $stats, null));
            $tips['initial'] = $ids(array_slice($ranked, 0, $this->config['home_count']));
        }
        return compact('articles', 'tips', 'visits');
    }

    private function rank(array $articles, array $conditions): array
    {
        $active = array_filter($conditions);
        $result = [];
        foreach ($articles as $article) {
            if (array_intersect_key(array_flip($article['filters']), $active)) {
                continue;
            }
            $article['score'] = array_sum(array_intersect_key($article['weights'], $active));
            $result[] = $article;
        }
        // Стабильная сортировка PHP 8 сохраняет исходный порядок при равенстве.
        usort($result, static fn ($a, $b) => $b['score'] <=> $a['score']);
        return $result;
    }

    private function conditions(array $planning, array $stats, ?string $selected): array
    {
        $donor = $planning['donor'];
        $today = new DateTimeImmutable($donor['today']);
        $age = (new DateTimeImmutable($donor['birth_date']))->diff($today)->y;
        $weight = $donor['weight_kg'];
        $height = $donor['height_cm'];
        $bmi = $height && $weight ? $weight / (($height / 100) ** 2) : null;
        $history = $stats['history'];
        $last = $history ? $history[array_key_last($history)] : null;
        $previous = $last['code'] ?? null;
        $elapsed = $last ? (new DateTimeImmutable($last['date']))->diff($today)->days : null;
        $recovering = $elapsed !== null && $elapsed < $this->config['recovery_days'];
        $after = $recovering && $elapsed > 0;
        $active = [
            $donor['sex'] => true,
            'empty' => !$history,
            'experienced' => (bool) $history,
            'repeated' => count($history) >= 2,
            'multiple_centers' => count(array_unique(array_column($history, 'center_id'))) >= 2,
            'underage' => $age < $this->limits['min_age'],
            'low_weight' => $weight !== null && $weight < $this->limits['min_weight'],
            'bmi' => $bmi !== null && ($bmi < $this->limits['min_bmi'] || $bmi > $this->limits['max_bmi']),
            'today' => $elapsed === 0,
            'recovery' => $after,
            'recovery_apheresis' => $recovering && $previous !== 'whole_blood',
            'recovery_red' => $after && in_array($previous, ['whole_blood', 'red_cells'], true),
            'recovery_plasma' => $after && $previous === 'plasma',
        ];
        if ($previous) {
            $active['last_' . $previous] = true;
            if ($previous === 'red_cells') {
                foreach ($last['components'] as $part) {
                    if ($part['code'] === 'red_cells') {
                        $active['single_red'] = $part['units'] === 1;
                        $active['double_red'] = $part['units'] === 2;
                    }
                }
            }
        }
        foreach ($stats['awards'] as $region => $award) {
            $left = $award['goal'] - $award['count'];
            $active['near_' . $region] = $left > 0 && $left <= $this->config['award_distance'];
            $active['reached_' . $region] = $left <= 0;
            $active['mixed_' . $region] = $award['mixed'];
        }
        foreach ($planning['deferrals'] as $row) {
            if ($row['starts_on'] > $donor['today'] || ($row['resumes'] && $row['resumes'] <= $donor['today'])) {
                continue;
            }
            $active['deferred'] = true;
            if (!$row['resumes']) {
                $active['indefinite'] = true;
            }
            if (in_array($row['kind'], ['permanent', 'постоянный', 'постоянный отвод'], true)) {
                $active['permanent'] = true;
            }
            $active['reason:' . $row['reason']] = true;
        }

        $plan = array_column($planning['types'], 'code', 'id')[$selected] ?? null;
        if (!$plan) {
            return $active;
        }
        $assessment = $planning['assessments'][$selected];
        $days = $assessment['days'];
        $active['plan_' . $plan] = true;
        $active['apheresis'] = $plan !== 'whole_blood';
        $active['changed'] = $previous && $plan !== $previous;
        $active['double_limit'] = $plan === 'red_cells' && ($age < 20 || ($weight !== null && $weight < 70));
        $active['ready'] = $days === 0;
        $active['soon'] = $days > 0 && $days <= $this->config['preparation_days'];
        $active['waiting'] = $days > $this->config['preparation_days'] && empty($active['deferred']);
        $active['preparation_' . $plan] = $active['ready'] || $active['soon'];
        foreach ($assessment['limits'] as $component) {
            $active['limit_' . (in_array($component, ['whole_blood', 'plasma'], true) ? $component : 'cells')] = true;
        }
        return $active;
    }
}
