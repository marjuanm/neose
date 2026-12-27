<?php

	/*
    neoSE is a complete rewrite of SePortal, recreating its functionality.
    Original file name: gallery.php
		Copyright (C) 2026 neoSE & contributors.
    Licensed under GPL-3.0, see the license file on the root project structure for more information.

	*/
	
	use Core\Auth;
	use Core\Helpers;
	
?>
<h1>Galería Multimedia</h1>

<?php if (Auth::isAdmin()): ?>
<div class="card mb-2">
    <h3>Subir Imagen a la Galería</h3>
    <form method="POST" action="index.php?r=gallery_upload" enctype="multipart/form-data" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
        <div class="form-row">
            <div>
                <label>Título</label>
                <input type="text" name="title" required>
            </div>
            <div>
                <label>Categoría</label>
                <select name="category_id">
                    <option value="">General</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['id'] ?>"><?= Helpers::e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <label>Descripción</label>
        <input type="text" name="description">
        <label>Imagen (JPEG, PNG, WebP - Máx 5MB)</label>
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
        <button type="submit" class="btn-primary">Publicar Imagen</button>
    </form>
</div>
<?php endif; ?>

<div class="gallery-grid">
    <?php if (empty($items)): ?>
        <div class="card"><p>Aún no hay imágenes en la galería.</p></div>
    <?php else: ?>
        <?php foreach ($items as $img): ?>
            <figure class="gallery-card">
                <img src="<?= Helpers::e($img['thumb_path']) ?>"
                     data-full="<?= Helpers::e($img['image_path']) ?>"
                     data-caption="<?= Helpers::e($img['title'] . ($img['description'] ? ' — ' . $img['description'] : '')) ?>"
                     alt="<?= Helpers::e($img['title']) ?>"
                     class="gallery-trigger">
                <figcaption>
                    <strong><?= Helpers::e($img['title']) ?></strong>
                    <span><?= Helpers::e($img['category_name'] ?? 'General') ?></span>
                </figcaption>
            </figure>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
