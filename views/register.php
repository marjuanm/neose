<?php
use Core\Auth;
?>
<div class="auth-wrapper">
    <div class="card">
        <h2>Crear Cuenta</h2>
        <form method="POST" action="index.php?r=register" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
            <label>Nombre de Usuario</label>
            <input type="text" name="username" pattern="[a-zA-Z0-9_]{3,30}" required>
            <label>Correo Electrónico</label>
            <input type="email" name="email" required>
            <label>Contraseña (mínimo 8 caracteres)</label>
            <input type="password" name="password" minlength="8" required>
            <button type="submit" class="btn-primary">Completar Registro</button>
        </form>
    </div>
</div>
