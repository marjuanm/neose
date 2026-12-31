<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Acceso a datos de comentarios. */
class Comment
{
    /**
     * Comentarios de un artículo, más antiguos primero.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getByArticle(int $articleId): array
    {
        return Database::fetchAll(
            'SELECT cm.*, u.username
             FROM {comments} cm
             JOIN {users} u ON cm.user_id = u.id
             WHERE cm.article_id = :article_id
             ORDER BY cm.created_at ASC',
            ['article_id' => $articleId]
        );
    }

    public static function create(int $articleId, int $userId, string $body): int
    {
        return Database::insert(
            'INSERT INTO {comments} (article_id, user_id, body)
             VALUES (:article_id, :user_id, :body)',
            ['article_id' => $articleId, 'user_id' => $userId, 'body' => $body]
        );
    }
}
