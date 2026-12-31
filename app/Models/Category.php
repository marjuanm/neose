<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Acceso a datos de categorías. */
class Category
{
    /**
     * Categorías de un tipo (article | download | gallery).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getByType(string $type): array
    {
        return Database::fetchAll(
            'SELECT id, name, slug, type FROM {categories} WHERE type = :type ORDER BY name ASC',
            ['type' => $type]
        );
    }
}
