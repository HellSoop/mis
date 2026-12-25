<?php

namespace App\Controllers;

use App\Core\View;

final class StatisticsController
{
    public function __construct(private readonly View $view)
    {
    }

    public function index(): void
    {
        // TODO: заменить моковые показатели расчётами StatisticsService и HonoraryDonorService.
        $mocks = dirname(__DIR__, 2) . '/mocks/';
        $data = require $mocks . 'home.php';
        $history = [];
        $data['history'] = $history;
        $data['awards'] = [
            ['title' => 'Почётный донор России', 'count' => $data['credited'], 'goal' => $data['goal']],
            ['title' => 'Почётный донор Москвы', 'count' => count($history), 'goal' => 20],
        ];
        $data['metrics'] = [
            ['drop', 'Донаций', $data['donations']],
            ['calendar', 'Лет донорства', 0],
            ['people', 'Реципиентов', $data['recipients'] ?? 'Нет данных'],
            ['pulse', 'Донаций подряд', 0],
            ['award', 'Лучшая серия', 0],
        ];
        $this->view->render('statistics/index', 'Статистика', $data);
    }
}
