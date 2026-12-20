<?php

declare(strict_types=1);

namespace Core;

use RuntimeException;

final class RouteRegistry
{
    /** @var array<string, array{title?: string, is_action?: bool, handler: callable}> */
    private array $routes = [];

    public function register(string $name, array $definition): void
    {
        $name = strtolower(trim($name));
        if (!preg_match('/^[a-z0-9_-]{1,64}$/', $name)) {
            return;
        }

        if (!isset($definition['handler']) || !is_callable($definition['handler'])) {
            return;
        }

        $protected = [
            'login',
            'register',
            'profile',
            'logout',
            'admin_articles',
            'admin_article_delete',
            'article',
            'downloads',
            'gallery',
            'home',
        ];

        if (in_array($name, $protected, true) && isset($this->routes[$name])) {
            return;
        }

        $this->routes[$name] = $definition;
    }

    public function has(string $name): bool
    {
        return isset($this->routes[$name]);
    }

    public function dispatch(string $name, array &$ctx): bool
    {
        if (!isset($this->routes[$name])) {
            return false;
        }

        $route = $this->routes[$name];
        if (!empty($route['title'])) {
            $ctx['pageTitle'] = (string)$route['title'];
        }

        if (!empty($route['is_action'])) {
            ($route['handler'])($ctx);
            exit;
        }

        ($route['handler'])($ctx);
        return true;
    }

    /**
     * Evita exponer closures o datos internos si alguien inspecciona el objeto.
     */
    public function __debugInfo(): array
    {
        return [
            'routes' => array_keys($this->routes),
        ];
    }
}