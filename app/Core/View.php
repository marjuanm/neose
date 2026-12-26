<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Motor de plantillas mínimo: renderiza archivos PHP con variables
 * extraídas al alcance local (EXTR_SKIP, sin pisar variables internas).
 */
class View
{
    /** Directorio absoluto de vistas compartidas. */
    public static function basePath(): string
    {
        return dirname(__DIR__, 2) . '/views';
    }

    /**
     * Resuelve una vista compartida (views/{ruta}.php).
     *
     * @param string $relative Ruta relativa sin extensión, ej: "site/article".
     * @return string|null Ruta absoluta si el archivo existe.
     */
    public static function shared(string $relative): ?string
    {
        $clean = str_replace(['..', '\\'], ['', '/'], trim($relative));
        $clean = ltrim($clean, '/');

        if ($clean === '' || str_contains($clean, "\0")) {
            return null;
        }

        $path = self::basePath() . '/' . $clean;
        if (!str_ends_with($path, '.php')) {
            $path .= '.php';
        }

        return is_file($path) ? $path : null;
    }

    /**
     * Renderiza un archivo de vista y devuelve su salida como string.
     *
     * @param array<string, mixed> $vars
     */
    public static function renderFile(string $path, array $vars): string
    {
        ob_start();
        try {
            extract($vars, EXTR_SKIP);
            require $path;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string)ob_get_clean();
    }

    /**
     * Renderiza una página completa: contenido + layout del tema activo.
     * Si falta el layout, emite el contenido sin envoltura (nunca fatal).
     *
     * @param array<string, mixed> $ctx
     */
    public static function renderPage(array $ctx): void
    {
        $viewPath = (string)($ctx['view'] ?? '');

        if ($viewPath === '' || !is_file($viewPath)) {
            http_response_code(500);
            echo '<h1>Plantilla no encontrada</h1><p>La vista solicitada no existe. Revisa la instalación de neoSE (vistas y temas).</p>';
            return;
        }

        $content = self::renderFile($viewPath, $ctx);

        $layout = Theme::layout();
        if ($layout === null) {
            // No hay layout en ningún tema: salida directa del contenido.
            echo $content;
            return;
        }

        echo self::renderFile($layout, array_merge($ctx, ['content' => $content]));
    }
}
