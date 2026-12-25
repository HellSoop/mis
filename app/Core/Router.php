<?php

namespace App\Core;

final class Router
{
    public const PUBLIC = 'public';
    public const GUEST = 'guest';
    public const DONOR = 'donor';
    public const DONOR_API = 'donor_api';

    private array $routes = [];

    public function __construct(private readonly Session $session, private readonly View $view)
    {
    }

    public function get(string $path, callable $handler, string $access, bool $activity = false): void
    {
        $this->routes[$path]['GET'] = compact('handler', 'access', 'activity');
    }

    public function post(string $path, callable $handler, string $access, bool $activity = false): void
    {
        $this->routes[$path]['POST'] = compact('handler', 'access', 'activity');
    }

    public function dispatch(string $method, string $path): void
    {
        $handlers = $this->routes[$path] ?? [];
        if (!$handlers) {
            $this->session->resume(false);
            http_response_code(404);
            $this->view->render('errors/404', 'Страница не найдена');
            return;
        }

        $route = $handlers[$method === 'HEAD' ? 'GET' : $method] ?? null;
        if (!$route) {
            header('Allow: ' . implode(', ', array_keys($handlers)) . (isset($handlers['GET']) ? ', HEAD' : ''));
            http_response_code(405);
            return;
        }
        if ($method === 'POST' && !Csrf::valid()) {
            http_response_code(403);
            echo 'Форма устарела. Обновите страницу.';
            return;
        }

        $this->session->resume($route['activity'] && $method !== 'HEAD');
        $donor = $this->session->donor();
        $access = $route['access'];
        if ($donor && $access === self::GUEST) {
            header('Location: /', true, 303);
            return;
        }
        if (!$donor && $access === self::DONOR_API) {
            http_response_code(401);
            return;
        }
        if (!$donor && !in_array($access, [self::PUBLIC, self::GUEST], true)) {
            header('Location: /login', true, 303);
            return;
        }

        $route['handler']();
    }
}
