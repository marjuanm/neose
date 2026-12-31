<?php

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\Url;
?>
<h1>Administración de Artículos</h1>

<div class="card mb-2">
    <h3>Redactar Nuevo Artículo</h3>
    <form method="POST" action="<?= Helpers::e(Url::to('admin_articles')) ?>" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= Helpers::e(Auth::csrfToken()) ?>">
        <label>Título</label>
        <input type="text" name="title" required>
        <div class="form-row">
            <div>
                <label>Categoría</label>
                <select name="category_id">
                    <option value="">Sin categoría</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['id'] ?>"><?= Helpers::e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label>Estado</label>
                <select name="status">
                    <option value="published">Publicado</option>
                    <option value="draft">Borrador</option>
                </select>
            </div>
        </div>
        <label>Resumen corto</label>
        <textarea name="summary" rows="2" required></textarea>
        <label>Contenido (HTML básico permitido: &lt;p&gt;, &lt;strong&gt;, &lt;em&gt;, &lt;ul&gt;, &lt;li&gt;, &lt;h3&gt;)</label>
        <textarea name="content" rows="6" required></textarea>
        <button type="submit" class="btn-primary">Publicar Artículo</button>
    </form>
</div>

<div class="card">
    <h3>Artículos Existentes</h3>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Título</th>
                    <th>Categoría</th>
                    <th>Estado</th>
                    <th>Vistas</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($allArticles as $art): ?>
                    <tr>
                        <td><?= Helpers::e($art['title']) ?></td>
                        <td><?= Helpers::e($art['category_name'] ?? 'General') ?></td>
                        <td><span class="badge"><?= Helpers::e($art['status']) ?></span></td>
                        <td><?= (int)$art['views'] ?></td>
                        <td>
                            <a href="<?= Helpers::e(Url::to('article', ['slug' => (string)$art['slug']])) ?>">Ver</a>
                            &nbsp;|&nbsp;
                            <form method="POST" action="<?= Helpers::e(Url::to('admin_article_delete')) ?>" class="inline-form"
                                  onsubmit="return confirm('¿Eliminar artículo?')">
                                <input type="hidden" name="csrf_token" value="<?= Helpers::e(Auth::csrfToken()) ?>">
                                <input type="hidden" name="id" value="<?= (int)$art['id'] ?>">
                                <button type="submit" class="btn-link text-danger">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
