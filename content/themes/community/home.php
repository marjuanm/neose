<?php

	/*
    neoSE is a complete rewrite of SePortal, recreating its functionality.
    Original file name: home.php
		Copyright (C) 2026 neoSE & contributors.
    Licensed under GPL-3.0, see the license file on the root project structure for more information.

	*/
	
	use Core\Helpers;
	
?>
<div class="three-col-layout">
    <!-- Columna izquierda: widgets -->
    <aside class="sidebar-left" aria-label="Barra lateral izquierda">
        <section class="widget">
            <h2 class="widget-title">Categorías</h2>
            <div class="filter-pills">
                <a href="index.php?r=home" class="pill <?= empty($activeCat) ? 'active' : '' ?>">Todas</a>
                <?php foreach ($categories as $cat): ?>
                    <a href="index.php?r=home&cat=<?= (int)$cat['id'] ?>" class="pill <?= ($activeCat ?? 0) === (int)$cat['id'] ? 'active' : '' ?>">
                        <?= Helpers::e($cat['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="widget">
            <h2 class="widget-title">Widget Izquierdo</h2>
            <p class="muted">Aquí puedes colocar enlaces, navegación secundaria o avisos.</p>
        </section>
    </aside>

    <!-- Columna central: contenido principal -->
    <div class="main-column">
        <section class="page-header">
            <h1>Publicaciones Recientes</h1>
        </section>

        <?php if (empty($articles)): ?>
            <div class="card"><p>No hay artículos publicados en esta sección todavía.</p></div>
        <?php else: ?>
            <div class="grid-cards">
                <?php foreach ($articles as $art): ?>
                    <article class="card article-card">
                        <div class="card-meta">
                            <span class="badge"><?= Helpers::e($art['category_name'] ?? 'General') ?></span>
                            <span><?= date('d/m/Y', strtotime($art['created_at'])) ?></span>
                        </div>
                        <h2><a href="index.php?r=article&slug=<?= urlencode($art['slug']) ?>"><?= Helpers::e($art['title']) ?></a></h2>
                        <p><?= Helpers::e($art['summary']) ?></p>
                        <div class="card-footer">
                            <span>Por <strong><?= Helpers::e($art['author']) ?></strong> &bull; <?= (int)$art['views'] ?> lecturas</span>
                            <a href="index.php?r=article&slug=<?= urlencode($art['slug']) ?>" class="link-more">Leer más &rarr;</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Columna derecha: widgets -->
    <aside class="sidebar-right" aria-label="Barra lateral derecha">
        <section class="widget">
            <h2 class="widget-title">Widget Derecho</h2>
            <p class="muted">Espacio para populares, estadísticas, galería o bloques del tema.</p>
        </section>
    </aside>
</div>