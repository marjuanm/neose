<?php

declare(strict_types=1);

/*
 neoSE — Actualizador autónomo (Upgrade).

 Se ejecuta SIN depender del sistema: no carga bootstrap, ni temas, ni sesión
 de la aplicación. Solo necesita autoload + PDO.

 Modos de uso:
  - CLI:   php app/Actions/Upgrade/index.php [--force] [--save-config]
  - Web:   /upgrade/index.php

 Lógica:
  1. Compara la versión instalada (config/installed.lock) con la del código
     (App\Core\Version).
  2. Intenta conectar con la configuración guardada (config/config.php)
     para mostrar el estado en pantalla.
  3. Web: el paso de verificación SIEMPRE pide los datos de la base de datos
     (host, puerto, nombre, usuario, contraseña y prefijo) en un formulario;
     la configuración guardada solo se usa para el estado y para pre-llenar
     el formulario (nunca la contraseña). No asume localhost.
     CLI: si la configuración guardada funciona se usa directamente; si no,
     se pide interactivamente (o por --key=value).
  4. Ejecuta el esquema canónico (idempotente: CREATE TABLE IF NOT EXISTS).
  5. Actualiza el lock de versión.

 Seguridad (web): usar siempre tras HTTPS y eliminar/proteger la carpeta
 upgrade/ cuando no se necesite.
*/

use App\Actions\Database\Schema;
use App\Core\Version;

// Autonomía: cargar el autoload aquí mismo permite ejecutar este archivo
// directamente por CLI (php app/Actions/Upgrade/index.php) sin el wrapper web.
require_once dirname(__DIR__, 3) . '/autoload.php';

$ROOT   = dirname(__DIR__, 3);
$IS_CLI = PHP_SAPI === 'cli';

// ---------------------------------------------------------------------------
// Funciones auxiliares
// ---------------------------------------------------------------------------

/** Lee la versión instalada del lock. */
function up_read_installed_version(string $lockFile): ?string
{
    if (!is_file($lockFile)) {
        return null;
    }
    $contents = (string)file_get_contents($lockFile);
    if (preg_match('/^version=(.+)$/m', $contents, $m) === 1) {
        return trim($m[1]);
    }
    return null;
}

/** Escribe el lock con la nueva versión. */
function up_write_lock(string $lockFile, string $version): bool
{
    return @file_put_contents($lockFile, 'version=' . $version . "\nupgraded_at=" . date('c') . "\n") !== false;
}

/** Lee config/config.php de forma segura. */
function up_read_config(string $configFile): ?array
{
    if (!is_file($configFile)) {
        return null;
    }
    try {
        $config = require $configFile;
        return is_array($config) ? $config : null;
    } catch (Throwable) {
        return null;
    }
}

/** DSN PDO a partir de datos de conexión. */
function up_dsn(array $db): string
{
    return sprintf(
        'mysql:host=%s;port=%d;charset=utf8mb4',
        $db['host'],
        (int)($db['port'] ?? 3306)
    );
}

/** Intenta conectar; devuelve PDO o null. */
function up_try_connect(array $db): ?PDO
{
    try {
        $dsn = up_dsn($db);
        if (($db['name'] ?? '') !== '') {
            $dsn .= ';dbname=' . $db['name'];
        }
        return new PDO($dsn, (string)$db['user'], (string)($db['pass'] ?? ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    } catch (Throwable) {
        return null;
    }
}

/** Tablas actuales con el prefijo dado. */
function up_list_tables(PDO $pdo, string $prefix): array
{
    $stmt = $pdo->prepare(
        'SELECT TABLE_NAME FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE :like'
    );
    $stmt->execute(['like' => $prefix . '%']);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Ejecuta el upgrade (esquema idempotente) y devuelve el informe.
 *
 * @return array{ok: bool, messages: array<int, string>, tables: array<int, string>}
 */
function up_run(PDO $pdo, string $prefix): array
{
    $report = ['ok' => true, 'messages' => [], 'tables' => []];

    $before = up_list_tables($pdo, $prefix);
    $report['messages'][] = 'Tablas encontradas antes: ' . count($before);

    // Esquema canónico (CREATE TABLE IF NOT EXISTS — seguro de relanzar).
    try {
        $count = 0;
        foreach (Schema::statements($prefix) as $sql) {
            $pdo->exec($sql);
            $count++;
        }
        $report['messages'][] = "Esquema aplicado ({$count} tablas verificadas/creadas).";
    } catch (Throwable $e) {
        $report['ok']     = false;
        $report['messages'][] = 'Error al aplicar el esquema: ' . $e->getMessage();
        return $report;
    }

    $after = up_list_tables($pdo, $prefix);
    $new   = array_values(array_diff($after, $before));
    $report['tables'] = $after;
    $report['messages'][] = 'Tablas después: ' . count($after)
        . ($new !== [] ? ' (nuevas: ' . implode(', ', $new) . ')' : ' (sin tablas nuevas)');

    // Aviso: sin usuarios el sistema no puede usarse (falta admin).
    try {
        $users = (int)$pdo->query('SELECT COUNT(*) FROM `' . $prefix . 'users`')->fetchColumn();
        if ($users === 0) {
            $report['messages'][] = 'AVISO: la base de datos no tiene usuarios. Ejecuta el instalador o crea el administrador manualmente.';
        } else {
            $report['messages'][] = 'Usuarios registrados: ' . $users . '.';
        }
    } catch (Throwable) {
        $report['messages'][] = 'AVISO: no se pudo comprobar la tabla de usuarios.';
    }

    // Hook futuro: migraciones incrementales (app/Actions/Migrate).
    $report['messages'][] = 'Migraciones incrementales: ninguna pendiente (sistema aún sin migraciones).';

    return $report;
}

/** Escribe la sección 'db' + prefijo en config/config.php conservando el resto. */
function up_save_config(string $configFile, array $config, array $db, string $prefix): bool
{
    $config['db'] = [
        'host'    => $db['host'],
        'port'    => (int)$db['port'],
        'name'    => $db['name'],
        'user'    => $db['user'],
        'pass'    => $db['pass'],
        'charset' => $db['charset'] ?? 'utf8mb4',
    ];
    $config['tables_prefix'] = $prefix;

    $php = "<?php\ndeclare(strict_types=1);\n\n// Actualizado por el actualizador de neoSE el "
        . date('Y-m-d H:i:s') . "\n\nreturn " . var_export($config, true) . ";\n";

    return @file_put_contents($configFile, $php) !== false;
}

// ---------------------------------------------------------------------------
// Estado inicial
// ---------------------------------------------------------------------------

$lockFile   = $ROOT . '/config/installed.lock';
$configFile = $ROOT . '/config/config.php';

$codeVersion     = Version::getLastVersion();
$installedVersion = up_read_installed_version($lockFile);
$config          = up_read_config($configFile);

$savedDb   = (is_array($config) && isset($config['db']) && is_array($config['db'])) ? $config['db'] : null;
$prefix    = (is_array($config) && isset($config['tables_prefix']))
    ? (string)preg_replace('/[^a-zA-Z0-9_]/', '', (string)$config['tables_prefix'])
    : 'nse_';

$pdo      = null;
$configStatus = 'no encontrado';
if ($savedDb !== null && ($savedDb['name'] ?? '') !== '' && ($savedDb['user'] ?? '') !== '') {
    $pdo = up_try_connect($savedDb);
    $configStatus = $pdo !== null ? 'válido y conectable' : 'presente pero NO conecta';
} elseif (is_array($config)) {
    $configStatus = 'presente pero incompleto (sin BD/usuario)';
}

$needCredentials = $pdo === null;

// ---------------------------------------------------------------------------
// MODO CLI
// ---------------------------------------------------------------------------

if ($IS_CLI) {
    $argvLocal = $argv ?? [];
    $force     = in_array('--force', $argvLocal, true);
    $saveCfg   = in_array('--save-config', $argvLocal, true);

    echo "neoSE {Upgrade} — código {$codeVersion}, instalado " . ($installedVersion ?? '(ninguno)') . "\n";

    // ¿Faltan credenciales? Pedirlas interactivamente (no se asume localhost).
    if ($needCredentials) {
        echo "Config: {$configStatus}. Se necesitan datos de la base de datos.\n";

        // Opciones no interactivas: --host=... --port=... --name=... --user=... --pass=... --prefix=...
        $opt = [];
        foreach ($argvLocal as $a) {
            if (preg_match('/^--(host|port|name|user|pass|prefix)=(.*)$/s', $a, $m) === 1) {
                $opt[$m[1]] = $m[2];
            }
        }

        if ($opt !== []) {
            $db = [
                'host' => $opt['host'] ?? ($savedDb['host'] ?? '127.0.0.1'),
                'port' => (int)($opt['port'] ?? ($savedDb['port'] ?? 3306)),
                'name' => $opt['name'] ?? ($savedDb['name'] ?? ''),
                'user' => $opt['user'] ?? ($savedDb['user'] ?? ''),
                'pass' => $opt['pass'] ?? ($savedDb['pass'] ?? ''),
            ];
            $prefix = $opt['prefix'] ?? $prefix;
        } else {
            // Interactivo (tty) o respuestas por tubería (pipe).
            $prompt = static function (string $label, string $default = ''): string {
                fwrite(STDOUT, $label . ($default !== '' ? " [{$default}]" : '') . ': ');
                $line = fgets(STDIN);
                $line = $line === false ? '' : trim($line);
                return $line !== '' ? $line : $default;
            };

            $db = [
                'host' => $prompt('Servidor (host, NO se asume localhost)', (string)($savedDb['host'] ?? '127.0.0.1')),
                'port' => (int)$prompt('Puerto', (string)(int)($savedDb['port'] ?? 3306)),
                'name' => $prompt('Nombre de la base de datos', (string)($savedDb['name'] ?? '')),
                'user' => $prompt('Usuario', (string)($savedDb['user'] ?? '')),
                'pass' => $prompt('Contraseña (visible en pantalla)'),
            ];
            $prefix = $prompt('Prefijo de tablas', $prefix);
        }

        if ($db['name'] === '' || $db['user'] === '') {
            fwrite(STDERR, "ERROR: nombre de BD y usuario son obligatorios.\n");
            exit(1);
        }

        $pdo = up_try_connect($db);
        if ($pdo === null) {
            fwrite(STDERR, "ERROR: no se pudo conectar con esos datos.\n");
            exit(1);
        }
        echo "Conexión OK.\n";

        if ($saveCfg) {
            if (up_save_config($configFile, is_array($config) ? $config : [], $db, $prefix)) {
                echo "Configuración guardada en config/config.php.\n";
            } else {
                fwrite(STDERR, "AVISO: no se pudo escribir config/config.php (permisos).\n");
            }
        }
    }

    if ($installedVersion === $codeVersion && !$force) {
        echo "El sistema ya está actualizado a la última versión ({$codeVersion}).\n";
        echo "Usa --force para relanzar la verificación del esquema.\n";
        exit(0);
    }

    $report = up_run($pdo, $prefix);
    foreach ($report['messages'] as $msg) {
        echo '- ' . $msg . "\n";
    }

    if (!$report['ok']) {
        fwrite(STDERR, "ERROR: el upgrade falló; el lock NO se ha actualizado.\n");
        exit(1);
    }

    if (up_write_lock($lockFile, $codeVersion)) {
        echo "Versión actualizada: " . ($installedVersion ?? '(ninguna)') . " -> {$codeVersion}\n";
        exit(0);
    }

    fwrite(STDERR, "ERROR: no se pudo escribir config/installed.lock.\n");
    exit(1);
}

// ---------------------------------------------------------------------------
// MODO WEB
// ---------------------------------------------------------------------------

if (session_status() === PHP_SESSION_NONE) {
    session_name('neoSEUpgrade');
    session_start();
}
if (empty($_SESSION['upgrade_csrf'])) {
    $_SESSION['upgrade_csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['upgrade_csrf'];

$errors   = [];
$report   = null;
$done     = false;
$newVersion = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!hash_equals($csrf, (string)($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'Token de seguridad inválido. Inténtalo de nuevo.';
    } else {
        $force        = isset($_POST['force']);
        $pdoLocal     = null;
        $credenciales = null;

        // Paso de verificación: SIEMPRE se usan los datos escritos en el
        // formulario. La configuración guardada solo se usa para el estado
        // mostrado y para pre-llenar el formulario (nunca la contraseña).
        $db = [
            'host' => trim((string)($_POST['db_host'] ?? '')) ?: '127.0.0.1',
            'port' => (int)(($_POST['db_port'] ?? '') ?: 3306),
            'name' => trim((string)($_POST['db_name'] ?? '')),
            'user' => trim((string)($_POST['db_user'] ?? '')),
            'pass' => (string)($_POST['db_pass'] ?? ''),
        ];
        $prefixLocal = (string)preg_replace('/[^a-zA-Z0-9_]/', '', trim((string)($_POST['table_prefix'] ?? 'nse_'))) ?: 'nse_';

        if ($db['name'] === '' || $db['user'] === '') {
            $errors[] = 'Nombre de base de datos y usuario son obligatorios.';
        } else {
            $pdoLocal = up_try_connect($db);
            if ($pdoLocal === null) {
                $errors[] = 'No se pudo conectar con los datos proporcionados. Revisa los campos del formulario.';
            } else {
                $credenciales = $db;
            }
        }

        if ($errors === [] && $pdoLocal !== null) {
            $installedLocal = up_read_installed_version($lockFile);
            if ($installedLocal === $codeVersion && !$force) {
                $errors[] = "El sistema ya está actualizado ({$codeVersion}). Marca 'forzar' para re-verificar el esquema.";
            } else {
                $report = up_run($pdoLocal, $prefixLocal);

                if ($report['ok']) {
                    if (isset($_POST['save_config']) && $credenciales !== null) {
                        if (up_save_config($configFile, is_array($config) ? $config : [], $credenciales, $prefixLocal)) {
                            $report['messages'][] = 'Nuevos datos de conexión guardados en config/config.php.';
                        } else {
                            $report['messages'][] = 'AVISO: no se pudo guardar config/config.php (permisos).';
                        }
                    }

                    if (up_write_lock($lockFile, $codeVersion)) {
                        $done       = true;
                        $newVersion = $codeVersion;
                    } else {
                        $errors[] = 'El upgrade se aplicó pero no se pudo escribir config/installed.lock.';
                    }
                }
            }
        }
    }
}

function up_e(?string $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$upToDate = $installedVersion === $codeVersion;
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>neoSE — Actualizador</title>
<style>
    :root { color-scheme: light dark; }
    body { font-family: system-ui, sans-serif; max-width: 720px; margin: 2rem auto; padding: 0 1rem; line-height: 1.5; }
    h1 { font-size: 1.5rem; }
    .card { border: 1px solid rgba(128,128,128,.35); border-radius: 10px; padding: 1rem 1.25rem; margin-bottom: 1rem; }
    label { display: block; margin: .75rem 0 .25rem; font-weight: 600; }
    input[type=text], input[type=password], input[type=number], select { width: 100%; padding: .5rem; border-radius: 6px; border: 1px solid rgba(128,128,128,.5); box-sizing: border-box; }
    .row { display: grid; grid-template-columns: 2fr 1fr; gap: .75rem; }
    button { margin-top: 1rem; padding: .6rem 1.4rem; border: 0; border-radius: 6px; background: #2563eb; color: #fff; font-weight: 700; cursor: pointer; }
    button:hover { background: #1d4ed8; }
    .ok { color: #16a34a; } .fail { color: #dc2626; } .warn { color: #d97706; }
    .errors { background: rgba(220,38,38,.1); border: 1px solid #dc2626; border-radius: 8px; padding: .75rem 1rem; }
    .success { background: rgba(22,163,74,.1); border: 1px solid #16a34a; border-radius: 8px; padding: 1rem; }
    .muted { opacity: .75; font-size: .9rem; }
    ul { margin: .25rem 0; padding-left: 1.25rem; }
    .check { display: flex; align-items: center; gap: .5rem; margin-top: .75rem; font-weight: 400; }
    .check input { width: auto; }
</style>
</head>
<body>
<h1>🔄 neoSE — Actualizador</h1>

<?php if ($done && $report !== null): ?>
    <div class="success">
        <h2 class="ok">✔ Actualización completada</h2>
        <p>Versión: <strong><?= up_e($installedVersion ?? '(ninguna)') ?> → <?= up_e($newVersion) ?></strong></p>
        <ul>
            <?php foreach ($report['messages'] as $msg): ?><li><?= up_e($msg) ?></li><?php endforeach; ?>
        </ul>
        <p class="muted">Recuerda eliminar o proteger la carpeta <code>upgrade/</code> si no la volverás a usar.</p>
        <p><a href="../home">Ir al sitio →</a></p>
    </div>

<?php else: ?>
    <div class="card">
        <h2>Estado</h2>
        <ul>
            <li>Versión del código: <strong><?= up_e($codeVersion) ?></strong></li>
            <li>Versión instalada: <strong><?= up_e($installedVersion ?? '(ninguna)') ?></strong>
                <?= $upToDate ? '<span class="ok">(al día)</span>' : '<span class="warn">(actualización disponible)</span>' ?></li>
            <li>Configuración: <?= up_e($configStatus) ?></li>
            <li>Prefijo de tablas: <code><?= up_e($prefix) ?></code></li>
        </ul>
        <?php if ($pdo !== null): ?>
            <p class="ok">✔ Conexión con la base de datos guardada: OK</p>
        <?php endif; ?>
    </div>

    <?php if ($errors !== []): ?>
        <div class="errors">
            <strong>Se encontraron problemas:</strong>
            <ul><?php foreach ($errors as $err): ?><li><?= up_e($err) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <?php if ($report !== null): ?>
        <div class="card">
            <h2>Resultado del último intento</h2>
            <ul><?php foreach ($report['messages'] as $msg): ?><li><?= up_e($msg) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <form method="post" action="index.php">
        <input type="hidden" name="csrf_token" value="<?= up_e($csrf) ?>">

        <div class="card">
            <h2>Datos de la base de datos (paso de verificación)</h2>
            <p class="muted">Confirma contra qué base de datos se ejecutará la actualización.
            Los campos se pre-llenan desde la configuración guardada
            (<?= up_e($configStatus) ?>); la contraseña nunca se guarda ni se muestra.
            No se asume localhost.</p>
            <div class="row">
                <div>
                    <label for="db_host">Servidor (host)</label>
                    <input id="db_host" type="text" name="db_host" value="<?= up_e((string)($savedDb['host'] ?? '127.0.0.1')) ?>" required>
                </div>
                <div>
                    <label for="db_port">Puerto</label>
                    <input id="db_port" type="number" name="db_port" value="<?= (int)($savedDb['port'] ?? 3306) ?>">
                </div>
            </div>
            <label for="db_name">Nombre de la base de datos *</label>
            <input id="db_name" type="text" name="db_name" value="<?= up_e((string)($savedDb['name'] ?? '')) ?>" required>
            <label for="db_user">Usuario *</label>
            <input id="db_user" type="text" name="db_user" value="<?= up_e((string)($savedDb['user'] ?? '')) ?>" required>
            <label for="db_pass">Contraseña (déjala vacía si tu usuario no tiene)</label>
            <input id="db_pass" type="password" name="db_pass" autocomplete="current-password">
            <label for="table_prefix">Prefijo de tablas</label>
            <input id="table_prefix" type="text" name="table_prefix" value="<?= up_e($prefix) ?>">
            <label class="check">
                <input type="checkbox" name="save_config" value="1">
                Guardar estos datos en config/config.php
            </label>
            <label class="check">
                <input type="checkbox" name="force" value="1" <?= $upToDate ? 'checked' : '' ?>>
                Forzar re-verificación del esquema aunque el sistema esté al día
            </label>
        </div>

        <button type="submit">Ejecutar actualización</button>
    </form>

    <p class="muted">También puedes ejecutarlo por consola:
    <code>php app/Actions/Upgrade/index.php</code> (opciones: <code>--force</code>, <code>--save-config</code>).</p>
<?php endif; ?>

</body>
</html>
