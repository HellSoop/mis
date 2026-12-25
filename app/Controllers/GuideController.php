<?php

namespace App\Controllers;

use App\Core\View;

final class GuideController
{
    public function __construct(private readonly View $view)
    {
    }

    public function index(): void
    {
        // TODO: заменить данные демонстрационного аккаунта и разделы памятки.
        $data = require dirname(__DIR__, 2) . '/mocks/home.php';
        $data['sections'] = require dirname(__DIR__, 2) . '/mocks/guide.php';
        $this->view->render('guide/index', 'Памятка донора', $data);
    }
}
