SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Table users
CREATE TABLE IF NOT EXISTS `nse_users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'user') NOT NULL DEFAULT 'user',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`),
  UNIQUE KEY `uk_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table categories
CREATE TABLE IF NOT EXISTS `nse_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `type` ENUM('article', 'download', 'gallery') NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_slug_type` (`slug`, `type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table articles
CREATE TABLE IF NOT EXISTS `nse_articles` (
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
  CONSTRAINT `fk_articles_category`
    FOREIGN KEY (`category_id`) REFERENCES `nse_categories` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_articles_author`
    FOREIGN KEY (`author_id`) REFERENCES `nse_users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table comments
CREATE TABLE IF NOT EXISTS `nse_comments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `article_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `body` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_article` (`article_id`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `fk_comments_article`
    FOREIGN KEY (`article_id`) REFERENCES `nse_articles` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_comments_user`
    FOREIGN KEY (`user_id`) REFERENCES `nse_users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table downloads
CREATE TABLE IF NOT EXISTS `nse_downloads` (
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
  CONSTRAINT `fk_downloads_category`
    FOREIGN KEY (`category_id`) REFERENCES `nse_categories` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_downloads_uploader`
    FOREIGN KEY (`uploader_id`) REFERENCES `nse_users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table gallery
CREATE TABLE IF NOT EXISTS `nse_gallery_items` (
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
  CONSTRAINT `fk_gallery_category`
    FOREIGN KEY (`category_id`) REFERENCES `nse_categories` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_gallery_uploader`
    FOREIGN KEY (`uploader_id`) REFERENCES `nse_users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table menubar_role
CREATE TABLE IF NOT EXISTS `nse_menubar_role` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(220) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table menubar_items_role
CREATE TABLE IF NOT EXISTS `nse_menubar_items_role` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(220) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table menubar
CREATE TABLE IF NOT EXISTS `nse_menubar` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(220) NOT NULL,
  `role` INT UNSIGNED NULL,
  `author_id` INT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_slug` (`slug`),
  KEY `idx_role` (`role`),
  KEY `idx_author` (`author_id`),
  CONSTRAINT `fk_menubar_author`
    FOREIGN KEY (`author_id`) REFERENCES `nse_users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table menubar_items
CREATE TABLE IF NOT EXISTS `nse_menubar_items` (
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
  CONSTRAINT `fk_menubar_items_author`
    FOREIGN KEY (`author_id`) REFERENCES `nse_users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_menubar_items_role`
    FOREIGN KEY (`role`) REFERENCES `nse_menubar_items_role` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table plugins
CREATE TABLE IF NOT EXISTS `nse_plugins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `author_id` INT UNSIGNED NULL DEFAULT NULL,
  `slug` VARCHAR(220) NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `version` VARCHAR(30) NOT NULL DEFAULT '1.0.0',
  `description` MEDIUMTEXT NOT NULL,
  `enable` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_plugin_slug` (`slug`),
  KEY `idx_author` (`author_id`),
  CONSTRAINT `fk_plugins_author`
    FOREIGN KEY (`author_id`) REFERENCES `nse_users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Initial user (Usuario Admin: admin / password)
INSERT INTO `nse_users` (`username`, `email`, `password_hash`, `role`) VALUES
('admin', 'admin@neose.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Categories data
INSERT INTO `nse_categories` (`name`, `slug`, `type`) VALUES
('Noticias Generales', 'noticias-generales', 'article'),
('Tutoriales y Guías', 'tutoriales-guias', 'article'),
('Software y Utilidades', 'software-utilidades', 'download'),
('Documentación', 'documentacion', 'download'),
('Capturas del Portal', 'capturas-portal', 'gallery'),
('Eventos', 'eventos', 'gallery');

-- Welcome article
INSERT INTO `nse_articles` (`category_id`, `author_id`, `title`, `slug`, `summary`, `content`, `status`) VALUES
(1, 1, 'Bienvenido a neoSE 1.0', 'bienvenido-a-neose-1-0',
'Presentamos la nueva arquitectura web modular construida desde cero en PHP 8+, MySQLi preparado y diseño responsivo puro.',
'<p><strong>neoSE</strong> es un portal web ligero, seguro y rápido diseñado sin dependencias de frameworks externos.</p><p>Incluye gestión de usuarios con contraseñas cifradas, publicación de artículos con comentarios dinámicos, gestor de descargas con rutas protegidas y una galería multimedia con vista previa instantánea.</p>',
'published');

-- Menubar_role data
INSERT INTO `nse_menubar_role` (`slug`) VALUES
('primary'),
('secondary'),
('other');

-- Menubar_items_role data
INSERT INTO `nse_menubar_items_role` (`slug`) VALUES
('action'),
('custom_link'),
('other');

-- Menubars data
INSERT INTO `nse_menubar` (`slug`, `role`, `author_id`) VALUES
('main-menu', 1, 1);

-- Menubar_items data
INSERT INTO `nse_menubar_items` (`parent_id`, `author_id`, `slug`, `title`, `role`, `position`, `auth`) VALUES
(1, 1, 'home', 'Home', 1, 0, 0),
(1, 1, 'forums', 'Forums', 1, 1, 0),
(1, 1, 'gallery', 'Gallery', 1, 2, 1),
(1, 1, 'downloads', 'Downloads', 1, 3, 1),
(1, 1, 'links', 'Links', 1, 4, 0),
(1, 1, 'members', 'Members', 1, 5, 0),
(1, 1, 'search', 'Search', 1, 6, 0);

-- Plugins data
INSERT INTO `nse_plugins` (`author_id`, `slug`, `title`, `version`, `description`, `enable`) VALUES
(1, 'blog', 'Blogs and media', '0.0.1', 'Publish articles and news in chronological order.', 1),
(1, 'forums', 'Discussion forums', '0.0.1', 'Hierarchical forum system.', 1),
(1, 'gallery', 'Images gallery', '0.0.1', 'Image gallery for managing self-hosted photo galleries and multimedia files.', 1),
(1, 'downloads', 'Downloads', '0.0.1', 'A system for downloading files that are self-hosted and shared by members of the community.', 1),
(1, 'links', 'Shared links', '0.0.1', 'A link-sharing system that allows community members to share links of interest.', 1),
(1, 'members', 'Members', '0.0.1', 'List of members on the community.', 1),
(1, 'search', 'Search', '0.0.1', 'Search module that allows you to select which part of the community search information.', 1);

-- Halt delete role from menubar_role if is in use on menubar
ALTER TABLE `nse_menubar`
  ADD CONSTRAINT `fk_menubar_role`
    FOREIGN KEY (`role`) REFERENCES `nse_menubar_role` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE;

SET FOREIGN_KEY_CHECKS = 1;