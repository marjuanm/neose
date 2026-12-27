<?php

	/*
    neoSE is a complete rewrite of SePortal, recreating its functionality.
    Original file name: GalleryModule.php
		Copyright (C) 2026 neoSE & contributors.
    Licensed under GPL-3.0, see the license file on the root project structure for more information.

	*/

	declare(strict_types=1);
	namespace Modules;

	use Core\Auth;
	use Core\Database;
	use Core\Helpers;

	class GalleryModule
	{
    
		public static function getAll(): array
    {
        return Database::fetchAll(
            'SELECT g.*, c.name AS category_name, u.username AS uploader
             FROM {gallery_items} g
             LEFT JOIN {categories} c ON g.category_id = c.id
             JOIN {users} u ON g.uploader_id = u.id
             ORDER BY g.created_at DESC'
        );
    }

    public static function upload(array $config): void
    {
        if (!Auth::isAdmin() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            Helpers::redirect('gallery');
        }
        if (!Auth::verifyCsrf($_POST['csrf_token'] ?? null)) {
            Helpers::setFlash('danger', 'Token CSRF inválido.');
            Helpers::redirect('gallery');
        }

        $title       = trim((string)($_POST['title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $categoryId  = (int)($_POST['category_id'] ?? 0) ?: null;

        if ($title === '' || empty($_FILES['image']['name'])) {
            Helpers::setFlash('danger', 'El título y la imagen son obligatorios.');
            Helpers::redirect('gallery');
        }

        $file = $_FILES['image'];
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > $config['uploads']['max_image_size']) {
            Helpers::setFlash('danger', 'Error o tamaño excedido en la imagen.');
            Helpers::redirect('gallery');
        }

        $finfo = new info(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
        if (!in_array($mime, $config['uploads']['allowed_images'], true)) {
            Helpers::setFlash('danger', 'Solo se permiten imágenes JPEG, PNG o WebP.');
            Helpers::redirect('gallery');
        }

        $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $ext = $extMap[$mime];
        $baseName = bin2hex(random_bytes(16)) . '.' . $ext;

        $origRel  = 'uploads/gallery/' . $baseName;
        $thumbRel = 'uploads/gallery/thumbs/' . $baseName;
        $origAbs  = __DIR__ . '/../' . $origRel;
        $thumbAbs = __DIR__ . '/../' . $thumbRel;

        if (!move_uploaded_file($file['tmp_name'], $origAbs)) {
            Helpers::setFlash('danger', 'Error al guardar la imagen.');
            Helpers::redirect('gallery');
        }

        // Generar miniatura si GD está disponible, de lo contrario usar la original
        if (!self::createThumbnail($origAbs, $thumbAbs, $mime, 480)) {
            copy($origAbs, $thumbAbs);
        }

        Database::query(
            'INSERT INTO {gallery_items} (category_id, uploader_id, title, description, image_path, thumb_path)
             VALUES (?, ?, ?, ?, ?, ?)',
            'iissss',
            [$categoryId, Auth::user()['id'], $title, $description, $origRel, $thumbRel]
        );

        Helpers::setFlash('success', 'Imagen añadida a la galería.');
        Helpers::redirect('gallery');
    }

    private static function createThumbnail(string $src, string $dest, string $mime, int $maxWidth): bool
    {
        if (!function_exists('imagecreatetruecolor')) {
            return false;
        }

        switch ($mime) {
            case 'image/jpeg':
                $img = @imagecreatefromjpeg($src);
                break;
            case 'image/png':
                $img = @imagecreatefrompng($src);
                break;
            case 'image/webp':
                $img = @imagecreatefromwebp($src);
                break;
            default:
                $img = false;
        }

        if (!$img) {
            return false;
        }

        $w = imagesx($img);
        $h = imagesy($img);
        if ($w <= $maxWidth) {
            imagedestroy($img);
            return false;
        }

        $newW = $maxWidth;
        $newH = (int)round(($h / $w) * $newW);
        $thumb = imagecreatetruecolor($newW, $newH);
        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
        imagecopyresampled($thumb, $img, 0, 0, 0, 0, $newW, $newH, $w, $h);

        switch ($mime) {
            case 'image/jpeg':
                $saved = imagejpeg($thumb, $dest, 85);
                break;
            case 'image/png':
                $saved = imagepng($thumb, $dest, 8);
                break;
            case 'image/webp':
                $saved = imagewebp($thumb, $dest, 85);
                break;
            default:
                $saved = false;
        }

        imagedestroy($img);
        imagedestroy($thumb);
        return $saved;
    }

	}
	
?>