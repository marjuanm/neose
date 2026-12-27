<?php

	/*
    neoSE is a complete rewrite of SePortal, recreating its functionality.
    Original file name: article.php
		Copyright (C) 2026 neoSE & contributors.
    Licensed under GPL-3.0, see the license file on the root project structure for more information.

	*/
	use Core\Auth;
	use Core\Helpers;
	
?>
<article class="card article-full">
    <div class="card-meta">
        <span class="badge"><?= Helpers::e($article['category_name'] ?? 'General') ?></span>
        <span>Publicado el <?= date('d/m/Y H:i', strtotime($article['created_at'])) ?> por <strong><?= Helpers::e($article['author']) ?></strong></span>
        <span><?= (int)$article['views'] ?> vistas</span>
    </div>
    <h1><?= Helpers::e($article['title']) ?></h1>
    <div class="article-body">
        <?= $article['content'] ?>
    </div>
</article>

<section class="card comments-section">
    <h3>Comentarios (<span id="commentCount"><?= count($comments) ?></span>)</h3>
    <div id="commentsList" class="comments-list">
        <?php if (empty($comments)): ?>
            <p class="muted" id="noCommentsMsg">Sé el primero en comentar este artículo.</p>
        <?php else: ?>
            <?php foreach ($comments as $cm): ?>
                <div class="comment-item">
                    <div class="comment-header">
                        <strong><?= Helpers::e($cm['username']) ?></strong>
                        <span><?= date('d/m/Y H:i', strtotime($cm['created_at'])) ?></span>
                    </div>
                    <p><?= nl2br(Helpers::e($cm['body'])) ?></p>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if (Auth::check()): ?>
        <form id="commentForm" class="form-stack mt-1">
            <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
            <input type="hidden" name="article_id" value="<?= (int)$article['id'] ?>">
            <label for="commentBody">Añadir un comentario</label>
            <textarea id="commentBody" name="body" rows="3" required placeholder="Escribe tu opinión..."></textarea>
            <button type="submit" class="btn-primary">Publicar comentario</button>
        </form>
    <?php else: ?>
        <p class="muted mt-1"><a href="index.php?r=login">Inicia sesión</a> para dejar un comentario.</p>
    <?php endif; ?>
</section>
