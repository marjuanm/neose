<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\View;
use App\Models\Category;
use App\Models\GalleryItem;

/** Galería multimedia: listado y subida (admin) con miniaturas GD. */
class GalleryController
{
    private const THUMB_MAX_WIDTH = 480;

    /** @param array<string, mixed> $ctx */
    public static function index(array &$ctx): void
    {
        $ctx['pageTitle'] = 'Galería - neoSE';
        $ctx['categories'] = Category::getByType('gallery');
        $ctx['items']      = GalleryItem::getAll();
        $ctx['view']       = View::shared('site/gallery') ?? '';
    }

    /**
     * Sube una imagen a la galería (ruta action: gallery_upload). Solo admin.
     *
     * @param array<string, mixed> $ctx
     */
    public static function upload(array &$ctx): void
    {
        $config = Helpers::config();

        if (!Auth::isAdmin() || !Helpers::isPost()) {
            Helpers::redirect('gallery');
        }
        if (!Auth::verifyCsrf($_POST['csrf_token'] ?? null)) {
            Helpers::setFlash('danger', 'Token CSRF inválido.');
            Helpers::redirect('gallery');
        }

        $title       = Helpers::postString('title');
        $description = Helpers::postString('description');
        $categoryId  = (int)(($_POST['category_id'] ?? '') ?: 0) ?: null;

        if ($title === '' || empty($_FILES['image']['name'])) {
            Helpers::setFlash('danger', 'El título y la imagen son obligatorios.');
            Helpers::redirect('gallery');
        }

        $file = $_FILES['image'];
        if ($file['error'] !== UPLOAD_ERR_OK || (int)$file['size'] > (int)$config['uploads']['max_image_size']) {
            Helpers::setFlash('danger', 'Error o tamaño excedido en la imagen.');
            Helpers::redirect('gallery');
        }

        // Verificación real del tipo MIME con finfo (no confiar en la extensión).
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
        if (!in_array($mime, $config['uploads']['allowed_images'], true)) {
            Helpers::setFlash('danger', 'Solo se permiten imágenes JPEG, PNG o WebP.');
            Helpers::redirect('gallery');
        }

        $extMap  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $ext     = $extMap[$mime];
        $baseName = bin2hex(random_bytes(16)) . '.' . $ext;

        // Rutas relativas (se guardan en BD) y absolutas (filesystem).
        $origRel  = 'content/uploads/gallery/' . $baseName;
        $thumbRel = 'content/uploads/gallery/thumbs/' . $baseName;
        $origAbs  = dirname(__DIR__, 2) . '/' . $origRel;
        $thumbAbs = dirname(__DIR__, 2) . '/' . $thumbRel;

        foreach ([dirname($origAbs), dirname($thumbAbs)] as $dir) {
            if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
                Helpers::setFlash('danger', 'No se pudo preparar la carpeta de la galería.');
                Helpers::redirect('gallery');
            }
        }

        if (!move_uploaded_file($file['tmp_name'], $origAbs)) {
            Helpers::setFlash('danger', 'Error al guardar la imagen.');
            Helpers::redirect('gallery');
        }

        // Miniatura si GD está disponible; si no, se copia la original.
        if (!self::createThumbnail($origAbs, $thumbAbs, $mime, self::THUMB_MAX_WIDTH)) {
            copy($origAbs, $thumbAbs);
        }

        /** @var array<string, mixed> $user */
        $user = Auth::user() ?? [];

        GalleryItem::create([
            'category_id'  => $categoryId,
            'uploader_id'  => (int)($user['id'] ?? 0),
            'title'        => $title,
            'description'  => $description,
            'image_path'   => $origRel,
            'thumb_path'   => $thumbRel,
        ]);

        Helpers::setFlash('success', 'Imagen añadida a la galería.');
        Helpers::redirect('gallery');
    }

    private static function createThumbnail(string $src, string $dest, string $mime, int $maxWidth): bool
    {
        if (!function_exists('imagecreatetruecolor')) {
            return false;
        }

        $img = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($src),
            'image/png'  => @imagecreatefrompng($src),
            'image/webp' => @imagecreatefromwebp($src),
            default      => false,
        };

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

        $saved = match ($mime) {
            'image/jpeg' => imagejpeg($thumb, $dest, 85),
            'image/png'  => imagepng($thumb, $dest, 8),
            'image/webp' => imagewebp($thumb, $dest, 85),
            default      => false,
        };

        imagedestroy($img);
        imagedestroy($thumb);

        return $saved;
    }
}
