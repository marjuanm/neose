<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Registro y despacho de rutas (controlador de routes.php).
 *
 * Cada ruta se registra con:
 *   - handler:   callable que recibe el contexto por referencia (array &$ctx).
 *   - path:      string opcional, patrón de URL amigable (ej: "article/{slug}").
 *                Por defecto, el patrón es el propio nombre de la ruta.
 *   - action:    bool. Si es true, la ruta NO renderiza vista (logout, uploads, JSON…).
 *   - title:     string opcional, se copia a $ctx['pageTitle'].
 *   - protected: bool. Si es true, el nombre no puede ser re-registrado
 *                (evita que plugins/módulos terceros pisen rutas del núcleo).
 */
final class Router
{
    /** @var array<string, array{handler: callable, action?: bool, title?: string, protected?: bool}> */
    private array $routes = [];

    /** Nombres reservados del núcleo: no pueden ser sobrescritos. */
    private const RESERVED = [
        'home', 'article', 'login', 'register', 'logout', 'profile',
        'admin_articles', 'admin_article_delete', 'comment_add',
        'downloads', 'downloads_upload', 'download_file',
        'gallery', 'gallery_upload',
    ];

    public function register(string $name, array $definition): void
    {
        $name = strtolower(trim($name));
        if (!preg_match('/^[a-z0-9_-]{1,64}$/', $name)) {
            return;
        }

        if (!isset($definition['handler']) || !is_callable($definition['handler'])) {
            return;
        }

        // Una ruta protegida del núcleo no puede ser sobrescrita.
        if (in_array($name, self::RESERVED, true) && isset($this->routes[$name])) {
            return;
        }

        $this->routes[$name] = [
            'handler'   => $definition['handler'],
            'action'    => (bool)($definition['action'] ?? false),
            'title'     => isset($definition['title']) ? (string)$definition['title'] : null,
            'protected' => (bool)($definition['protected'] ?? in_array($name, self::RESERVED, true)),
        ];

        // Patrón de URL amigable (por defecto, el nombre de la ruta).
        $path = isset($definition['path']) ? trim((string)$definition['path'], '/') : $name;
        Url::define($name, $path);
    }

    public function has(string $name): bool
    {
        return isset($this->routes[$name]);
    }

    /** @return array<string, array{handler: callable, action?: bool, title?: string, protected?: bool}>|null */
    public function get(string $name): ?array
    {
        return $this->routes[$name] ?? null;
    }

    /**
     * Despacha la ruta. Las rutas "action" finalizan la ejecución (exit)
     * después de invocar al handler, ya que este gestiona redirect/JSON.
     *
     * @param array<string, mixed> $ctx
     */
    public function dispatch(string $name, array &$ctx): bool
    {
        $route = $this->routes[$name] ?? null;
        if ($route === null) {
            return false;
        }

        if ($route['title'] !== null) {
            $ctx['pageTitle'] = $route['title'];
        }

        ($route['handler'])($ctx);

        if ($route['action']) {
            exit;
        }

        return true;
    }

    /** @return array<int, string> */
    public function names(): array
    {
        return array_keys($this->routes);
    }

    /**
     * Evita exponer closures o datos internos si alguien inspecciona el objeto.
     *
     * @return array{routes: array<int, string>}
     */
    public function __debugInfo(): array
    {
        return ['routes' => $this->names()];
    }
}
