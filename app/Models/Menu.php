<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Acceso a datos del menubar (menús definidos en base de datos). */
class Menu
{
    private const SELECT_ITEMS = 'SELECT i.slug, i.title, ir.slug AS role, i.target, i.auth, i.url, i.position
         FROM {menubar_items} i
         JOIN {menubar} mb ON mb.id = i.parent_id
         JOIN {menubar_role} mr ON mr.id = mb.role
         JOIN {menubar_items_role} ir ON ir.id = i.role';

    /**
     * Items de menús asociados a un rol de menú (primary, secondary, other…).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getItemsByRole(string $roleSlug): array
    {
        return Database::fetchAll(
            self::SELECT_ITEMS . '
             WHERE mr.slug = :role
             ORDER BY i.position ASC',
            ['role' => $roleSlug]
        );
    }

    /**
     * Items de un menubar concreto por su id.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getItemsByMenuId(int $menuId): array
    {
        return Database::fetchAll(
            self::SELECT_ITEMS . '
             WHERE mb.id = :menu_id
             ORDER BY i.position ASC',
            ['menu_id' => $menuId]
        );
    }
}
