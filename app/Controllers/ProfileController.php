<?php

namespace App\Controllers;

use App\Core\View;

final class ProfileController
{
    public function __construct(private readonly View $view)
    {
    }

    public function index(): void
    {
        // TODO: получать профиль и данные шапки из сервисов текущего донора.
        $this->view->render('profile/index', 'Профиль', require dirname(__DIR__, 2) . '/mocks/home.php');
    }
}
