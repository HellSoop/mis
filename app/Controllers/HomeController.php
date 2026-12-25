<?php

namespace App\Controllers;

use App\Core\Session;
use App\Core\View;
use App\Services\StatisticsService;

final class HomeController
{
    public function __construct(
        private readonly View $view,
        private readonly Session $session,
        private readonly StatisticsService $statistics,
    ) {
    }

    public function redirect(): void
    {
        header('Location: /');
    }

    public function index(): void
    {
        if (!$this->session->donor()) {
            $this->view->render('home/guest', 'Личный кабинет донора');
            return;
        }

        $stats = $this->statistics->forDonor($this->session->donor()['id']);
        $data = require dirname(__DIR__, 2) . '/mocks/home.php';
        $data['donations'] = $stats['donations'];
        $data['recipients'] = $stats['recipients'];
        $data['award'] = $stats['awards']['russia'];
        $data['schedule'] = require dirname(__DIR__, 2) . '/mocks/schedule.php';
        $data['visitPreparation'] = require dirname(__DIR__, 2) . '/mocks/visit-preparation.php';
        $this->view->render('home/donor', 'Личный кабинет', $data);
    }
}
