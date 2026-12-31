<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Helpers;
use App\Core\Theme;
use App\Core\View;
use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;

/** Portada y lectura de artículos. */
class HomeController
{
    /** @param array<string, mixed> $ctx */
    public static function index(array &$ctx): void
    {
        $activeCat          = isset($_GET['cat']) ? (int)$_GET['cat'] : null;
        $ctx['activeCat']   = $activeCat;
        $ctx['categories']  = Category::getByType('article');
        $ctx['articles']    = Article::getPublished($activeCat);

        // Theme::view() ya aplica fallback al tema "default".
        $ctx['view'] = Theme::view('home.php') ?? '';
    }

    /** @param array<string, mixed> $ctx */
    public static function article(array &$ctx): void
    {
        // {slug} viene de la URL amigable /article/{slug}; fallback legacy ?r=article&slug=…
        $slug    = trim((string)($ctx['slug'] ?? $_GET['slug'] ?? ''));
        $article = $slug !== '' ? Article::getBySlug($slug) : null;

        if ($article === null) {
            Helpers::setFlash('danger', 'Artículo no encontrado.');
            Helpers::redirect('home');
        }

        Article::incrementViews((int)$article['id']);
        $article['views'] = (int)$article['views'] + 1;

        $ctx['pageTitle'] = $article['title'] . ' - neoSE';
        $ctx['article']   = $article;
        $ctx['comments']  = Comment::getByArticle((int)$article['id']);
        $ctx['view']      = View::shared('site/article') ?? '';
    }
}
