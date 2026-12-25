<?php

namespace App\Controllers;

use App\Core\Session;
use App\Core\View;

final class HomeController
{
    public function __construct(private readonly View $view, private readonly Session $session)
    {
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

        // TODO: заменить демонстрационные данные результатами запросов к сервисам.
        $data = require dirname(__DIR__, 2) . '/mocks/home.php';
        $data['percent'] = round(100 * $data['credited'] / $data['goal']) . '%';
        $data['schedule'] = require dirname(__DIR__, 2) . '/mocks/schedule.php';
        $data['visitPreparation'] = require dirname(__DIR__, 2) . '/mocks/visit-preparation.php';
        $this->view->render('home/donor', 'Личный кабинет', $data);
    }
}
