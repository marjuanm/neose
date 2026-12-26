<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Resolución de temas.
 *
 * Los temas viven en views/themes/{nombre}/ y contienen:
 *   layout.php (obligatorio), home.php, 404.php, style.css y los assets que el tema necesite.
 *
 * Reglas:
 *  - El tema "default" es obligatorio (fallback de todo).
 *  - view()/layout()/asset() devuelven rutas ABSOLUTAS del sistema o null,
 *    nunca rutas inventadas: quien llama decide el fallback.
 */
class Theme
{
    private const FALLBACK = 'default';

    private static string $currentTheme = self::FALLBACK;

    /** Ruta absoluta del directorio base de temas. */
    public static function basePath(): string
    {
        return dirname(__DIR__, 2) . '/views/themes';
    }

    /** Ruta absoluta de un tema concreto. */
    public static function themePath(string $theme): string
    {
        return self::basePath() . '/' . $theme;
    }

    public static function exists(string $theme): bool
    {
        return is_dir(self::themePath($theme));
    }

    /** Nombre del tema activo (nunca vacío). */
    public static function getCurrentThemeName(): string
    {
        return self::$currentTheme !== '' ? self::$currentTheme : self::FALLBACK;
    }

    /**
     * Activa un tema tras sanitizarlo; si no existe, usa "default".
     */
    public static function setCurrentTheme(?string $theme): void
    {
        $safe = preg_replace('/[^a-zA-Z0-9_-]/', '', trim((string)($theme ?? '')));

        if ($safe !== '' && self::exists($safe)) {
            self::$currentTheme = $safe;
        } else {
            self::$currentTheme = self::FALLBACK;
        }
    }

    /** Ruta pública relativa al tema activo (para enlaces CSS/JS): views/themes/{nombre} */
    public static function getPath(): string
    {
        return 'views/themes/' . self::getCurrentThemeName();
    }

    /**
     * Resuelve una vista del tema activo con fallback al tema default.
     *
     * @return string|null Ruta absoluta si existe; null si no existe en ningún tema.
     */
    public static function view(string $file): ?string
    {
        $clean = self::sanitizeName($file);
        if ($clean === '') {
            return null;
        }

        $themes = [self::getCurrentThemeName(), self::FALLBACK];

        foreach (array_unique($themes) as $theme) {
            $path = self::themePath($theme) . '/' . $clean;
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /** Layout del tema activo con fallback al default; null si no existe. */
    public static function layout(): ?string
    {
        return self::view('layout.php');
    }

    /**
     * URL pública relativa de un asset del tema (style.css, imágenes…),
     * con fallback al tema default.
     */
    public static function asset(string $assetName): string
    {
        $clean = self::sanitizeName($assetName);
        if ($clean === '') {
            return '';
        }

        $active = self::getPath() . '/' . $clean;
        if (is_file(dirname(__DIR__, 2) . '/' . $active)) {
            return $active;
        }

        return 'views/themes/' . self::FALLBACK . '/' . $clean;
    }

    /** Elimina traversals y caracteres no válidos en nombres de archivo. */
    private static function sanitizeName(string $name): string
    {
        $clean = str_replace(['..', '\\'], ['', '/'], trim($name));
        $clean = ltrim($clean, '/');

        // Sin subdirectorios ni caracteres peligrosos.
        if ($clean === '' || str_contains($clean, '/') || str_contains($clean, "\0")) {
            return '';
        }

        return $clean;
    }
}
