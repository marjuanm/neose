<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Funciones de uso general: escapado, URLs, slugs, saneado de HTML,
 * respuestas JSON, redirecciones y mensajes flash.
 */
class Helpers
{
    /** Escapa texto para salida HTML segura. */
    public static function e(?string $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Configuración de la aplicación (cacheada por request).
     *
     * @return array<string, mixed>
     */
    public static function config(): array
    {
        static $config = null;
        if ($config === null) {
            $configFile = dirname(__DIR__, 2) . '/config/config.php';
            $config     = is_file($configFile) ? require $configFile : [];
        }
        return is_array($config) ? $config : [];
    }

    /**
     * URL pública de un archivo/ruta relativa (assets, favicon, etc.).
     * Para URLs de rutas del sistema usar Url::to().
     */
    public static function url(string $path = ''): string
    {
        $path = ltrim($path, '/');
        return Url::base() . ($path !== '' ? '/' . $path : '');
    }

    public static function slugify(string $text): string
    {
        $text = mb_strtolower(trim($text), 'UTF-8');
        $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);
        return trim((string)$text, '-') ?: 'item-' . time();
    }

    /**
     * Saneado robusto de HTML básico para artículos.
     *
     * Estrategia (defensa en profundidad):
     *  1. Se eliminan por completo los bloques <script> y <style> (contenido incluido).
     *  2. strip_tags con lista blanca de etiquetas.
     *  3. Se REESCRIBEN todas las etiquetas permitidas eliminando TODOS sus
     *     atributos, salvo href en <a> (y target=_blank con rel noopener).
     *     Esto elimina event handlers con o sin comillas (onerror=alert(1)).
     *  4. Los href se rechazan si usan esquemas peligrosos (javascript:, data:, vbscript:).
     */
    public static function sanitizeHtml(string $html): string
    {
        // 0. Eliminar bloques completos de script/style (strip_tags dejaría su texto interno).
        $clean = preg_replace('#<script\b[^>]*>.*?</script\s*>#is', '', $html) ?? $html;
        $clean = preg_replace('#<style\b[^>]*>.*?</style\s*>#is', '', $clean) ?? $clean;

        $allowedTags = '<p><br><strong><b><em><i><u><ul><ol><li><h3><h4><blockquote><a><code><pre>';
        $clean = strip_tags($clean, $allowedTags);

        $clean = preg_replace_callback(
            '/<\/?([a-zA-Z][a-zA-Z0-9]*)(\s[^>]*)?\/?>/',
            static function (array $m): string {
                $tag      = strtolower($m[1]);
                $isClose  = $m[0][1] === '/';
                $attrBlob = $m[2] ?? '';

                if ($tag === 'br') {
                    return '<br>';
                }

                if ($isClose) {
                    return '</' . $tag . '>';
                }

                if ($tag !== 'a') {
                    // Cualquier otro atributo (style, on*, class…) se descarta.
                    return '<' . $tag . '>';
                }

                // Solo <a>: reconstruir con href seguro + target controlado.
                $href = '';
                if (preg_match('/href\s*=\s*(?:(["\'])(.*?)\1|([^\s>]+))/i', $attrBlob, $hm) === 1) {
                    $href = trim($hm[2] !== '' ? $hm[2] : ($hm[3] ?? ''));
                }

                if ($href !== '' && preg_match('#^\s*(javascript|vbscript|data)\s*:#i', $href) === 1) {
                    $href = '';
                }

                $out = '<a';
                if ($href !== '') {
                    $out .= ' href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '"';
                }
                if (preg_match('/target\s*=\s*(["\']?)_blank\1/i', $attrBlob) === 1) {
                    $out .= ' target="_blank" rel="noopener noreferrer"';
                }
                return $out . '>';
            },
            $clean
        );

        return (string)$clean;
    }

    public static function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i     = 0;
        $size  = (float)$bytes;
        while ($size >= 1024 && $i < count($units) - 1) {
            $size /= 1024;
            $i++;
        }
        return round($size, 2) . ' ' . $units[$i];
    }

    public static function jsonResponse(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /** Redige a una ruta del sistema usando su URL amigable. */
    public static function redirect(string $route): void
    {
        header('Location: ' . Url::to($route));
        exit;
    }

    public static function setFlash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    /** @return array{type: string, message: string}|null */
    public static function getFlash(): ?array
    {
        if (!empty($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $flash;
        }
        return null;
    }

    /** Método HTTP de la petición actual. */
    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    /** true si la petición es POST. */
    public static function isPost(): bool
    {
        return self::method() === 'POST';
    }

    /** Lee un parámetro POST como string recortado. */
    public static function postString(string $key): string
    {
        return trim((string)($_POST[$key] ?? ''));
    }
}
