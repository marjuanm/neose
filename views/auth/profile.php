<?php

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\Url;

/** @var array<string, mixed>|null $u */
$u = Auth::user();
?>
<div class="auth-wrapper">
    <div class="card">
        <h2>Mi Perfil (<?= Helpers::e($u['username'] ?? '') ?>)</h2>
        <p class="muted">Rol actual: <strong><?= Helpers::e(strtoupper($u['role'] ?? 'user')) ?></strong></p>
        <form method="POST" action="<?= Helpers::e(Url::to('profile')) ?>" class="form-stack mt-1">
            <input type="hidden" name="csrf_token" value="<?= Helpers::e(Auth::csrfToken()) ?>">
            <label>Correo Electrónico</label>
            <input type="email" name="email" value="<?= Helpers::e($u['email'] ?? '') ?>" required>
            <label>Contraseña actual (obligatoria solo para cambiar la contraseña)</label>
            <input type="password" name="current_password" autocomplete="current-password">
            <label>Nueva Contraseña (dejar vacío para mantener la actual, mín. 8 caracteres)</label>
            <input type="password" name="new_password" minlength="8" autocomplete="new-password">
            <button type="submit" class="btn-primary">Guardar Cambios</button>
        </form>
    </div>
</div>
