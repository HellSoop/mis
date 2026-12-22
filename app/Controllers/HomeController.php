<?php

namespace App\Controllers;

use App\Core\View;

final class HomeController
{
    public function index(): void
    {
        // TODO: заменить демонстрационные данные результатами запросов к сервисам.
        $data = require dirname(__DIR__, 2) . '/mocks/home.php';
        $data['percent'] = round(100 * $data['credited'] / $data['goal']) . '%';
        $data['schedule'] = require dirname(__DIR__, 2) . '/mocks/schedule.php';
        $data['visitPreparation'] = require dirname(__DIR__, 2) . '/mocks/visit-preparation.php';
        View::render('home/donor', 'Личный кабинет', $data);
    }
}
