<?php

	/*
    neoSE is a complete rewrite of SePortal, recreating its functionality.
    Original file name: login.php
		Copyright (C) 2026 neoSE & contributors.
    Licensed under GPL-3.0, see the license file on the root project structure for more information.

	*/
	
	use Core\Auth;
	
?>
<div class="auth-wrapper">
    <div class="card">
        <h2>Iniciar Sesión</h2>
        <form method="POST" action="index.php?r=login" class="form-stack">
            <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
            <label>Usuario o Correo Electrónico</label>
            <input type="text" name="identity" required autofocus>
            <label>Contraseña</label>
            <input type="password" name="password" required>
            <button type="submit" class="btn-primary">Acceder</button>
        </form>
        <p class="mt-1 muted">¿No tienes cuenta? <a href="index.php?r=register">Regístrate aquí</a>.</p>
    </div>
</div>
