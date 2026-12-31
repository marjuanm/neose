<?php

declare(strict_types=1);

namespace App\Actions\Database;

/**
 * Esquema canónico de la base de datos de neoSE.
 *
 * Fuente única de verdad: lo usa el instalador (app/Actions/Install) y,
 * en el futuro, el actualizador/migrador (app/Actions/Upgrade, app/Actions/Migrate).
 *
 * El prefijo de tablas (ej: "nse_") se interpola al construir cada sentencia.
 */
class Schema
{
    /**
     * Sentencias DDL (CREATE TABLE) en orden respetando claves foráneas.
     *
     * @return array<int, string>
     */
    public static function statements(string $prefix): array
    {
        $p = self::sanitizePrefix($prefix);

        $tables = [
            // users
            "CREATE TABLE IF NOT EXISTS `{$p}users` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `username` VARCHAR(50) NOT NULL,
                `email` VARCHAR(120) NOT NULL,
                `password_hash` VARCHAR(255) NOT NULL,
                `role` ENUM('admin', 'user') NOT NULL DEFAULT 'user',
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_username` (`username`),
                UNIQUE KEY `uk_email` (`email`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // categories
            "CREATE TABLE IF NOT EXISTS `{$p}categories` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(100) NOT NULL,
                `slug` VARCHAR(120) NOT NULL,
                `type` ENUM('article', 'download', 'gallery') NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_slug_type` (`slug`, `type`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // articles
            "CREATE TABLE IF NOT EXISTS `{$p}articles` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `category_id` INT UNSIGNED NULL,
                `author_id` INT UNSIGNED NOT NULL,
                `title` VARCHAR(200) NOT NULL,
                `slug` VARCHAR(220) NOT NULL,
                `summary` TEXT NOT NULL,
                `content` MEDIUMTEXT NOT NULL,
                `views` INT UNSIGNED NOT NULL DEFAULT 0,
                `status` ENUM('published', 'draft') NOT NULL DEFAULT 'published',
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_article_slug` (`slug`),
                KEY `idx_category` (`category_id`),
                KEY `idx_author` (`author_id`),
                CONSTRAINT `fk_articles_category` FOREIGN KEY (`category_id`)
                    REFERENCES `{$p}categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
                CONSTRAINT `fk_articles_author` FOREIGN KEY (`author_id`)
                    REFERENCES `{$p}users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // comments
            "CREATE TABLE IF NOT EXISTS `{$p}comments` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `article_id` INT UNSIGNED NOT NULL,
                `user_id` INT UNSIGNED NOT NULL,
                `body` TEXT NOT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_article` (`article_id`),
                KEY `idx_user` (`user_id`),
                CONSTRAINT `fk_comments_article` FOREIGN KEY (`article_id`)
                    REFERENCES `{$p}articles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `fk_comments_user` FOREIGN KEY (`user_id`)
                    REFERENCES `{$p}users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // downloads
            "CREATE TABLE IF NOT EXISTS `{$p}downloads` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `category_id` INT UNSIGNED NULL,
                `uploader_id` INT UNSIGNED NOT NULL,
                `title` VARCHAR(150) NOT NULL,
                `description` TEXT NOT NULL,
                `file_path` VARCHAR(255) NOT NULL,
                `original_name` VARCHAR(255) NOT NULL,
                `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
                `access_level` ENUM('public', 'registered') NOT NULL DEFAULT 'public',
                `download_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_category` (`category_id`),
                KEY `idx_uploader` (`uploader_id`),
                CONSTRAINT `fk_downloads_category` FOREIGN KEY (`category_id`)
                    REFERENCES `{$p}categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
                CONSTRAINT `fk_downloads_uploader` FOREIGN KEY (`uploader_id`)
                    REFERENCES `{$p}users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // gallery_items
            "CREATE TABLE IF NOT EXISTS `{$p}gallery_items` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `category_id` INT UNSIGNED NULL,
                `uploader_id` INT UNSIGNED NOT NULL,
                `title` VARCHAR(150) NOT NULL,
                `description` TEXT NULL,
                `image_path` VARCHAR(255) NOT NULL,
                `thumb_path` VARCHAR(255) NOT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_category` (`category_id`),
                KEY `idx_uploader` (`uploader_id`),
                CONSTRAINT `fk_gallery_category` FOREIGN KEY (`category_id`)
                    REFERENCES `{$p}categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
                CONSTRAINT `fk_gallery_uploader` FOREIGN KEY (`uploader_id`)
                    REFERENCES `{$p}users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // menubar_role
            "CREATE TABLE IF NOT EXISTS `{$p}menubar_role` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `slug` VARCHAR(220) NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_slug` (`slug`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // menubar_items_role
            "CREATE TABLE IF NOT EXISTS `{$p}menubar_items_role` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `slug` VARCHAR(220) NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_slug` (`slug`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // menubar
            "CREATE TABLE IF NOT EXISTS `{$p}menubar` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `slug` VARCHAR(220) NOT NULL,
                `role` INT UNSIGNED NULL,
                `author_id` INT UNSIGNED NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_slug` (`slug`),
                KEY `idx_role` (`role`),
                KEY `idx_author` (`author_id`),
                CONSTRAINT `fk_menubar_role` FOREIGN KEY (`role`)
                    REFERENCES `{$p}menubar_role` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
                CONSTRAINT `fk_menubar_author` FOREIGN KEY (`author_id`)
                    REFERENCES `{$p}users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // menubar_items
            "CREATE TABLE IF NOT EXISTS `{$p}menubar_items` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `parent_id` INT UNSIGNED NULL DEFAULT NULL,
                `author_id` INT UNSIGNED NULL DEFAULT NULL,
                `slug` VARCHAR(220) NOT NULL,
                `title` VARCHAR(150) NOT NULL,
                `role` INT UNSIGNED NOT NULL,
                `target` VARCHAR(220) NULL DEFAULT NULL,
                `position` INT UNSIGNED NOT NULL DEFAULT 0,
                `auth` INT UNSIGNED NOT NULL DEFAULT 0,
                `url` VARCHAR(400) NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_slug_parent_id` (`parent_id`, `slug`),
                KEY `idx_role` (`role`),
                KEY `idx_author` (`author_id`),
                CONSTRAINT `fk_menubar_items_author` FOREIGN KEY (`author_id`)
                    REFERENCES `{$p}users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
                CONSTRAINT `fk_menubar_items_role` FOREIGN KEY (`role`)
                    REFERENCES `{$p}menubar_items_role` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ];

        return $tables;
    }

    /**
     * Datos iniciales (categorías, menús y artículo de bienvenida).
     * INSERT IGNORE => idempotente si se relanza sobre una BD existente.
     *
     * @return array<int, string>
     */
    public static function seedStatements(string $prefix, int $adminId): array
    {
        $p = self::sanitizePrefix($prefix);

        return [
            // Categorías
            "INSERT IGNORE INTO `{$p}categories` (`name`, `slug`, `type`) VALUES
                ('Noticias Generales', 'noticias-generales', 'article'),
                ('Tutoriales y Guías', 'tutoriales-guias', 'article'),
                ('Software y Utilidades', 'software-utilidades', 'download'),
                ('Documentación', 'documentacion', 'download'),
                ('Capturas del Portal', 'capturas-portal', 'gallery'),
                ('Eventos', 'eventos', 'gallery')",

            // Roles de menubar
            "INSERT IGNORE INTO `{$p}menubar_role` (`slug`) VALUES ('primary'), ('secondary'), ('other')",

            // Roles de items de menubar
            "INSERT IGNORE INTO `{$p}menubar_items_role` (`slug`) VALUES ('action'), ('custom_link'), ('other')",

            // Menú principal
            "INSERT IGNORE INTO `{$p}menubar` (`slug`, `role`, `author_id`) VALUES ('main-menu', 1, " . $adminId . ")",

            // Items del menú principal
            "INSERT IGNORE INTO `{$p}menubar_items` (`parent_id`, `author_id`, `slug`, `title`, `role`, `position`, `auth`) VALUES
                (1, " . $adminId . ", 'home', 'Home', 1, 0, 0),
                (1, " . $adminId . ", 'forums', 'Forums', 1, 1, 0),
                (1, " . $adminId . ", 'gallery', 'Gallery', 1, 2, 1),
                (1, " . $adminId . ", 'downloads', 'Downloads', 1, 3, 1),
                (1, " . $adminId . ", 'links', 'Links', 1, 4, 0),
                (1, " . $adminId . ", 'members', 'Members', 1, 5, 0),
                (1, " . $adminId . ", 'search', 'Search', 1, 6, 0)",

            // Artículo de bienvenida
            "INSERT IGNORE INTO `{$p}articles`
                (`category_id`, `author_id`, `title`, `slug`, `summary`, `content`, `status`)
             VALUES
                (1, " . $adminId . ", 'Bienvenido a neoSE', 'bienvenido-a-neose',
                 'Presentamos la nueva arquitectura web modular construida desde cero en PHP 8+ con PDO y diseño responsivo puro.',
                 '<p><strong>neoSE</strong> es un portal web ligero, seguro y rápido diseñado sin dependencias de frameworks externos.</p><p>Incluye gestión de usuarios con contraseñas cifradas, publicación de artículos con comentarios dinámicos, gestor de descargas con rutas protegidas y una galería multimedia con vista previa instantánea.</p>',
                 'published')",
        ];
    }

    private static function sanitizePrefix(string $prefix): string
    {
        return (string)preg_replace('/[^a-zA-Z0-9_]/', '', $prefix);
    }
}
