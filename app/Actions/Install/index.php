<?php

declare(strict_types=1);

/*
 neoSE — Instalador web.
 Punto de entrada: /install/index.php (raíz), que incluye este archivo.

 Responsabilidades:
  1. Comprobar requisitos (PHP, extensiones, permisos de escritura).
  2. Crear la base de datos y las tablas (esquema canónico: App\Actions\Database\Schema).
  3. Crear el usuario administrador inicial.
  4. Insertar datos semilla (categorías, menús, artículo de bienvenida).
  5. Escribir config/config.php y marcar la instalación (config/installed.lock).

 Si ya existe installed.lock, el instalador se bloquea.
*/

use App\Actions\Database\Schema;

if (!defined('NEOSE_INSTALL_RUNNING')) {
    define('NEOSE_INSTALL_RUNNING', true);
}

// Autonomía: permite ejecutar este archivo directamente (require_once es idempotente
// cuando ya se cargó desde /install/index.php).
require_once dirname(__DIR__, 3) . '/autoload.php';

$ROOT = dirname(__DIR__, 3);

// ---------------------------------------------------------------------------
// Bloqueo si ya está instalado
// ---------------------------------------------------------------------------
$lockFile = $ROOT . '/config/installed.lock';

if (is_file($lockFile)) {
    http_response_code(403);
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>neoSE — Ya instalado</title></head>'
        . '<body style="font-family:sans-serif;max-width:640px;margin:3rem auto;text-align:center">'
        . '<h1>neoSE ya está instalado</h1>'
        . '<p>Por seguridad, el instalador permanece bloqueado. Si necesitas reinstalar, elimina <code>config/installed.lock</code> y las tablas de la base de datos.</p>'
        . '<p><a href="../home">Ir al inicio del sitio</a></p>'
        . '</body></html>';
    exit;
}

// ---------------------------------------------------------------------------
// Sesión propia para el CSRF del instalador
// ---------------------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_name('neoSEInstall');
    session_start();
}

if (empty($_SESSION['install_csrf'])) {
    $_SESSION['install_csrf'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['install_csrf'];

// ---------------------------------------------------------------------------
// Helpers locales
// ---------------------------------------------------------------------------

/** @return array<int, array{label: string, ok: bool, optional?: bool, hint?: string}> */
function neose_install_requirements(): array
{
    $reqs = [];

    $reqs[] = [
        'label' => 'PHP 8.0 o superior (actual: ' . PHP_VERSION . ')',
        'ok'    => PHP_VERSION_ID >= 80000,
    ];
    $reqs[] = ['label' => 'Extensión pdo_mysql', 'ok' => extension_loaded('pdo_mysql')];
    $reqs[] = ['label' => 'Extensión mbstring', 'ok' => extension_loaded('mbstring')];
    $reqs[] = ['label' => 'Extensión iconv', 'ok' => function_exists('iconv')];
    $reqs[] = ['label' => 'Extensión fileinfo ( MIME de imágenes en galería)', 'ok' => extension_loaded('fileinfo')];

    $reqs[] = [
        'label'    => 'Extensión GD (miniaturas de galería)',
        'ok'       => extension_loaded('gd'),
        'optional' => true,
        'hint'     => 'Sin GD se usarán las imágenes originales como miniaturas.',
    ];

    $root = dirname(__DIR__, 3);
    $reqs[] = [
        'label' => 'Carpeta config/ escribible',
        'ok'    => is_dir($root . '/config') && is_writable($root . '/config'),
    ];
    $reqs[] = [
        'label' => 'Carpeta content/uploads/ escribible',
        'ok'    => (is_dir($root . '/content/uploads') && is_writable($root . '/content/uploads'))
            || (!is_dir($root . '/content/uploads') && is_writable($root . '/content')),
    ];
    $reqs[] = [
        'label' => 'Tema default presente en views/themes/',
        'ok'    => is_dir($root . '/views/themes/default'),
    ];

    return $reqs;
}

function neose_install_escape(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ---------------------------------------------------------------------------
// Procesamiento del POST
// ---------------------------------------------------------------------------
$errors   = [];
$done     = false;
$siteUrl  = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $submittedCsrf = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($csrf, $submittedCsrf)) {
        $errors[] = 'Token de seguridad inválido. Inténtalo de nuevo.';
    } else {
        $dbHost   = trim((string)($_POST['db_host'] ?? '')) ?: '127.0.0.1';
        $dbPort   = (int)(($_POST['db_port'] ?? '') ?: 3306);
        $dbName   = trim((string)($_POST['db_name'] ?? ''));
        $dbUser   = trim((string)($_POST['db_user'] ?? ''));
        $dbPass   = (string)($_POST['db_pass'] ?? '');
        $prefix   = preg_replace('/[^a-zA-Z0-9_]/', '', trim((string)($_POST['table_prefix'] ?? 'nse_')));
        $adminUser = trim((string)($_POST['admin_username'] ?? ''));
        $adminMail = trim((string)($_POST['admin_email'] ?? ''));
        $adminPass = (string)($_POST['admin_password'] ?? '');
        $theme     = preg_replace('/[^a-zA-Z0-9_-]/', '', trim((string)($_POST['theme'] ?? 'community')));
        $baseUrl   = rtrim(trim((string)($_POST['base_url'] ?? '')), '/');

        // --- Validaciones ---
        if ($dbName === '') {
            $errors[] = 'El nombre de la base de datos es obligatorio.';
        }
        if ($dbUser === '') {
            $errors[] = 'El usuario de la base de datos es obligatorio.';
        }
        if ($prefix === '') {
            $prefix = 'nse_';
        }
        if (preg_match('/^[a-zA-Z0-9_]{3,30}$/', $adminUser) !== 1) {
            $errors[] = 'El usuario admin debe tener entre 3 y 30 caracteres alfanuméricos.';
        }
        if (filter_var($adminMail, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'El correo del admin no es válido.';
        }
        if (strlen($adminPass) < 8) {
            $errors[] = 'La contraseña del admin debe tener al menos 8 caracteres.';
        }
        if ($theme === '' || !is_dir(dirname(__DIR__, 3) . '/views/themes/' . $theme)) {
            $theme = 'default';
        }

        // --- Conexión y creación de BD ---
        $pdo = null;
        if ($errors === []) {
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ];

            try {
                $pdo = new PDO(
                    sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $dbHost, $dbPort, $dbName),
                    $dbUser,
                    $dbPass,
                    $options
                );
            } catch (PDOException $e) {
                // ¿Base de datos inexistente? Intentar crearla.
                if (str_contains($e->getMessage(), 'Unknown database')) {
                    try {
                        $pdo = new PDO(
                            sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $dbHost, $dbPort),
                            $dbUser,
                            $dbPass,
                            $options
                        );
                        $pdo->exec(
                            'CREATE DATABASE `' . str_replace('`', '', $dbName)
                            . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
                        );
                        $pdo = new PDO(
                            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $dbHost, $dbPort, $dbName),
                            $dbUser,
                            $dbPass,
                            $options
                        );
                    } catch (PDOException $e2) {
                        $errors[] = 'No se pudo conectar ni crear la base de datos: ' . neose_install_escape($e2->getMessage());
                    }
                } else {
                    $errors[] = 'No se pudo conectar con la base de datos: ' . neose_install_escape($e->getMessage());
                }
            }
        }

        // --- Esquema, admin, seeds y config ---
        if ($errors === [] && $pdo !== null) {
            try {
                foreach (Schema::statements($prefix) as $sql) {
                    $pdo->exec($sql);
                }

                // ¿Ya hay usuarios? (evita duplicar admin al relanzar sobre una BD existente)
                $userCount = (int)$pdo->query('SELECT COUNT(*) FROM `' . $prefix . 'users`')->fetchColumn();
                if ($userCount > 0) {
                    $errors[] = 'La base de datos ya contiene usuarios. Usa otro prefijo de tablas o una BD vacía.';
                } else {
                    $pdo->exec(
                        'INSERT INTO `' . $prefix . 'users` (username, email, password_hash, role) VALUES ('
                        . $pdo->quote($adminUser) . ', ' . $pdo->quote($adminMail) . ', '
                        . $pdo->quote(password_hash($adminPass, PASSWORD_DEFAULT)) . ", 'admin')"
                    );
                    $adminId = (int)$pdo->lastInsertId();

                    foreach (Schema::seedStatements($prefix, $adminId) as $sql) {
                        $pdo->exec($sql);
                    }

                    // --- Escribir config/config.php ---
                    $config = [
                        'app_name'      => 'neoSE',
                        'theme'         => $theme,
                        'tables_prefix' => $prefix,
                        'base_url'      => $baseUrl,
                        'db'            => [
                            'host'    => $dbHost,
                            'port'    => $dbPort,
                            'name'    => $dbName,
                            'user'    => $dbUser,
                            'pass'    => $dbPass,
                            'charset' => 'utf8mb4',
                        ],
                        'uploads'       => [
                            'max_download_size' => 20 * 1024 * 1024,
                            'max_image_size'    => 5 * 1024 * 1024,
                            'allowed_downloads' => ['zip', 'pdf', 'txt', 'rar', '7z', 'doc', 'docx', 'xls', 'xlsx'],
                            'allowed_images'    => ['image/jpeg', 'image/png', 'image/webp'],
                        ],
                    ];

                    $configPhp = "<?php\ndeclare(strict_types=1);\n\n// Generado por el instalador de neoSE el "
                        . date('Y-m-d H:i:s') . "\n\nreturn " . var_export($config, true) . ";\n";

                    if (@file_put_contents($ROOT . '/config/config.php', $configPhp) === false) {
                        throw new RuntimeException('No se pudo escribir config/config.php (revisa permisos).');
                    }

                    // --- Marcar instalado ---
                    if (@file_put_contents(
                        $lockFile,
                        'version=' . \App\Core\Version::getLastVersion() . "\ninstalled_at=" . date('c') . "\n"
                    ) === false) {
                        throw new RuntimeException('No se pudo escribir config/installed.lock (revisa permisos).');
                    }

                    $done    = true;
                    $siteUrl = '../home';
                }
            } catch (Throwable $e) {
                $errors[] = 'Error durante la instalación: ' . neose_install_escape($e->getMessage());
            }
        }
    }
}

// ---------------------------------------------------------------------------
// Precarga del formulario (config existente o valores por defecto)
// ---------------------------------------------------------------------------
$existing = [];
$configFile = $ROOT . '/config/config.php';
if (!$done && is_file($configFile)) {
    $loaded = require $configFile;
    if (is_array($loaded)) {
        $existing = $loaded;
    }
}

$requirements = neose_install_requirements();
$blocking     = array_filter($requirements, static fn (array $r): bool => !$r['ok'] && empty($r['optional']));

// Temas disponibles
$themes = [];
foreach (glob(dirname(__DIR__, 3) . '/views/themes/*', GLOB_ONLYDIR) ?: [] as $dir) {
    $themes[] = basename($dir);
}
sort($themes);

$appUrl = (string)(($existing['base_url'] ?? '') !== '' ? rtrim((string)$existing['base_url'], '/') . '/' : '');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>neoSE — Instalador</title>
<style>
    :root { color-scheme: light dark; }
    body { font-family: system-ui, sans-serif; max-width: 760px; margin: 2rem auto; padding: 0 1rem; line-height: 1.5; }
    h1 { font-size: 1.5rem; }
    .card { border: 1px solid rgba(128,128,128,.35); border-radius: 10px; padding: 1rem 1.25rem; margin-bottom: 1rem; }
    label { display: block; margin: .75rem 0 .25rem; font-weight: 600; }
    input, select { width: 100%; padding: .5rem; border-radius: 6px; border: 1px solid rgba(128,128,128,.5); box-sizing: border-box; }
    .row { display: grid; grid-template-columns: 2fr 1fr; gap: .75rem; }
    button { margin-top: 1rem; padding: .6rem 1.4rem; border: 0; border-radius: 6px; background: #2563eb; color: #fff; font-weight: 700; cursor: pointer; }
    button:hover { background: #1d4ed8; }
    .ok { color: #16a34a; } .fail { color: #dc2626; } .warn { color: #d97706; }
    .errors { background: rgba(220,38,38,.1); border: 1px solid #dc2626; border-radius: 8px; padding: .75rem 1rem; }
    .success { background: rgba(22,163,74,.1); border: 1px solid #16a34a; border-radius: 8px; padding: 1rem; }
    .muted { opacity: .75; font-size: .9rem; }
    ul { margin: .25rem 0; padding-left: 1.25rem; }
</style>
</head>
<body>
<h1>🖥️ neoSE — Instalador</h1>

<?php if ($done): ?>
    <div class="success">
        <h2 class="ok">✔ ¡neoSE instalado correctamente!</h2>
        <p>Se han creado las tablas, el usuario administrador y los datos iniciales.</p>
        <p><strong>Importante:</strong> por seguridad, elimina la carpeta <code>install/</code> de tu servidor
        o no la uses de nuevo (ya está bloqueada por <code>config/installed.lock</code>).</p>
        <p><a href="<?= neose_install_escape($siteUrl) ?>">Ir al sitio →</a></p>
    </div>

<?php elseif ($blocking !== []): ?>
    <div class="card">
        <h2>Requisitos sin cumplir</h2>
        <ul>
        <?php foreach ($requirements as $r): ?>
            <li class="<?= $r['ok'] ? 'ok' : (!empty($r['optional']) ? 'warn' : 'fail') ?>">
                <?= $r['ok'] ? '✔' : (!empty($r['optional']) ? '⚠' : '✘') ?> <?= neose_install_escape($r['label']) ?>
                <?php if (!$r['ok'] && !empty($r['hint'])): ?><br><span class="muted"><?= neose_install_escape($r['hint']) ?></span><?php endif; ?>
            </li>
        <?php endforeach; ?>
        </ul>
        <p class="fail">Corrige los requisitos marcados en ✘ antes de continuar.</p>
    </div>

<?php else: ?>
    <div class="card">
        <h2>Requisitos</h2>
        <ul>
        <?php foreach ($requirements as $r): ?>
            <li class="<?= $r['ok'] ? 'ok' : 'warn' ?>">
                <?= $r['ok'] ? '✔' : '⚠' ?> <?= neose_install_escape($r['label']) ?>
            </li>
        <?php endforeach; ?>
        </ul>
    </div>

    <?php if ($errors !== []): ?>
        <div class="errors">
            <strong>Se encontraron problemas:</strong>
            <ul>
            <?php foreach ($errors as $err): ?><li><?= $err /* ya escapado en su origen */ ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="index.php">
        <input type="hidden" name="csrf_token" value="<?= neose_install_escape($csrf) ?>">

        <div class="card">
            <h2>Base de datos (MySQL)</h2>
            <label for="db_name">Nombre de la base de datos *</label>
            <input id="db_name" name="db_name" required value="<?= neose_install_escape($existing['db']['name'] ?? '') ?>">
            <div class="row">
                <div>
                    <label for="db_host">Servidor</label>
                    <input id="db_host" name="db_host" value="<?= neose_install_escape($existing['db']['host'] ?? '127.0.0.1') ?>">
                </div>
                <div>
                    <label for="db_port">Puerto</label>
                    <input id="db_port" name="db_port" type="number" value="<?= (int)(($existing['db']['port'] ?? 3306)) ?>">
                </div>
            </div>
            <label for="db_user">Usuario *</label>
            <input id="db_user" name="db_user" required value="<?= neose_install_escape($existing['db']['user'] ?? '') ?>">
            <label for="db_pass">Contraseña</label>
            <input id="db_pass" name="db_pass" type="password" value="<?= neose_install_escape($existing['db']['pass'] ?? '') ?>">
            <label for="table_prefix">Prefijo de tablas</label>
            <input id="table_prefix" name="table_prefix" value="<?= neose_install_escape($existing['tables_prefix'] ?? 'nse_') ?>">
            <p class="muted">Las tablas se crearán como <code>[prefijo]users</code>, <code>[prefijo]articles</code>, etc.</p>
        </div>

        <div class="card">
            <h2>Administrador inicial</h2>
            <label for="admin_username">Usuario admin *</label>
            <input id="admin_username" name="admin_username" required minlength="3" maxlength="30" pattern="[a-zA-Z0-9_]{3,30}">
            <label for="admin_email">Correo electrónico *</label>
            <input id="admin_email" name="admin_email" type="email" required>
            <label for="admin_password">Contraseña (mín. 8 caracteres) *</label>
            <input id="admin_password" name="admin_password" type="password" required minlength="8">
            <p class="muted">Cambia esta contraseña tras la primera instalación si el servidor no es de tu confianza.</p>
        </div>

        <div class="card">
            <h2>Apariencia</h2>
            <label for="theme">Tema por defecto</label>
            <select id="theme" name="theme">
                <?php foreach ($themes as $t): ?>
                    <option value="<?= neose_install_escape($t) ?>" <?= ($existing['theme'] ?? 'community') === $t ? 'selected' : '' ?>><?= neose_install_escape($t) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="base_url">Base URL (opcional)</label>
            <input id="base_url" name="base_url" placeholder="Ej: /neoSE  (déjalo vacío para autodetección)"
                   value="<?= neose_install_escape($existing['base_url'] ?? '') ?>">
        </div>

        <button type="submit">Instalar neoSE</button>
        <p class="muted">Al instalar, se escribirá <code>config/config.php</code> y se creará <code>config/installed.lock</code>.</p>
    </form>
<?php endif; ?>

</body>
</html>
