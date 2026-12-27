<?php

	/*
    neoSE is a complete rewrite of SePortal, recreating its functionality.
    Original file name: DownloadModule.php
		Copyright (C) 2026 neoSE & contributors.
    Licensed under GPL-3.0, see the license file on the root project structure for more information.

	*/

	declare(strict_types=1);
	namespace Modules;

	use Core\Auth;
	use Core\Database;
	use Core\Helpers;

	class DownloadModule
	{
    
		public static function getAll(): array
    {
        return Database::fetchAll(
            'SELECT d.*, c.name AS category_name, u.username AS uploader
             FROM downloads d
             LEFT JOIN {categories} c ON d.category_id = c.id
             JOIN {users} u ON d.uploader_id = u.id
             ORDER BY d.created_at DESC'
        );
    }

    public static function upload(array $config): void
    {
        if (!Auth::isAdmin() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            Helpers::redirect('downloads');
        }
        if (!Auth::verifyCsrf($_POST['csrf_token'] ?? null)) {
            Helpers::setFlash('danger', 'Token CSRF inválido.');
            Helpers::redirect('downloads');
        }

        $title       = trim((string)($_POST['title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $categoryId  = (int)($_POST['category_id'] ?? 0) ?: null;
        $accessLevel = ($_POST['access_level'] ?? 'public') === 'registered' ? 'registered' : 'public';

        if ($title === '' || empty($_FILES['file']['name'])) {
            Helpers::setFlash('danger', 'El título y el archivo son obligatorios.');
            Helpers::redirect('downloads');
        }

        $file = $_FILES['file'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            Helpers::setFlash('danger', 'Error al subir el archivo.');
            Helpers::redirect('downloads');
        }
        if ($file['size'] > $config['uploads']['max_download_size']) {
            Helpers::setFlash('danger', 'El archivo supera el tamaño máximo permitido.');
            Helpers::redirect('downloads');
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $config['uploads']['allowed_downloads'], true)) {
            Helpers::setFlash('danger', 'Extensión de archivo no permitida.');
            Helpers::redirect('downloads');
        }

        $safeName = bin2hex(random_bytes(16)) . '.' . $ext;
        $destPath = __DIR__ . '/../uploads/downloads/' . $safeName;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            Helpers::setFlash('danger', 'No se pudo guardar el archivo en el servidor.');
            Helpers::redirect('downloads');
        }

        Database::query(
            'INSERT INTO downloads (category_id, uploader_id, title, description, file_path, original_name, file_size, access_level)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            'iissssis',
            [$categoryId, Auth::user()['id'], $title, $description, $safeName, basename($file['name']), (int)$file['size'], $accessLevel]
        );

        Helpers::setFlash('success', 'Recurso publicado en descargas.');
        Helpers::redirect('downloads');
    }

    public static function serveFile(int $id): void
    {
        $item = Database::fetchOne('SELECT * FROM {downloads} WHERE id = ? LIMIT 1', 'i', [$id]);
        if (!$item) {
            Helpers::setFlash('danger', 'El archivo solicitado no existe.');
            Helpers::redirect('downloads');
        }

        if ($item['access_level'] === 'registered' && !Auth::check()) {
            Helpers::setFlash('warning', 'Debes iniciar sesión para descargar este recurso.');
            Helpers::redirect('login');
        }

        $fullPath = __DIR__ . '/../uploads/downloads/' . basename($item['file_path']);
        if (!is_file($fullPath)) {
            Helpers::setFlash('danger', 'Archivo físico no encontrado en el servidor.');
            Helpers::redirect('downloads');
        }

        Database::query('UPDATE {downloads} SET download_count = download_count + 1 WHERE id = ?', 'i', [$id]);

        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $item['original_name']) . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($fullPath));
        readfile($fullPath);
        exit;
    }

	}
	
?>