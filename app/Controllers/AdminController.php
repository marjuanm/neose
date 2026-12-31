<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\View;
use App\Models\Article;
use App\Models\Category;

/** Panel de administración de artículos. */
class AdminController
{
    /** @param array<string, mixed> $ctx */
    public static function articles(array &$ctx): void
    {
        if (!Auth::isAdmin()) {
            Helpers::redirect('home');
        }

        if (Helpers::isPost()) {
            self::processCreate();
        }

        $ctx['pageTitle']   = 'Gestión de Artículos - neoSE';
        $ctx['categories']  = Category::getByType('article');
        $ctx['allArticles'] = Article::getAllWithCategory();
        $ctx['view']        = View::shared('dashboard/admin_articles') ?? '';
    }

    /**
     * Elimina un artículo (ruta action: admin_article_delete).
     * Requiere POST + CSRF (ya no se borra por GET).
     *
     * @param array<string, mixed> $ctx
     */
    public static function deleteArticle(array &$ctx): void
    {
        if (!Auth::isAdmin() || !Helpers::isPost()) {
            Helpers::redirect('home');
        }
        if (!Auth::verifyCsrf($_POST['csrf_token'] ?? null)) {
            Helpers::setFlash('danger', 'Token de seguridad inválido.');
            Helpers::redirect('admin_articles');
        }

        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            Article::delete($id);
            Helpers::setFlash('success', 'Artículo eliminado.');
        } else {
            Helpers::setFlash('danger', 'Artículo no válido.');
        }

        Helpers::redirect('admin_articles');
    }

    private static function processCreate(): void
    {
        if (!Auth::verifyCsrf($_POST['csrf_token'] ?? null)) {
            Helpers::setFlash('danger', 'Token de seguridad inválido.');
            Helpers::redirect('admin_articles');
        }

        $title      = Helpers::postString('title');
        $summary    = Helpers::postString('summary');
        $content    = Helpers::sanitizeHtml((string)($_POST['content'] ?? ''));
        $categoryId = (int)(($_POST['category_id'] ?? '') ?: 0) ?: null;
        $status     = (($_POST['status'] ?? 'published') === 'draft') ? 'draft' : 'published';

        if ($title === '' || $summary === '' || $content === '') {
            Helpers::setFlash('danger', 'Título, resumen y contenido son obligatorios.');
            Helpers::redirect('admin_articles');
        }

        $slug = Helpers::slugify($title);
        if (Article::slugExists($slug)) {
            $slug .= '-' . random_int(100, 999);
        }

        /** @var array<string, mixed> $user */
        $user = Auth::user() ?? [];

        Article::create([
            'category_id' => $categoryId,
            'author_id'   => (int)($user['id'] ?? 0),
            'title'       => $title,
            'slug'        => $slug,
            'summary'     => $summary,
            'content'     => $content,
            'status'      => $status,
        ]);

        Helpers::setFlash('success', 'Artículo creado correctamente.');
        Helpers::redirect('admin_articles');
    }
}
