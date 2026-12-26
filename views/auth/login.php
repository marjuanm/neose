<?php

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\Url;
?>
<div class="auth-wrapper">
    <div class="card">
        <h2>Iniciar Sesión</h2>
        <form method="POST" action="<?= Helpers::e(Url::to('login')) ?>" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= Helpers::e(Auth::csrfToken()) ?>">
            <label>Usuario o Correo Electrónico</label>
            <input type="text" name="identity" required autofocus>
            <label>Contraseña</label>
            <input type="password" name="password" required>
            <button type="submit" class="btn-primary">Acceder</button>
        </form>
        <p class="mt-1 muted">¿No tienes cuenta? <a href="<?= Helpers::e(Url::to('register')) ?>">Regístrate aquí</a>.</p>
    </div>
</div>
