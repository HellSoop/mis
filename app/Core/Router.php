<?php

namespace App\Core;

final class Router
{
    private array $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->routes[$path]['GET'] = $handler;
    }

    public function post(string $path, callable $handler): void
    {
        $this->routes[$path]['POST'] = $handler;
    }

    public function dispatch(string $method, string $path): void
    {
        $handlers = $this->routes[$path] ?? [];
        if (!$handlers) {
            http_response_code(404);
            View::render('errors/404', 'Страница не найдена');
            return;
        }

        $handler = $handlers[$method === 'HEAD' ? 'GET' : $method] ?? null;
        if (!$handler) {
            header('Allow: ' . implode(', ', array_keys($handlers)) . (isset($handlers['GET']) ? ', HEAD' : ''));
            http_response_code(405);
            return;
        }

        $handler();
    }
}
