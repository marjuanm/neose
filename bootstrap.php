<?php

declare(strict_types=1);

/*
 neoSE — Arranque de la aplicación.

 Secuencia:
  1. Autoload (App\ -> app/).
  2. Comprobación de instalación: si neoSE no está instalado,
     redirige a /install/index.php (app/Actions/Install).
  3. Carga de config, tema activo, sesión y conexión PDO.

 Devuelve el array de configuración.
*/

use App\Core\Auth;
use App\Core\Database;
use App\Core\Theme;
use App\Core\Url;

// Errores siempre al log, nunca al navegador.
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require_once __DIR__ . '/autoload.php';

// --- Comprobación de instalación -------------------------------------------
$configFile = __DIR__ . '/config/config.php';
$lockFile   = __DIR__ . '/config/installed.lock';

if (!is_file($configFile) || !is_file($lockFile)) {
    // Redirección al instalador respetando base_url (subcarpeta, ej: /neoSE).
    $target = 'install/index.php';
    if (is_file($configFile)) {
        $pending = require $configFile;
        if (is_array($pending)) {
            $base = Url::normalizeBase((string)($pending['base_url'] ?? ''));
            if ($base !== '') {
                $target = $base . '/install/index.php';
            }
        }
    }
    header('Location: ' . $target);
    exit;
}

$config = require $configFile;
if (!is_array($config)) {
    http_response_code(500);
    exit('<h1>Error de configuración</h1><p>config/config.php no devuelve un array válido.</p>');
}

// --- Base de URLs amigables ---------------------------------------------------
Url::setBase((string)($config['base_url'] ?? ''));

// --- Tema activo (desde config) ---------------------------------------------
Theme::setCurrentTheme((string)($config['theme'] ?? 'default'));

// El tema default es obligatorio.
if (!Theme::exists('default')) {
    http_response_code(500);
    exit('<h1>Tema default no encontrado</h1><p>Falta la carpeta <i>views/themes/default</i>. '
        . 'Restáurala desde la instalación original de neoSE e inténtalo de nuevo.</p>');
}

// --- Sesión -------------------------------------------------------------------
Auth::initSession();

// --- Base de datos --------------------------------------------------------------
try {
    Database::connect(
        is_array($config['db'] ?? null) ? $config['db'] : [],
        (string)($config['tables_prefix'] ?? '')
    );
} catch (Throwable $e) {
    error_log('neoSE DB error: ' . $e->getMessage());
    http_response_code(500);
    exit('<h1>Error de conexión a la base de datos</h1>'
        . '<p>Revisa las credenciales en <code>config/config.php</code>.</p>');
}

return $config;
