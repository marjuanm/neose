<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\View;
use App\Models\Category;
use App\Models\Download;

/** Gestor de descargas: listado, subida (admin) y servicio de archivos. */
class DownloadController
{
    /** @param array<string, mixed> $ctx */
    public static function index(array &$ctx): void
    {
        $ctx['pageTitle']  = 'Descargas - neoSE';
        $ctx['categories'] = Category::getByType('download');
        $ctx['downloads']  = Download::getAll();
        $ctx['view']       = View::shared('site/downloads') ?? '';
    }

    /**
     * Sube un nuevo recurso (ruta action: downloads_upload). Solo admin.
     *
     * @param array<string, mixed> $ctx
     */
    public static function upload(array &$ctx): void
    {
        $config = Helpers::config();

        if (!Auth::isAdmin() || !Helpers::isPost()) {
            Helpers::redirect('downloads');
        }
        if (!Auth::verifyCsrf($_POST['csrf_token'] ?? null)) {
            Helpers::setFlash('danger', 'Token CSRF inválido.');
            Helpers::redirect('downloads');
        }

        $title       = Helpers::postString('title');
        $description = Helpers::postString('description');
        $categoryId  = (int)(($_POST['category_id'] ?? '') ?: 0) ?: null;
        $accessLevel = (($_POST['access_level'] ?? 'public') === 'registered') ? 'registered' : 'public';

        if ($title === '' || empty($_FILES['file']['name'])) {
            Helpers::setFlash('danger', 'El título y el archivo son obligatorios.');
            Helpers::redirect('downloads');
        }

        $file = $_FILES['file'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            Helpers::setFlash('danger', 'Error al subir el archivo.');
            Helpers::redirect('downloads');
        }
        if ((int)$file['size'] > (int)$config['uploads']['max_download_size']) {
            Helpers::setFlash('danger', 'El archivo supera el tamaño máximo permitido.');
            Helpers::redirect('downloads');
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $config['uploads']['allowed_downloads'], true)) {
            Helpers::setFlash('danger', 'Extensión de archivo no permitida.');
            Helpers::redirect('downloads');
        }

        // Carpeta real de uploads (content/uploads/downloads), creada si falta.
        $dir = dirname(__DIR__, 2) . '/content/uploads/downloads';
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            Helpers::setFlash('danger', 'No se pudo preparar la carpeta de descargas.');
            Helpers::redirect('downloads');
        }

        $safeName = bin2hex(random_bytes(16)) . '.' . $ext;
        $destPath = $dir . '/' . $safeName;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            Helpers::setFlash('danger', 'No se pudo guardar el archivo en el servidor.');
            Helpers::redirect('downloads');
        }

        /** @var array<string, mixed> $user */
        $user = Auth::user() ?? [];

        Download::create([
            'category_id'   => $categoryId,
            'uploader_id'   => (int)($user['id'] ?? 0),
            'title'         => $title,
            'description'   => $description,
            'file_path'     => $safeName,
            'original_name' => basename((string)$file['name']),
            'file_size'     => (int)$file['size'],
            'access_level'  => $accessLevel,
        ]);

        Helpers::setFlash('success', 'Recurso publicado en descargas.');
        Helpers::redirect('downloads');
    }

    /**
     * Sirve el archivo con control de acceso (ruta action: download_file).
     * Los archivos NUNCA se exponen por URL directa (carpeta denegada en .htaccess).
     *
     * @param array<string, mixed> $ctx
     */
    public static function file(array &$ctx): void
    {
        // {id} viene de la URL amigable /download/{id}; fallback legacy ?r=download_file&id=…
        $id   = (int)($ctx['id'] ?? $_GET['id'] ?? 0);
        $item = $id > 0 ? Download::getById($id) : null;

        if ($item === null) {
            Helpers::setFlash('danger', 'El archivo solicitado no existe.');
            Helpers::redirect('downloads');
        }

        if ($item['access_level'] === 'registered' && !Auth::check()) {
            Helpers::setFlash('warning', 'Debes iniciar sesión para descargar este recurso.');
            Helpers::redirect('login');
        }

        $fullPath = dirname(__DIR__, 2) . '/content/uploads/downloads/' . basename((string)$item['file_path']);
        if (!is_file($fullPath)) {
            Helpers::setFlash('danger', 'Archivo físico no encontrado en el servidor.');
            Helpers::redirect('downloads');
        }

        Download::incrementCount($id);

        $filename = str_replace(['"', "\r", "\n"], '', (string)$item['original_name']);

        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($fullPath));

        readfile($fullPath);
        exit;
    }
}
