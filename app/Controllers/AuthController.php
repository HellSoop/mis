<?php
namespace App\Controllers;

use App\Core\Database;
use App\Core\Session;
use App\Core\View;

final class AuthController
{
    public function form(bool $register): void
    {
        $errors = [];
        $values = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach (['email','last_name','first_name','middle_name','birth_date','sex','consent'] as $key) {
                $values[$key] = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
            }
            $values['email'] = strtolower($values['email']);
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            if ($register) {
                if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Введите действующий адрес электронной почты.';
                if (!$values['last_name'] || !$values['first_name']) $errors[] = 'Введите фамилию и имя.';
                if (!in_array($values['sex'], ['female','male'], true)) $errors[] = 'Выберите пол.';
                $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $values['birth_date'], new \DateTimeZone('Europe/Moscow'));
                if (!$date || $date->format('Y-m-d') !== $values['birth_date'] || $date->format('Y') === '0000' || $date > new \DateTimeImmutable()) $errors[] = 'Проверьте дату рождения.';
                if ($values['consent'] !== '1') $errors[] = 'Подтвердите согласие на обработку персональных данных.';
                if ($password === '' || strlen($password) > 72 || str_contains($password, chr(0))) $errors[] = 'Введите пароль длиной до 72 байт.';
                if (!$errors) {
                    $insert = Database::connection()->prepare('INSERT INTO donors
                        (email,password_hash,last_name,first_name,middle_name,birth_date,sex)
                        VALUES (?,?,?,?,?,?,?) ON CONFLICT (email) DO NOTHING RETURNING id');
                    $insert->execute([$values['email'], password_hash($password, PASSWORD_BCRYPT),
                        $values['last_name'], $values['first_name'], $values['middle_name'] ?: null,
                        $values['birth_date'], $values['sex']]);
                    if ($insert->fetchColumn()) {
                        header('Location: /login?registered=1', true, 303);
                        return;
                    }
                    $errors[] = 'Этот адрес уже зарегистрирован.';
                }
            } else {
                $query = Database::connection()->prepare('SELECT id,password_hash FROM donors WHERE email = ?');
                $query->execute([$values['email']]);
                $row = $query->fetch();
                if ($row && strlen($password) <= 72 && !str_contains($password, chr(0)) && password_verify($password, $row['password_hash'])) {
                    Session::login($row['id']);
                    header('Location: /', true, 303);
                    return;
                }
                $errors[] = 'Неверный адрес электронной почты или пароль';
            }
            http_response_code(422);
        }
        View::render($register ? 'auth/register' : 'auth/login', $register ? 'Регистрация' : 'Вход', compact('errors', 'values'));
    }
}
