<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\Menu;

/**
 * Dibuja la barra de menú a partir de los menús guardados en base de datos.
 *
 * Roles de item (tabla menubar_items_role):
 *  - action:      el slug es una ruta interna -> index.php?r={slug}
 *  - custom_link: usa el campo url (solo http/https)
 *  - other:       usa url si la tiene; si no, "#"
 *
 * Campo auth: 0 = visible para todos; >0 = solo visible con sesión iniciada.
 */
class Menubar
{
    /** Muestra los items de los menús con el rol indicado (primary, secondary…). */
    public static function drawMenubarfromRole(string $role = 'primary'): void
    {
        $items = Menu::getItemsByRole($role);
        self::renderItems($items);
    }

    /** Muestra los items de un menubar concreto por su id. */
    public static function drawMenubarfromID(int $id): void
    {
        if ($id <= 0) {
            return;
        }
        $items = Menu::getItemsByMenuId($id);
        self::renderItems($items);
    }

    /**
     * @param array<int, array<string, mixed>> $items
     */
    private static function renderItems(array $items): void
    {
        $currentRoute = Url::currentRoute();

        foreach ($items as $row) {
            $title = trim((string)($row['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $itemSlug = (string)($row['slug'] ?? '');
            $itemRole = strtolower(trim((string)($row['role'] ?? 'other')));
            $auth     = (int)($row['auth'] ?? 0);
            $target   = (string)($row['target'] ?? '');
            $url      = trim((string)($row['url'] ?? ''));

            // Visibilidad según flag de autenticación.
            if ($auth > 0 && !Auth::check()) {
                continue;
            }

            $href = self::buildHref($itemRole, $itemSlug, $url);

            $attrs = '';
            if ($target === '_blank') {
                $attrs = ' target="_blank" rel="noopener noreferrer"';
            } elseif ($target === '_self') {
                $attrs = ' target="_self"';
            }

            $active = ($itemRole === 'action' && $currentRoute === $itemSlug) ? ' class="active"' : '';

            echo '<a href="' . Helpers::e($href) . '"' . $active . $attrs . '>'
                . Helpers::e($title)
                . '</a>';
        }
    }

    private static function buildHref(string $itemRole, string $itemSlug, string $url): string
    {
        if ($itemRole === 'action') {
            // Ruta interna: URL amigable si la ruta existe; si no, "#" (el slug
            // del menú aún no corresponde a ninguna ruta registrada).
            if (preg_match('/^[a-z0-9_-]{1,64}$/', $itemSlug) === 1 && Url::has($itemSlug)) {
                return Url::to($itemSlug);
            }
            return '#';
        }

        // custom_link / other: solo esquemas web seguros o rutas relativas internas.
        if ($url !== '') {
            $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
            if (in_array($scheme, ['http', 'https'], true)) {
                return $url;
            }
            if ($scheme === '' || $scheme === null) {
                return Helpers::url($url);
            }
        }

        return '#';
    }
}
