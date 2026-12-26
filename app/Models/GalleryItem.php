<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Acceso a datos de la galería multimedia. */
class GalleryItem
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getAll(): array
    {
        return Database::fetchAll(
            'SELECT g.*, c.name AS category_name, u.username AS uploader
             FROM {gallery_items} g
             LEFT JOIN {categories} c ON g.category_id = c.id
             JOIN {users} u ON g.uploader_id = u.id
             ORDER BY g.created_at DESC'
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO {gallery_items}
                (category_id, uploader_id, title, description, image_path, thumb_path)
             VALUES
                (:category_id, :uploader_id, :title, :description, :image_path, :thumb_path)',
            [
                'category_id'  => $data['category_id'],
                'uploader_id'  => $data['uploader_id'],
                'title'        => $data['title'],
                'description'  => $data['description'],
                'image_path'   => $data['image_path'],
                'thumb_path'   => $data['thumb_path'],
            ]
        );
    }
}
