<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Acceso a datos de usuarios. */
class User
{
    /** @return array<string, mixed>|null */
    public static function findById(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT id, username, email, role, created_at FROM {users} WHERE id = :id LIMIT 1',
            ['id' => $id]
        );
    }

    /** Like findById pero incluye password_hash (para verificar la contraseña actual). */
    public static function findWithPassword(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT id, username, email, password_hash, role FROM {users} WHERE id = :id LIMIT 1',
            ['id' => $id]
        );
    }

    /** Busca por nombre de usuario o correo (login). */
    public static function findByIdentity(string $identity): ?array
    {
        return Database::fetchOne(
            'SELECT id, username, email, password_hash, role
             FROM {users}
             WHERE username = :identity OR email = :identity2
             LIMIT 1',
            ['identity' => $identity, 'identity2' => $identity]
        );
    }

    public static function identityExists(string $username, string $email): bool
    {
        return Database::fetchOne(
            'SELECT id FROM {users} WHERE username = :username OR email = :email LIMIT 1',
            ['username' => $username, 'email' => $email]
        ) !== null;
    }

    public static function emailExistsForOther(string $email, int $exceptId): bool
    {
        return Database::fetchOne(
            'SELECT id FROM {users} WHERE email = :email AND id != :id LIMIT 1',
            ['email' => $email, 'id' => $exceptId]
        ) !== null;
    }

    public static function create(string $username, string $email, string $passwordHash, string $role = 'user'): int
    {
        return Database::insert(
            'INSERT INTO {users} (username, email, password_hash, role)
             VALUES (:username, :email, :hash, :role)',
            ['username' => $username, 'email' => $email, 'hash' => $passwordHash, 'role' => $role]
        );
    }

    public static function updateEmail(int $id, string $email): void
    {
        Database::execute(
            'UPDATE {users} SET email = :email WHERE id = :id',
            ['email' => $email, 'id' => $id]
        );
    }

    public static function updatePassword(int $id, string $passwordHash): void
    {
        Database::execute(
            'UPDATE {users} SET password_hash = :hash WHERE id = :id',
            ['hash' => $passwordHash, 'id' => $id]
        );
    }

    public static function count(): int
    {
        return (int)Database::fetchColumn('SELECT COUNT(*) FROM {users}');
    }
}
