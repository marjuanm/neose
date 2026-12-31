<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Acceso a datos del gestor de descargas. */
class Download
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getAll(): array
    {
        return Database::fetchAll(
            'SELECT d.*, c.name AS category_name, u.username AS uploader
             FROM {downloads} d
             LEFT JOIN {categories} c ON d.category_id = c.id
             JOIN {users} u ON d.uploader_id = u.id
             ORDER BY d.created_at DESC'
        );
    }

    /** @return array<string, mixed>|null */
    public static function getById(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT * FROM {downloads} WHERE id = :id LIMIT 1',
            ['id' => $id]
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO {downloads}
                (category_id, uploader_id, title, description, file_path, original_name, file_size, access_level)
             VALUES
                (:category_id, :uploader_id, :title, :description, :file_path, :original_name, :file_size, :access_level)',
            [
                'category_id'  => $data['category_id'],
                'uploader_id'  => $data['uploader_id'],
                'title'        => $data['title'],
                'description'  => $data['description'],
                'file_path'    => $data['file_path'],
                'original_name' => $data['original_name'],
                'file_size'    => $data['file_size'],
                'access_level' => $data['access_level'],
            ]
        );
    }

    public static function incrementCount(int $id): void
    {
        Database::execute(
            'UPDATE {downloads} SET download_count = download_count + 1 WHERE id = :id',
            ['id' => $id]
        );
    }
}
