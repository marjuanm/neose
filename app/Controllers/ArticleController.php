<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use App\Models\Article;
use App\Models\Comment;

/** Acciones AJAX sobre artículos (comentarios). */
class ArticleController
{
    /**
     * Añade un comentario vía fetch/API (ruta action: comment_add).
     * Responde siempre JSON.
     *
     * @param array<string, mixed> $ctx
     */
    public static function commentAdd(array &$ctx): void
    {
        if (!Helpers::isPost()) {
            Helpers::jsonResponse(['ok' => false, 'error' => 'Método no permitido.'], 405);
        }
        if (!Auth::check()) {
            Helpers::jsonResponse(['ok' => false, 'error' => 'Debes iniciar sesión para comentar.'], 401);
        }
        if (!Auth::verifyCsrf($_POST['csrf_token'] ?? null)) {
            Helpers::jsonResponse(['ok' => false, 'error' => 'Token CSRF inválido.'], 403);
        }

        $articleId = (int)($_POST['article_id'] ?? 0);
        $body      = trim((string)($_POST['body'] ?? ''));

        if ($articleId <= 0 || $body === '') {
            Helpers::jsonResponse(['ok' => false, 'error' => 'El comentario no puede estar vacío.'], 400);
        }
        if (mb_strlen($body) > 5000) {
            Helpers::jsonResponse(['ok' => false, 'error' => 'El comentario es demasiado largo.'], 400);
        }
        if (Article::getById($articleId) === null) {
            Helpers::jsonResponse(['ok' => false, 'error' => 'El artículo no existe.'], 404);
        }

        /** @var array<string, mixed> $user */
        $user = Auth::user() ?? [];

        Comment::create($articleId, (int)($user['id'] ?? 0), $body);

        Helpers::jsonResponse([
            'ok'      => true,
            'comment' => [
                'username'   => (string)($user['username'] ?? ''),
                'body'       => Helpers::e($body),
                'created_at' => date('Y-m-d H:i'),
            ],
        ]);
    }
}
