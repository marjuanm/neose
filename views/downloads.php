<?php

	/*
    neoSE is a complete rewrite of SePortal, recreating its functionality.
    Original file name: downloads.php
		Copyright (C) 2026 neoSE & contributors.
    Licensed under GPL-3.0, see the license file on the root project structure for more information.

	*/
	
	use Core\Auth;
	use Core\Helpers;
	
?>
<h1>Gestor de Descargas</h1>

<?php if (Auth::isAdmin()): ?>
<div class="card mb-2">
    <h3>Subir Nuevo Recurso</h3>
    <form method="POST" action="index.php?r=downloads_upload" enctype="multipart/form-data" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
        <div class="form-row">
            <div>
                <label>Título del recurso</label>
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
            <div>
                <label>Nivel de Acceso</label>
                <select name="access_level">
                    <option value="public">Público</option>
                    <option value="registered">Solo Registrados</option>
                </select>
            </div>
        </div>
        <label>Descripción</label>
        <textarea name="description" rows="2"></textarea>
        <label>Archivo (ZIP, PDF, TXT, Office - Máx 20MB)</label>
        <input type="file" name="file" required>
        <button type="submit" class="btn-primary">Subir Archivo</button>
    </form>
</div>
<?php endif; ?>

<div class="grid-cards">
    <?php if (empty($downloads)): ?>
        <div class="card"><p>No hay archivos disponibles para descargar.</p></div>
    <?php else: ?>
        <?php foreach ($downloads as $dl): ?>
            <div class="card">
                <div class="card-meta">
                    <span class="badge"><?= Helpers::e($dl['category_name'] ?? 'Recurso') ?></span>
                    <span><?= Helpers::formatBytes((int)$dl['file_size']) ?></span>
                </div>
                <h3><?= Helpers::e($dl['title']) ?></h3>
                <p><?= Helpers::e($dl['description']) ?></p>
                <div class="card-footer">
                    <span><?= (int)$dl['download_count'] ?> descargas &bull; <?= $dl['access_level'] === 'registered' ? 'Solo usuarios' : 'Libre' ?></span>
                    <a href="index.php?r=download_file&id=<?= (int)$dl['id'] ?>" class="btn-primary-sm">Descargar</a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
