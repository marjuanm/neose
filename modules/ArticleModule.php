<?php

	/*
    neoSE is a complete rewrite of SePortal, recreating its functionality.
    Original file name: index.php
		Copyright (C) 2026 neoSE & contributors.
    Licensed under GPL-3.0, see the license file on the root project structure for more information.

	*/
	
	declare(strict_types=1);

	namespace Modules;

	use Core\Auth;
	use Core\Database;
	use Core\Helpers;

	class ArticleModule
	{
    
		public static function getPublished(?int $categoryId = null): array
    {
        if ($categoryId) {
            return Database::fetchAll(
                'SELECT a.*, u.username AS author, c.name AS category_name
                 FROM {articles} a
                 JOIN {users} u ON a.author_id = u.id
                 LEFT JOIN {categories} c ON a.category_id = c.id
                 WHERE a.status = ? AND a.category_id = ?
                 ORDER BY a.created_at DESC',
                'si',
                ['published', $categoryId]
            );
        }
        return Database::fetchAll(
            'SELECT a.*, u.username AS author, c.name AS category_name
             FROM {articles} a
             JOIN {users} u ON a.author_id = u.id
             LEFT JOIN {categories} c ON a.category_id = c.id
             WHERE a.status = ?
             ORDER BY a.created_at DESC',
            's',
            ['published']
        );
    }

    public static function getBySlug(string $slug): ?array
    {
        $article = Database::fetchOne(
            'SELECT a.*, u.username AS author, c.name AS category_name
             FROM {articles} a
             JOIN {users} u ON a.author_id = u.id
             LEFT JOIN {categories} c ON a.category_id = c.id
             WHERE a.slug = ? LIMIT 1',
            's',
            [$slug]
        );
        if ($article) {
            Database::query('UPDATE {articles} SET views = views + 1 WHERE id = ?', 'i', [(int)$article['id']]);
            $article['views']++;
        }
        return $article;
    }

    public static function getComments(int $articleId): array
    {
        return Database::fetchAll(
            'SELECT cm.*, u.username
             FROM {comments{} cm
             JOIN {users} u ON cm.user_id = u.id
             WHERE cm.article_id = ?
             ORDER BY cm.created_at ASC',
            'i',
            [$articleId]
        );
    }

    public static function addCommentAjax(): void
    {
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

        Database::query(
            'INSERT INTO {comments} (article_id, user_id, body) VALUES (?, ?, ?)',
            'iis',
            [$articleId, Auth::user()['id'], $body]
        );

        Helpers::jsonResponse([
            'ok' => true,
            'comment' => [
                'username' => Auth::user()['username'],
                'body' => Helpers::e($body),
                'created_at' => date('Y-m-d H:i')
            ]
        ]);
    }

    public static function createArticle(): void
    {
        if (!Auth::isAdmin() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            Helpers::redirect('home');
        }
        if (!Auth::verifyCsrf($_POST['csrf_token'] ?? null)) {
            Helpers::setFlash('danger', 'Token de seguridad inválido.');
            Helpers::redirect('admin_articles');
        }

        $title      = trim((string)($_POST['title'] ?? ''));
        $summary    = trim((string)($_POST['summary'] ?? ''));
        $content    = Helpers::sanitizeHtml((string)($_POST['content'] ?? ''));
        $categoryId = (int)($_POST['category_id'] ?? 0) ?: null;
        $status     = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';

        if ($title === '' || $summary === '' || $content === '') {
            Helpers::setFlash('danger', 'Título, resumen y contenido son obligatorios.');
            Helpers::redirect('admin_articles');
        }

        $slug = Helpers::slugify($title);
        $exists = Database::fetchOne('SELECT id FROM {articles} WHERE slug = ? LIMIT 1', 's', [$slug]);
        if ($exists) {
            $slug .= '-' . random_int(100, 999);
        }

        Database::query(
            'INSERT INTO {articles} (category_id, author_id, title, slug, summary, content, status) VALUES (?, ?, ?, ?, ?, ?, ?)',
            'iisssss',
            [$categoryId, Auth::user()['id'], $title, $slug, $summary, $content, $status]
        );

        Helpers::setFlash('success', 'Artículo creado correctamente.');
        Helpers::redirect('admin_articles');
    }

    public static function deleteArticle(int $id): void
    {
        if (!Auth::isAdmin()) {
            Helpers::redirect('home');
        }
        Database::query('DELETE FROM {articles} WHERE id = ?', 'i', [$id]);
        Helpers::setFlash('success', 'Artículo eliminado.');
        Helpers::redirect('admin_articles');
    }
}
