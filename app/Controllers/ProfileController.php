<?php

namespace App\Controllers;

use App\Core\View;

final class ProfileController
{
    public function index(): void
    {
        // TODO: получать профиль и данные шапки из сервисов текущего донора.
        View::render('profile/index', 'Профиль', require dirname(__DIR__, 2) . '/mocks/home.php');
    }
}
