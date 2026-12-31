<?php

declare(strict_types=1);

namespace App\Core;

/**
 * URLs amigables: generación y resolución de rutas.
 *
 * Cada ruta registra un "patrón" (ej: "article/{slug}") mediante Router::register().
 *  - Url::to('article', ['slug' => 'hola'])  -> /article/hola
 *  - Url::resolve('/article/hola')           -> ['route' => 'article', 'params' => ['slug' => 'hola']]
 *
 * El base_url (subcarpeta, ej: /neoSE) se aplica automáticamente.
 * Si una ruta no existe, Url::to() cae al formato legacy index.php?r=...
 * (compatibilidad hacia atrás; la UI ya nunca lo genera).
 */
class Url
{
    /** @var array<string, string> route => pattern (ej: "download/{id}") */
    private static array $patterns = [];

    /** Base normalizada ("" o "/neoSE"). null = aún no inicializada. */
    private static ?string $base = null;

    /** Normaliza una base: "" | "/neoSE" (sin barra final). */
    public static function normalizeBase(string $base): string
    {
        $base = '/' . trim(trim($base), '/');
        return $base === '/' ? '' : rtrim($base, '/');
    }

    /** Fuerza la base (lo llama bootstrap con config['base_url']). */
    public static function setBase(string $base): void
    {
        self::$base = self::normalizeBase($base);
    }

    /** Base actual (lazy: la deduce de config si nadie la fijó). */
    public static function base(): string
    {
        if (self::$base === null) {
            self::$base = self::normalizeBase((string)(Helpers::config()['base_url'] ?? ''));
        }
        return self::$base;
    }

    /** Registra el patrón de URL de una ruta. */
    public static function define(string $route, string $pattern): void
    {
        $route = strtolower(trim($route));
        $pattern = trim($pattern, '/');

        if ($route === '' || $pattern === '') {
            return;
        }
        // Validación laxa del patrón: segmentos alfanuméricos, guiones y {params}.
        if (preg_match('#^[a-z0-9_{}\-/]+$#i', $pattern) !== 1) {
            return;
        }

        self::$patterns[$route] = $pattern;
    }

    public static function has(string $route): bool
    {
        return isset(self::$patterns[strtolower(trim($route))]);
    }

    /**
     * Genera la URL amigable de una ruta.
     * Parámetros extra (no presentes en el patrón) van como query string.
     *
     * @param array<string, scalar> $params
     */
    public static function to(string $route, array $params = []): string
    {
        $route   = strtolower(trim($route));
        $pattern = self::$patterns[$route] ?? null;

        // Ruta desconocida o parámetros del patrón faltantes -> fallback legacy.
        if ($pattern === null) {
            return self::base() . '/index.php?r=' . rawurlencode($route);
        }

        $segments = explode('/', $pattern);

        foreach ($segments as $i => $seg) {
            if (preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/', $seg, $m) === 1) {
                $name = $m[1];
                $val  = isset($params[$name]) ? (string)$params[$name] : '';
                if ($val === '') {
                    // Falta un parámetro obligatorio: fallback legacy.
                    return self::base() . '/index.php?r=' . rawurlencode($route);
                }
                $segments[$i] = rawurlencode($val);
                unset($params[$name]);
            }
        }

        $url = self::base() . '/' . implode('/', $segments);

        $params = array_filter($params, static fn ($v): bool => $v !== '' && $v !== null);
        if ($params !== []) {
            $url .= '?' . http_build_query($params);
        }

        return $url;
    }

    /**
     * Resuelve una URI entrante contra los patrones registrados.
     *
     * @return array{route: string, params: array<string, string>}|null
     */
    public static function resolve(string $uri): ?array
    {
        $path = parse_url($uri, PHP_URL_PATH);
        if (!is_string($path)) {
            return null;
        }

        $base = self::base();
        if ($base !== '' && str_starts_with($path, $base . '/')) {
            $path = substr($path, strlen($base));
        } elseif ($base !== '' && $path === $base) {
            $path = '/';
        }

        $segments = array_values(array_filter(
            explode('/', $path),
            static fn (string $s): bool => $s !== ''
        ));

        // Raíz "/" -> home (si existe la ruta).
        if ($segments === []) {
            return isset(self::$patterns['home']) ? ['route' => 'home', 'params' => []] : null;
        }

        foreach (self::$patterns as $route => $pattern) {
            $pSegs = explode('/', $pattern);
            if (count($pSegs) !== count($segments)) {
                continue;
            }

            $params = [];
            $ok     = true;

            foreach ($pSegs as $i => $pSeg) {
                if (preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/', $pSeg, $m) === 1) {
                    $val = $segments[$i];
                    if (preg_match('/^[a-zA-Z0-9_-]{1,220}$/', $val) !== 1) {
                        $ok = false;
                        break;
                    }
                    $params[$m[1]] = $val;
                } elseif (strcasecmp($pSeg, $segments[$i]) !== 0) {
                    $ok = false;
                    break;
                }
            }

            if ($ok) {
                return ['route' => $route, 'params' => $params];
            }
        }

        return null;
    }

    /**
     * Ruta actual según la URI (o ?r= legacy). Útil para marcar enlaces "active".
     */
    public static function currentRoute(): string
    {
        $resolved = self::resolve((string)($_SERVER['REQUEST_URI'] ?? ''));
        if ($resolved !== null) {
            return $resolved['route'];
        }

        $legacy = strtolower(trim((string)($_GET['r'] ?? 'home')));
        return preg_match('/^[a-z0-9_-]{1,64}$/', $legacy) === 1 ? $legacy : 'home';
    }

    /** @return array<string, string> Copia del mapa route => pattern. */
    public static function patterns(): array
    {
        return self::$patterns;
    }
}
