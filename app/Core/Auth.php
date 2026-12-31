<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Sesiones, CSRF y estado de autenticación.
 *
 * Mejoras sobre la versión anterior:
 *  - Las sesiones se guardan en el directorio temporal del sistema
 *    (fuera del webroot), no en una carpeta accesible por HTTP.
 *  - verifyCsrf() rechaza explícitamente tokens vacíos.
 */
class Auth
{
    private const SESSION_NAME    = 'neoSE';
    private const MAX_LIFETIME    = 21600; // 6 horas
    private const GC_PROBABILITY  = 2;     // 2% de las peticiones limpian sesiones caducadas

    public static function initSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            self::configureSessionStorage();

            ini_set('session.gc_maxlifetime', (string)self::MAX_LIFETIME);

            session_set_cookie_params([
                'lifetime' => self::MAX_LIFETIME,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure'   => self::isHttps(),
            ]);

            session_name(self::SESSION_NAME);
            session_start();

            // Limpieza probabilística de sesiones caducadas.
            if (random_int(1, 100) <= self::GC_PROBABILITY) {
                self::cleanExpiredSessions();
            }
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    private static function configureSessionStorage(): void
    {
        // Directorio fuera del webroot: no expuesto por el servidor HTTP.
        $path = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'neose_sessions';

        if (!is_dir($path)) {
            @mkdir($path, 0700, true);
        }

        if (is_dir($path) && is_writable($path)) {
            session_save_path($path);
        }
        // Si falla, PHP usa su guardado por defecto.
    }

    private static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
    }

    public static function csrfToken(): string
    {
        return $_SESSION['csrf_token'] ?? '';
    }

    /** Rechaza cualquier comparación si no hay token almacenado (evita hash_equals("", "")). */
    public static function verifyCsrf(?string $token): bool
    {
        $stored = $_SESSION['csrf_token'] ?? '';
        if ($stored === '' || !is_string($token) || $token === '') {
            return false;
        }
        return hash_equals($stored, $token);
    }

    public static function check(): bool
    {
        return isset($_SESSION['user']) && is_array($_SESSION['user']);
    }

    /** @return array<string, mixed>|null */
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function isAdmin(): bool
    {
        return self::check() && ($_SESSION['user']['role'] ?? '') === 'admin';
    }

    /** @param array<string, mixed> $userRow */
    public static function loginUser(array $userRow): void
    {
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id'       => (int)$userRow['id'],
            'username' => $userRow['username'],
            'email'    => $userRow['email'],
            'role'     => $userRow['role'],
        ];
    }

    public static function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }

    private static function cleanExpiredSessions(): void
    {
        $dir     = session_save_path();
        if ($dir === '' || $dir === false || !is_dir($dir)) {
            return;
        }

        $now       = time();
        $currentId = session_id();

        foreach (glob($dir . DIRECTORY_SEPARATOR . 'sess_*') ?: [] as $file) {
            if (!is_file($file)) {
                continue;
            }

            if ($currentId !== '' && basename($file) === 'sess_' . $currentId) {
                continue;
            }

            $mtime = @filemtime($file);
            if ($mtime !== false && ($now - $mtime) > self::MAX_LIFETIME) {
                @unlink($file);
            }
        }
    }
}
