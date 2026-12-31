<?php

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\Url;
?>
<div class="auth-wrapper">
    <div class="card">
        <h2>Crear Cuenta</h2>
        <form method="POST" action="<?= Helpers::e(Url::to('register')) ?>" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= Helpers::e(Auth::csrfToken()) ?>">
            <label>Nombre de Usuario</label>
            <input type="text" name="username" pattern="[a-zA-Z0-9_]{3,30}" required>
            <label>Correo Electrónico</label>
            <input type="email" name="email" required>
            <label>Contraseña (mínimo 8 caracteres)</label>
            <input type="password" name="password" minlength="8" required>
            <button type="submit" class="btn-primary">Completar Registro</button>
        </form>
        <p class="mt-1 muted">¿Ya tienes cuenta? <a href="<?= Helpers::e(Url::to('login')) ?>">Inicia sesión</a>.</p>
    </div>
</div>
