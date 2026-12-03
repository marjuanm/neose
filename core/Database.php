<?php

declare(strict_types=1);

namespace Core;

use mysqli;
use mysqli_result;
use RuntimeException;

class Database
{
    private static ?mysqli $connection = null;
    private static string $prefix = '';

    public static function connect(array $config, string $prefix = ''): mysqli
    {
        // Sanitizamos el prefijo por seguridad (solo letras, números y guion bajo)
        self::$prefix = (string)preg_replace('/[^a-zA-Z0-9_]/', '', $prefix);

        if (self::$connection === null) {
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            self::$connection = new mysqli(
                $config['host'],
                $config['user'],
                $config['pass'],
                $config['name'],
                (int)$config['port']
            );
            self::$connection->set_charset($config['charset']);
        }
        return self::$connection;
    }

    public static function getInstance(): mysqli
    {
        if (self::$connection === null) {
            throw new RuntimeException('La conexión a la base de datos no ha sido inicializada.');
        }
        return self::$connection;
    }

    /**
     * Devuelve el nombre de una tabla con su prefijo aplicado.
     */
    public static function table(string $name): string
    {
        return self::$prefix . $name;
    }

    /**
     * Reemplaza {tabla} por prefijo + tabla en cualquier consulta SQL.
     */
    private static function applyPrefix(string $sql): string
    {
        return (string)preg_replace_callback('/\{([a-zA-Z0-9_]+)\}/', function (array $matches): string {
            return self::$prefix . $matches[1];
        }, $sql);
    }

    /**
     * Ejecuta cualquier consulta usando sentencias preparadas seguras.
     */
    public static function query(string $sql, string $types = '', array $params = []): mysqli_result|bool
    {
        $db = self::getInstance();
        $sql = self::applyPrefix($sql); // <-- Aplica el prefijo automáticamente
        $stmt = $db->prepare($sql);
        if ($types !== '' && !empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result === false) {
            $stmt->close();
            return true;
        }
        return $result;
    }

    public static function fetchAll(string $sql, string $types = '', array $params = []): array
    {
        $res = self::query($sql, $types, $params);
        return $res instanceof mysqli_result ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    public static function fetchOne(string $sql, string $types = '', array $params = []): ?array
    {
        $res = self::query($sql, $types, $params);
        if ($res instanceof mysqli_result) {
            $row = $res->fetch_assoc();
            return $row ?: null;
        }
        return null;
    }

    public static function lastInsertId(): int
    {
        return (int)self::getInstance()->insert_id;
    }
}

?>