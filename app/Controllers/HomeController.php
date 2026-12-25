<?php

namespace App\Controllers;

use App\Core\Session;
use App\Core\View;
use App\Services\StatisticsService;
use App\Services\AppointmentService;
use App\Services\GuideService;

final class HomeController
{
    public function __construct(
        private readonly View $view,
        private readonly Session $session,
        private readonly StatisticsService $statistics,
        private readonly AppointmentService $appointments,
        private readonly GuideService $guide,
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

        $id = $this->session->donor()['id'];
        $stats = $this->statistics->forDonor($id);
        $planning = $this->appointments->planning($id);
        $data = $this->appointments->home($id, $planning);
        $data['donations'] = $stats['donations'];
        $data['recipients'] = $stats['recipients'];
        $data['award'] = $stats['awards']['russia'];
        $data['guide'] = $this->guide->home($planning, $stats);
        $this->view->render('home/donor', 'Личный кабинет', $data);
    }
}
