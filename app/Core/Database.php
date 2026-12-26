<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;

/**
 * Capa de acceso a datos sobre PDO (MySQL).
 *
 * - Conexión única (singleton) por request.
 * - Placeholders NOMBRADOS (:nombre), como pedían las directrices del proyecto.
 * - Prefijo de tablas vía tokens {tabla} en el SQL (ej: {users} -> nse_users).
 * - Errores como excepciones (PDO::ERRMODE_EXCEPTION).
 */
class Database
{
    private static ?PDO $connection = null;
    private static string $prefix   = '';

    /**
     * Abre (o reutiliza) la conexión PDO.
     *
     * @param array{host:string,port:int,name:string,user:string,pass:string,charset:string} $config
     */
    public static function connect(array $config, string $prefix = ''): PDO
    {
        // El prefijo solo admite letras, números y guion bajo.
        self::$prefix = (string)preg_replace('/[^a-zA-Z0-9_]/', '', $prefix);

        if (self::$connection === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $config['host'],
                (int)($config['port'] ?? 3306),
                $config['name'],
                $config['charset'] ?? 'utf8mb4'
            );

            try {
                self::$connection = new PDO($dsn, $config['user'], $config['pass'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                // No filtrar credenciales ni detalles internos en el mensaje.
                throw new RuntimeException('No se pudo conectar con la base de datos.', 0, $e);
            }
        }

        return self::$connection;
    }

    public static function pdo(): PDO
    {
        if (self::$connection === null) {
            throw new RuntimeException('La conexión a la base de datos no ha sido inicializada.');
        }
        return self::$connection;
    }

    /** Nombre de tabla con prefijo aplicado. */
    public static function table(string $name): string
    {
        return self::$prefix . $name;
    }

    public static function prefix(): string
    {
        return self::$prefix;
    }

    /** Sustituye {tabla} por prefijo + tabla en cualquier consulta SQL. */
    private static function applyPrefix(string $sql): string
    {
        return (string)preg_replace_callback(
            '/\{([a-zA-Z0-9_]+)\}/',
            static fn (array $m): string => self::$prefix . $m[1],
            $sql
        );
    }

    /**
     * Prepara y ejecuta una consulta con placeholders nombrados.
     *
     * @param array<string, mixed> $params
     */
    public static function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::pdo()->prepare(self::applyPrefix($sql));
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * @param array<string, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>|null
     */
    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @param array<string, mixed> $params
     */
    public static function fetchColumn(string $sql, array $params = []): mixed
    {
        $value = self::run($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    /**
     * Ejecuta un INSERT y devuelve el id autogenerado.
     *
     * @param array<string, mixed> $params
     */
    public static function insert(string $sql, array $params = []): int
    {
        self::run($sql, $params);
        return (int)self::pdo()->lastInsertId();
    }

    /**
     * Ejecuta un INSERT/UPDATE/DELETE y devuelve filas afectadas.
     *
     * @param array<string, mixed> $params
     */
    public static function execute(string $sql, array $params = []): int
    {
        return self::run($sql, $params)->rowCount();
    }

    /**
     * Ejecuta una transacción atómica. Si $callback lanza excepción, hace rollback.
     */
    public static function transaction(callable $callback): mixed
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
