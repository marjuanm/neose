<?php

	/*
    neoSE is a complete rewrite of SePortal, recreating its functionality.
    Original file name: AuthModule.php
		Copyright (C) 2026 neoSE & contributors.
    Licensed under GPL-3.0, see the license file on the root project structure for more information.

	*/
	
	declare(strict_types=1);
	namespace Modules;

	use Core\Auth;
	use Core\Database;
	use Core\Helpers;
	use Core\Lang;

	class AuthModule
	{
    
		public static function handleLogin(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }
        if (!Auth::verifyCsrf($_POST['csrf_token'] ?? null)) {
            Helpers::setFlash('danger', 'Token de seguridad inválido.');
            Helpers::redirect('login');
        }

        $identity = trim((string)($_POST['identity'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($identity === '' || $password === '') {
            Helpers::setFlash('danger', 'Por favor completa todos los campos.');
            Helpers::redirect('login');
        }

        $user = Database::fetchOne(
            'SELECT id, username, email, password_hash, role FROM {users} WHERE username = ? OR email = ? LIMIT 1',
            'ss',
            [$identity, $identity]
        );

        if (!$user || !password_verify($password, $user['password_hash'])) {
            Helpers::setFlash('danger', 'Credenciales incorrectas.');
            Helpers::redirect('login');
        }

        Auth::loginUser($user);
        Helpers::setFlash("success", Helpers::e(Lang::getTranslation("Welcome back")." ".$user["username"]."."));
        Helpers::redirect("home");
				
    }

    public static function handleRegister(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }
        if (!Auth::verifyCsrf($_POST['csrf_token'] ?? null)) {
            Helpers::setFlash('danger', 'Token de seguridad inválido.');
            Helpers::redirect('register');
        }

        $username = trim((string)($_POST['username'] ?? ''));
        $email    = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
            Helpers::setFlash('danger', 'El usuario debe tener entre 3 y 30 caracteres alfanuméricos.');
            Helpers::redirect('register');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Helpers::setFlash('danger', 'El correo electrónico no es válido.');
            Helpers::redirect('register');
        }
        if (strlen($password) < 8) {
            Helpers::setFlash('danger', 'La contraseña debe tener al menos 8 caracteres.');
            Helpers::redirect('register');
        }

        $exists = Database::fetchOne(
            'SELECT id FROM {users} WHERE username = ? OR email = ? LIMIT 1',
            'ss',
            [$username, $email]
        );
        if ($exists) {
            Helpers::setFlash('danger', 'El nombre de usuario o correo ya está registrado.');
            Helpers::redirect('register');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        Database::query(
            'INSERT INTO {users} (username, email, password_hash, role) VALUES (?, ?, ?, ?)',
            'ssss',
            [$username, $email, $hash, 'user']
        );

        Helpers::setFlash('success', 'Registro exitoso. Ahora puedes iniciar sesión.');
        Helpers::redirect('login');
    }

    public static function handleProfileUpdate(): void
    {
        if (!Auth::check() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }
        if (!Auth::verifyCsrf($_POST['csrf_token'] ?? null)) {
            Helpers::setFlash('danger', 'Token CSRF inválido.');
            Helpers::redirect('profile');
        }

        $userId   = Auth::user()['id'];
        $email    = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['new_password'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Helpers::setFlash('danger', 'Correo electrónico inválido.');
            Helpers::redirect('profile');
        }

        $dup = Database::fetchOne('SELECT id FROM {users} WHERE email = ? AND id != ? LIMIT 1', 'si', [$email, $userId]);
        if ($dup) {
            Helpers::setFlash('danger', 'Ese correo ya está en uso por otra cuenta.');
            Helpers::redirect('profile');
        }

        if ($password !== '') {
            if (strlen($password) < 8) {
                Helpers::setFlash('danger', 'La nueva contraseña debe tener mínimo 8 caracteres.');
                Helpers::redirect('profile');
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            Database::query('UPDATE {users} SET email = ?, password_hash = ? WHERE id = ?', 'ssi', [$email, $hash, $userId]);
        } else {
            Database::query('UPDATE {users} SET email = ? WHERE id = ?', 'si', [$email, $userId]);
        }

        $_SESSION['user']['email'] = $email;
        Helpers::setFlash('success', 'Perfil actualizado correctamente.');
        Helpers::redirect('profile');
    }

	}
	
?>