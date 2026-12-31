<?php

declare(strict_types=1);

/*
 neoSE — Front controller.

 neoSE es una reescritura completa de SePortal, recreando su funcionalidad.
 Archivo original: index.php
 Copyright (C) 2026 neoSE & contributors.
 Licensed under GPL-3.0, ver el archivo LICENSE en la raíz del proyecto.

 Este archivo es deliberadamente delgado (KISS):
  bootstrap.php ->autoload, instalación, config, base de URLs, tema, sesión, BD
  routes.php    -> registro de rutas (con su URL amigable)
  App\Core\Router -> despacho
  App\Core\Url    -> resolución/generación de URLs
  App\Core\View   -> renderizado (contenido + layout del tema)

 Resolución de petición:
  1. URL amigable: la ruta se deduce del PATH (ej: /article/hola -> article + slug).
  2. Fallback legacy: ?r=nombre (útil si el servidor no tiene mod_rewrite).
*/

use App\Core\Router;
use App\Core\Theme;
use App\Core\Url;
use App\Core\View;

require __DIR__ . '/bootstrap.php';

// --- Router + rutas (registra también los patrones de URL) -----------------------
$router = new Router();
require __DIR__ . '/routes.php';

// --- Contexto de vista (aislado, sin variables sueltas en el scope global) ----------
$ctx = [
    'view'        => '',
    'pageTitle'   => '',
    'activeCat'   => null,
    'categories'  => [],
    'articles'    => [],
    'article'     => null,
    'comments'    => [],
    'downloads'   => [],
    'gallery'     => [],
    'items'       => [],
    'allArticles' => [],
];

// --- Resolución de la ruta -------------------------------------------------------------
$route  = null;
$params = [];

$resolved = Url::resolve((string)($_SERVER['REQUEST_URI'] ?? ''));
if ($resolved !== null) {
    // 1. URL amigable.
    $route  = $resolved['route'];
    $params = $resolved['params'];
} elseif (isset($_GET['r'])) {
    // 2. Fallback legacy: index.php?r=...
    $legacy = strtolower(trim((string)$_GET['r']));
    if (preg_match('/^[a-z0-9_-]{1,64}$/', $legacy) === 1) {
        $route = $legacy;
    }
}

// --- Despacho -------------------------------------------------------------------------
if ($route !== null && $router->has($route)) {
    $ctx = array_merge($ctx, $params); // {slug}, {id}, … disponibles en el controlador/vista

    try {
        $router->dispatch($route, $ctx);
    } catch (Throwable $e) {
        error_log("neoSE route error [{$route}]: " . $e->getMessage());
        http_response_code(500);
        exit('<h1>Error interno del servidor</h1><p>Se produjo un error inesperado al procesar la petición.</p>');
    }
} else {
    // Ruta/path desconocido.
    // Compatibilidad legacy: ?r=algo puede apuntar a una vista del tema (algo.php).
    $themeView = $route !== null ? Theme::view($route . '.php') : null;

    if ($themeView !== null) {
        $ctx['view'] = $themeView;
    } else {
        // 404 real (status HTTP correcto).
        http_response_code(404);
        $ctx['pageTitle'] = '404 - Página no encontrada - neoSE';
        $ctx['view']      = Theme::view('404.php') ?? View::shared('errors/404') ?? '';
    }
}

// --- Render: contenido + layout del tema ----------------------------------------------
View::renderPage($ctx);
