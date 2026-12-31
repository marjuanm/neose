<?php

declare(strict_types=1);

/*
 neoSE — Verificación CLI: creación de artículo con acentos UTF-8 reales.
 Uso: php tests/cli_article.php  (requiere BD configurada en config/config.php)
*/

require dirname(__DIR__) . '/autoload.php';

use App\Core\Database;
use App\Models\Article;
use App\Models\Comment;
use App\Models\User;

$config = require dirname(__DIR__) . '/config/config.php';
Database::connect($config['db'], (string)($config['tables_prefix'] ?? ''));

$admin = User::findByIdentity('smokeadmin');
if ($admin === null) {
    echo "SKIP: ejecuta primero el instalador (usuario smokeadmin no existe).\n";
    exit(0);
}

$slug = 'verificacion-utf8-' . bin2hex(random_bytes(4));

$id = Article::create([
    'category_id' => 1,
    'author_id'   => (int)$admin['id'],
    'title'       => 'Artículo con acentos: decisión naïve',
    'slug'        => $slug,
    'summary'     => 'Resumen con ñ y tildes',
    'content'     => '<p>Contenido con <strong>negrita</strong> y enlace <a href="https://ejemplo.es">web</a>.</p>',
    'status'      => 'published',
]);

$fetched = Article::getBySlug($slug);
echo 'insert id: ', $id, "\n";
echo 'titulo leido: ', $fetched['title'] ?? '(null)', "\n";
echo 'resumen leido: ', $fetched['summary'] ?? '(null)', "\n";

$ok = $fetched !== null
    && $fetched['title'] === 'Artículo con acentos: decisión naïve'
    && $fetched['summary'] === 'Resumen con ñ y tildes';

// Comentario UTF-8
$cid = Comment::create($id, (int)$admin['id'], 'Comentario con ñ y acentos: acción');
$comments = Comment::getByArticle($id);
echo 'comentario leido: ', $comments[0]['body'] ?? '(null)', "\n";
$ok = $ok && ($comments[0]['body'] ?? '') === 'Comentario con ñ y acentos: acción';

// Limpieza
Article::delete($id);
echo "cleanup: artículo eliminado\n";

echo $ok ? "UTF-8 OK\n" : "UTF-8 FALLÓ\n";
exit($ok ? 0 : 1);
