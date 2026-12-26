<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Acceso a datos de artículos. */
class Article
{
    private const SELECT_BASE = 'SELECT a.*, u.username AS author, c.name AS category_name
         FROM {articles} a
         JOIN {users} u ON a.author_id = u.id
         LEFT JOIN {categories} c ON a.category_id = c.id';

    /**
     * Artículos publicados, opcionalmente filtrados por categoría.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getPublished(?int $categoryId = null): array
    {
        if ($categoryId !== null && $categoryId > 0) {
            return Database::fetchAll(
                self::SELECT_BASE . '
                 WHERE a.status = :status AND a.category_id = :category
                 ORDER BY a.created_at DESC',
                ['status' => 'published', 'category' => $categoryId]
            );
        }

        return Database::fetchAll(
            self::SELECT_BASE . '
             WHERE a.status = :status
             ORDER BY a.created_at DESC',
            ['status' => 'published']
        );
    }

    /** @return array<string, mixed>|null */
    public static function getBySlug(string $slug): ?array
    {
        return Database::fetchOne(
            self::SELECT_BASE . ' WHERE a.slug = :slug LIMIT 1',
            ['slug' => $slug]
        );
    }

    public static function getById(int $id): ?array
    {
        return Database::fetchOne(
            self::SELECT_BASE . ' WHERE a.id = :id LIMIT 1',
            ['id' => $id]
        );
    }

    public static function incrementViews(int $id): void
    {
        Database::execute(
            'UPDATE {articles} SET views = views + 1 WHERE id = :id',
            ['id' => $id]
        );
    }

    /**
     * Listado completo para el panel de administración (incluye borradores).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getAllWithCategory(): array
    {
        return Database::fetchAll(
            'SELECT a.*, c.name AS category_name
             FROM {articles} a
             LEFT JOIN {categories} c ON a.category_id = c.id
             ORDER BY a.created_at DESC'
        );
    }

    /**
     * Crea un artículo.
     *
     * @param array<string, mixed> $data
     */
    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO {articles} (category_id, author_id, title, slug, summary, content, status)
             VALUES (:category_id, :author_id, :title, :slug, :summary, :content, :status)',
            [
                'category_id' => $data['category_id'],
                'author_id'   => $data['author_id'],
                'title'       => $data['title'],
                'slug'        => $data['slug'],
                'summary'     => $data['summary'],
                'content'     => $data['content'],
                'status'      => $data['status'],
            ]
        );
    }

    public static function slugExists(string $slug): bool
    {
        return Database::fetchOne(
            'SELECT id FROM {articles} WHERE slug = :slug LIMIT 1',
            ['slug' => $slug]
        ) !== null;
    }

    public static function delete(int $id): void
    {
        Database::execute('DELETE FROM {articles} WHERE id = :id', ['id' => $id]);
    }
}
