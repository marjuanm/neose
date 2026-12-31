<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\View;
use App\Models\User;

/** Inicio de sesión, registro, cierre y perfil de usuario. */
class AuthController
{
    /** @param array<string, mixed> $ctx */
    public static function login(array &$ctx): void
    {
        if (Auth::check()) {
            Helpers::redirect('home');
        }

        if (Helpers::isPost()) {
            self::processLogin();
        }

        $ctx['pageTitle'] = 'Iniciar Sesión - neoSE';
        $ctx['view']      = View::shared('auth/login') ?? '';
    }

    /** @param array<string, mixed> $ctx */
    public static function register(array &$ctx): void
    {
        if (Auth::check()) {
            Helpers::redirect('home');
        }

        if (Helpers::isPost()) {
            self::processRegister();
        }

        $ctx['pageTitle'] = 'Registro - neoSE';
        $ctx['view']      = View::shared('auth/register') ?? '';
    }

    /** Cierra la sesión y redirige (ruta action). */
    public static function logout(array &$ctx): void
    {
        Auth::logout();
        Auth::initSession();
        Helpers::setFlash('info', 'Has cerrado sesión.');
        Helpers::redirect('home');
    }

    /** @param array<string, mixed> $ctx */
    public static function profile(array &$ctx): void
    {
        if (!Auth::check()) {
            Helpers::redirect('login');
        }

        if (Helpers::isPost()) {
            self::processProfileUpdate();
        }

        $ctx['pageTitle'] = 'Mi Perfil - neoSE';
        $ctx['view']      = View::shared('auth/profile') ?? '';
    }

    private static function processLogin(): void
    {
        if (!Auth::verifyCsrf($_POST['csrf_token'] ?? null)) {
            Helpers::setFlash('danger', 'Token de seguridad inválido.');
            Helpers::redirect('login');
        }

        $identity = Helpers::postString('identity');
        $password = (string)($_POST['password'] ?? '');

        if ($identity === '' || $password === '') {
            Helpers::setFlash('danger', 'Por favor completa todos los campos.');
            Helpers::redirect('login');
        }

        $user = User::findByIdentity($identity);

        if ($user === null || !password_verify($password, $user['password_hash'])) {
            // Mensaje genérico: no revelar si el usuario existe.
            Helpers::setFlash('danger', 'Credenciales incorrectas.');
            Helpers::redirect('login');
        }

        Auth::loginUser($user);
        Helpers::setFlash('success', 'Bienvenido de nuevo, ' . $user['username'] . '.');
        Helpers::redirect('home');
    }

    private static function processRegister(): void
    {
        if (!Auth::verifyCsrf($_POST['csrf_token'] ?? null)) {
            Helpers::setFlash('danger', 'Token de seguridad inválido.');
            Helpers::redirect('register');
        }

        $username = Helpers::postString('username');
        $email    = Helpers::postString('email');
        $password = (string)($_POST['password'] ?? '');

        if (preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username) !== 1) {
            Helpers::setFlash('danger', 'El usuario debe tener entre 3 y 30 caracteres alfanuméricos.');
            Helpers::redirect('register');
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            Helpers::setFlash('danger', 'El correo electrónico no es válido.');
            Helpers::redirect('register');
        }
        if (strlen($password) < 8) {
            Helpers::setFlash('danger', 'La contraseña debe tener al menos 8 caracteres.');
            Helpers::redirect('register');
        }

        if (User::identityExists($username, $email)) {
            Helpers::setFlash('danger', 'El nombre de usuario o correo ya está registrado.');
            Helpers::redirect('register');
        }

        User::create($username, $email, password_hash($password, PASSWORD_DEFAULT), 'user');

        Helpers::setFlash('success', 'Registro exitoso. Ahora puedes iniciar sesión.');
        Helpers::redirect('login');
    }

    private static function processProfileUpdate(): void
    {
        if (!Auth::verifyCsrf($_POST['csrf_token'] ?? null)) {
            Helpers::setFlash('danger', 'Token CSRF inválido.');
            Helpers::redirect('profile');
        }

        /** @var array<string, mixed> $authUser */
        $authUser = Auth::user() ?? [];
        $userId   = (int)($authUser['id'] ?? 0);
        $email    = Helpers::postString('email');
        $password = (string)($_POST['new_password'] ?? '');
        $current  = (string)($_POST['current_password'] ?? '');

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            Helpers::setFlash('danger', 'Correo electrónico inválido.');
            Helpers::redirect('profile');
        }

        if (User::emailExistsForOther($email, $userId)) {
            Helpers::setFlash('danger', 'Ese correo ya está en uso por otra cuenta.');
            Helpers::redirect('profile');
        }

        if ($password !== '') {
            // Cambiar contraseña exige conocer la actual (robustez ante sesión robada).
            $account = User::findWithPassword($userId);
            if ($account === null || !password_verify($current, $account['password_hash'])) {
                Helpers::setFlash('danger', 'La contraseña actual no es correcta.');
                Helpers::redirect('profile');
            }
            if (strlen($password) < 8) {
                Helpers::setFlash('danger', 'La nueva contraseña debe tener mínimo 8 caracteres.');
                Helpers::redirect('profile');
            }

            User::updateEmail($userId, $email);
            User::updatePassword($userId, password_hash($password, PASSWORD_DEFAULT));
        } else {
            User::updateEmail($userId, $email);
        }

        $_SESSION['user']['email'] = $email;
        Helpers::setFlash('success', 'Perfil actualizado correctamente.');
        Helpers::redirect('profile');
    }
}
