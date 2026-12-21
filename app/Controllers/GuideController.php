<?php

namespace App\Controllers;

use App\Core\View;

final class GuideController
{
    public function index(): void
    {
        // TODO: заменить данные демонстрационного аккаунта и разделы памятки.
        $data = require dirname(__DIR__, 2) . '/mocks/home.php';
        View::render('guide/index', 'Памятка донора', $data);
    }
}
