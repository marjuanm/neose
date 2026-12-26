<?php

declare(strict_types=1);

/*
 neoSE — Registro de rutas.

 Este archivo se incluye desde index.php con una variable $router (App\Core\Router)
 ya instanciada. Cada entrada conecta una ruta con su controlador y su URL amigable.

 Convenciones:
  - handler: callable [Controlador::class, 'metodo'] que recibe array &$ctx.
  - path:    patrón de URL amigable (ej: "article/{slug}" -> /article/hola-mundo).
             Los {param} se inyectan en $ctx. Por defecto, el patrón = nombre de ruta.
  - action:  true -> la ruta NO renderiza vista (logout, uploads, JSON…).

 URLs resultantes (con base_url vacío):
   /                      -> home
   /home                  -> home
   /article/{slug}        -> article
   /downloads             -> downloads
   /downloads/upload      -> downloads_upload (POST)
   /download/{id}         -> download_file
   /gallery               -> gallery
   /gallery/upload        -> gallery_upload (POST)
   /login /register /logout /profile
   /admin/articles        -> admin_articles (GET/POST)
   /admin/articles/delete -> admin_article_delete (POST)
   /comment               -> comment_add (POST, AJAX)
*/

use App\Controllers\AdminController;
use App\Controllers\ArticleController;
use App\Controllers\AuthController;
use App\Controllers\DownloadController;
use App\Controllers\GalleryController;
use App\Controllers\HomeController;
use App\Core\Router;

/** @var Router $router */

// --- Público -----------------------------------------------------------------
$router->register('home', [
    'handler' => [HomeController::class, 'index'],
    'path'    => 'home',
]);

$router->register('article', [
    'handler' => [HomeController::class, 'article'],
    'path'    => 'article/{slug}',
]);

$router->register('downloads', [
    'handler' => [DownloadController::class, 'index'],
    'path'    => 'downloads',
]);

$router->register('gallery', [
    'handler' => [GalleryController::class, 'index'],
    'path'    => 'gallery',
]);

// --- Autenticación -------------------------------------------------------------
$router->register('login', [
    'handler' => [AuthController::class, 'login'],
    'path'    => 'login',
]);

$router->register('register', [
    'handler' => [AuthController::class, 'register'],
    'path'    => 'register',
]);

$router->register('profile', [
    'handler' => [AuthController::class, 'profile'],
    'path'    => 'profile',
]);

$router->register('logout', [
    'handler' => [AuthController::class, 'logout'],
    'path'    => 'logout',
    'action'  => true,
]);

// --- Artículos (admin + AJAX) ----------------------------------------------------
$router->register('admin_articles', [
    'handler' => [AdminController::class, 'articles'],
    'path'    => 'admin/articles',
]);

$router->register('admin_article_delete', [
    'handler' => [AdminController::class, 'deleteArticle'],
    'path'    => 'admin/articles/delete',
    'action'  => true,
]);

$router->register('comment_add', [
    'handler' => [ArticleController::class, 'commentAdd'],
    'path'    => 'comment',
    'action'  => true,
]);

// --- Descargas ----------------------------------------------------------------------
$router->register('downloads_upload', [
    'handler' => [DownloadController::class, 'upload'],
    'path'    => 'downloads/upload',
    'action'  => true,
]);

$router->register('download_file', [
    'handler' => [DownloadController::class, 'file'],
    'path'    => 'download/{id}',
    'action'  => true,
]);

// --- Galería ----------------------------------------------------------------------------
$router->register('gallery_upload', [
    'handler' => [GalleryController::class, 'upload'],
    'path'    => 'gallery/upload',
    'action'  => true,
]);

// --- Aquí se registrarían las rutas de plugins (content/plugins/) --------------------
