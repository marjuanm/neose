<?php

declare(strict_types=1);

/*
 neoSE — Prueba de humo (sin BD).
 Uso: php tests/smoke.php
 Comprueba: autoload, registro de rutas y saneado de HTML.
*/

require dirname(__DIR__) . '/autoload.php';

use App\Core\Helpers;
use App\Core\Router;
use App\Core\Theme;
use App\Core\View;

$failures = 0;

function check(bool $ok, string $label): void
{
    global $failures;
    if ($ok) {
        echo "  ✔ {$label}\n";
    } else {
        echo "  ✘ {$label}\n";
        $failures++;
    }
}

echo "== 1. Autoload + Router ==\n";
$router = new Router();
require dirname(__DIR__) . '/routes.php';

$expected = [
    'home', 'article', 'login', 'register', 'logout', 'profile',
    'admin_articles', 'admin_article_delete', 'comment_add',
    'downloads', 'downloads_upload', 'download_file',
    'gallery', 'gallery_upload',
];
foreach ($expected as $r) {
    check($router->has($r), "ruta '{$r}' registrada");
}
$ctx = [];
check($router->dispatch('ruta-inexistente', $ctx) === false, 'dispatch devuelve false en ruta inexistente');
check($ctx === [], 'dispatch no modifica el contexto en ruta inexistente');

echo "== 2. sanitizeHtml (anti-XSS) ==\n";
$cases = [
    ['<p onclick="alert(1)">hola</p>', '<p>hola</p>'],
    ['<img src=x onerror=alert(1)>', ''],
    ['<a href="javascript:alert(1)">x</a>', '<a>x</a>'],
    ['<a href="#" onclick=alert(1)>y</a>', '<a href="#">y</a>'],
    ['<script>alert(1)</script>', ''],
    ['<a href="data:text/html,<script>1</script>">d</a>', '<a>d</a>'],
    ['<p style="color:red">s</p>', '<p>s</p>'],
];
foreach ($cases as [$input, $expectedOut]) {
    $out = Helpers::sanitizeHtml($input);
    check($out === $expectedOut, "'{$input}' => '{$out}'");
}
$blank = Helpers::sanitizeHtml('<a href="https://example.com" target="_blank">z</a>');
check(str_contains($blank, 'rel="noopener noreferrer"'), 'target=_blank añade rel=noopener: ' . $blank);

echo "== 3. Theme / View ==\n";
Theme::setCurrentTheme('community');
check(Theme::getCurrentThemeName() === 'community', 'tema community activo');
check(Theme::view('home.php') !== null && str_contains((string)Theme::view('home.php'), 'community'), 'vista home.php resuelta en community');
check(Theme::view('noexiste.php') === null, 'vista inexistente devuelve null');
check(Theme::layout() !== null && str_contains((string)Theme::layout(), 'community'), 'layout resuelto en community');
Theme::setCurrentTheme('tema-inventado');
check(Theme::getCurrentThemeName() === 'default', 'tema inexistente cae a default');
check(View::shared('site/article') !== null, 'vista compartida site/article existe');
check(View::shared('auth/login') !== null, 'vista compartida auth/login existe');
check(View::shared('dashboard/admin_articles') !== null, 'vista compartida dashboard/admin_articles existe');
check(View::shared('errors/404') !== null, 'vista compartida errors/404 existe');

echo "== 4. CSRF endurecido ==\n";
// Sin sesión: verifyCsrf debe rechazar cualquier token (incluido vacío).
check(App\Core\Auth::verifyCsrf('') === false, 'CSRF rechaza token vacío sin sesión');
check(App\Core\Auth::verifyCsrf(null) === false, 'CSRF rechaza null sin sesión');

echo "== 5. URLs amigables ==\n";
use App\Core\Url;

Url::setBase('');
check(Url::to('home') === '/home', "Url::to('home') === '/home'");
check(Url::to('article', ['slug' => 'hola-mundo']) === '/article/hola-mundo', 'Url::to article con slug');
check(Url::to('download_file', ['id' => 5]) === '/download/5', 'Url::to download/{id}');
check(Url::to('admin_articles') === '/admin/articles', 'Url::to admin/articles');
check(Url::to('home', ['cat' => 3]) === '/home?cat=3', 'parámetro extra va a query string');
check(str_contains(Url::to('ruta-fantasma'), 'index.php?r=ruta-fantasma'), 'ruta desconocida cae a legacy');
check(str_contains(Url::to('article'), 'index.php?r=article'), 'falta parámetro obligatorio -> legacy');

$r = Url::resolve('/article/hola-mundo');
check($r !== null && $r['route'] === 'article' && $r['params']['slug'] === 'hola-mundo', 'resolve /article/{slug}');
$r = Url::resolve('/');
check($r !== null && $r['route'] === 'home', 'resolve "/" -> home');
$r = Url::resolve('/admin/articles/delete');
check($r !== null && $r['route'] === 'admin_article_delete', 'resolve /admin/articles/delete');
$r = Url::resolve('/download/42');
check($r !== null && $r['route'] === 'download_file' && $r['params']['id'] === '42', 'resolve /download/42');
check(Url::resolve('/no/existe') === null, 'resolve path desconocido -> null');
check(Url::resolve('/article/bad%20slug!') === null, 'resolve rechaza slug inválido');

Url::setBase('/neoSE');
check(Url::to('login') === '/neoSE/login', 'base_url /neoSE en generación');
$r = Url::resolve('/neoSE/login');
check($r !== null && $r['route'] === 'login', 'base_url /neoSE en resolución');
check(Url::resolve('/otro/login') === null, 'path fuera de base_url -> null');
Url::setBase('');

$_SERVER['REQUEST_URI'] = '/article/x';
check(Url::currentRoute() === 'article', 'currentRoute desde REQUEST_URI');

echo "\n";
if ($failures === 0) {
    echo "TODO OK — humo superado.\n";
    exit(0);
}
echo "{$failures} FALLOS.\n";
exit(1);
