<?php

namespace App\Controllers;

use App\Core\{Session, View};
use App\Services\{AppointmentService, GuideService, StatisticsService};

final class GuideController
{
    public function __construct(
        private readonly View $view,
        private readonly Session $session,
        private readonly StatisticsService $statistics,
        private readonly AppointmentService $appointments,
        private readonly GuideService $guide,
    ) {
    }

    public function index(): void
    {
        $id = $this->session->donor()['id'] ?? null;
        $sections = $this->guide->handbook(
            $id ? $this->appointments->planning($id) : null,
            $id ? $this->statistics->forDonor($id) : null,
        );
        $this->view->render('guide/index', 'Памятка донора', compact('sections'));
    }
}
