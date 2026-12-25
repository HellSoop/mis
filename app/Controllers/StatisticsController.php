<?php

namespace App\Controllers;

use App\Core\{Session, View};
use App\Services\StatisticsService;

final class StatisticsController
{
    public function __construct(
        private readonly View $view,
        private readonly Session $session,
        private readonly StatisticsService $statistics,
    ) {
    }

    public function index(): void
    {
        $data = $this->statistics->forDonor($this->session->donor()['id']);
        $data['metrics'] = [
            ['drop', 'Донаций', $data['donations']],
            ['calendar', 'Лет донорства', $data['years']],
            ['people', 'Реципиентов', $data['recipients'] ?? 'Нет данных'],
            ['pulse', 'Донаций подряд', $data['streak']],
            ['award', 'Лучшая серия', $data['best']],
        ];
        $this->view->render('statistics/index', 'Статистика', $data);
    }
}
