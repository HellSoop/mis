<?php

namespace App\Controllers;

use App\Core\View;

final class StatisticsController
{
    public function index(): void
    {
        // TODO: заменить моковые показатели расчётами StatisticsService и HonoraryDonorService.
        $mocks = dirname(__DIR__, 2) . '/mocks/';
        $data = require $mocks . 'home.php';
        $history = require $mocks . 'history.php';
        foreach ($history as &$donation) {
            $donation['recipients'] = count($donation['recipients']) ?: null;
        }
        unset($donation);
        $data['history'] = $history;
        $data['awards'] = [
            ['title' => 'Почётный донор России', 'count' => $data['credited'], 'goal' => $data['goal']],
            ['title' => 'Почётный донор Москвы', 'count' => count($history), 'goal' => 20],
        ];
        $data['metrics'] = [
            ['drop', 'Донаций', $data['donations']],
            ['calendar', 'Лет донорства', 3],
            ['people', 'Реципиентов', $data['recipients'] ?? 'Нет данных'],
            ['pulse', 'Донаций подряд', 4],
            ['award', 'Лучшая серия', 6],
        ];
        View::render('statistics/index', 'Статистика', $data);
    }
}
