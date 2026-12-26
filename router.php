<?php

declare(strict_types=1);

/*
 neoSE — Router para el servidor de desarrollo de PHP.

 Uso (solo desarrollo local; en producción se usa .htaccess/nginx):
   php -S localhost:8000 router.php

 Sirve archivos estáticos reales, permite los front controllers
 (index.php, install/, upgrade/) y manda todo lo demás al front controller.
 Los PHP internos (app/, config/, views/) se bloquean, como haría el .htaccess.
*/

$path       = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$normalized = '/' . trim($path, '/');

// Front controllers permitidos.
$allowedPhp = ['', '/index.php', '/install/index.php', '/upgrade/index.php'];

if (in_array($normalized, $allowedPhp, true) && is_file(__DIR__ . $normalized)) {
    require __DIR__ . $normalized;
    return true;
}

if ($normalized !== '/' && is_file(__DIR__ . $normalized)) {
    $ext = strtolower(pathinfo($normalized, PATHINFO_EXTENSION));

    // PHP no permitido por URL (equivalente al deny de app/, config/, views/).
    if ($ext === 'php') {
        http_response_code(403);
        echo 'Forbidden';
        return true;
    }

    // Estático real (css, js, imágenes…): lo sirve el servidor embebido.
    return false;
}

// Directorio con index propio (install/, upgrade/).
if (is_dir(__DIR__ . $normalized) && is_file(__DIR__ . $normalized . '/index.php')) {
    require __DIR__ . $normalized . '/index.php';
    return true;
}

// Todo lo demás -> front controller (URLs amigables).
require __DIR__ . '/index.php';
