<?php

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\Url;

/** @var array<string, mixed>|null $article */
?>
<article class="card article-full">
    <div class="card-meta">
        <span class="badge"><?= Helpers::e($article['category_name'] ?? 'General') ?></span>
        <span>Publicado el <?= date('d/m/Y H:i', strtotime((string)$article['created_at'])) ?> por <strong><?= Helpers::e($article['author'] ?? '') ?></strong></span>
        <span><?= (int)($article['views'] ?? 0) ?> vistas</span>
    </div>
    <h1><?= Helpers::e($article['title'] ?? '') ?></h1>
    <div class="article-body">
        <?= $article['content'] ?? '' /* saneado con Helpers::sanitizeHtml() al crearse el artículo */ ?>
    </div>
</article>

<section class="card comments-section">
    <h3>Comentarios (<span id="commentCount"><?= count($comments ?? []) ?></span>)</h3>
    <div id="commentsList" class="comments-list">
        <?php if (empty($comments)): ?>
            <p class="muted" id="noCommentsMsg">Sé el primero en comentar este artículo.</p>
        <?php else: ?>
            <?php foreach ($comments as $cm): ?>
                <div class="comment-item">
                    <div class="comment-header">
                        <strong><?= Helpers::e($cm['username'] ?? '') ?></strong>
                        <span><?= date('d/m/Y H:i', strtotime((string)$cm['created_at'])) ?></span>
                    </div>
                    <p><?= nl2br(Helpers::e($cm['body'] ?? '')) ?></p>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if (Auth::check()): ?>
        <form id="commentForm" class="form-stack mt-1" data-url="<?= Helpers::e(Url::to('comment_add')) ?>">
            <input type="hidden" name="csrf_token" value="<?= Helpers::e(Auth::csrfToken()) ?>">
            <input type="hidden" name="article_id" value="<?= (int)($article['id'] ?? 0) ?>">
            <label for="commentBody">Añadir un comentario</label>
            <textarea id="commentBody" name="body" rows="3" required placeholder="Escribe tu opinión..."></textarea>
            <button type="submit" class="btn-primary">Publicar comentario</button>
        </form>
    <?php else: ?>
        <p class="muted mt-1"><a href="<?= Helpers::e(Url::to('login')) ?>">Inicia sesión</a> para dejar un comentario.</p>
    <?php endif; ?>
</section>
