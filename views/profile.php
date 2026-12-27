<?php

	/*
    neoSE is a complete rewrite of SePortal, recreating its functionality.
    Original file name: profile.php
		Copyright (C) 2026 neoSE & contributors.
    Licensed under GPL-3.0, see the license file on the root project structure for more information.

	*/
	
	use Core\Auth;
  use Core\Helpers;
  $u = Auth::user();
	
?>
<div class="auth-wrapper">
    <div class="card">
        <h2>Mi Perfil (<?= Helpers::e($u['username']) ?>)</h2>
        <p class="muted">Rol actual: <strong><?= strtoupper(Helpers::e($u['role'])) ?></strong></p>
        <form method="POST" action="index.php?r=profile" class="form-stack mt-1">
            <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
            <label>Correo Electrónico</label>
            <input type="email" name="email" value="<?= Helpers::e($u['email']) ?>" required>
            <label>Nueva Contraseña (dejar vacío para mantener la actual)</label>
            <input type="password" name="new_password" minlength="8">
            <button type="submit" class="btn-primary">Guardar Cambios</button>
        </form>
    </div>
</div>
