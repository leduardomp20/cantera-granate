<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\User;

class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (Auth::needsInitialSetup()) {
            $this->redirect('/setup');
        }

        if (Auth::check()) {
            $current = Auth::user();
            $this->redirect(Auth::homePathForRole((string) ($current['rol'] ?? 'admin')));
        }

        $this->render('auth/login', [
            'title' => 'Acceso Administrativo — Cantera Granate Carabobo FC',
        ], null);
    }

    public function login(): void
    {
        $this->requireCsrf(false);

        if (Auth::needsInitialSetup()) {
            $this->redirect('/setup');
        }

        $email = Validator::email($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        if (!$email || $password === '') {
            Session::flash('error', 'Ingrese un correo válido y su contraseña.');
            $this->redirect('/login');
        }

        $result = Auth::attempt($email, $password);
        if (!$result['ok']) {
            Session::flash('error', (string) $result['message']);
            $this->redirect('/login');
        }

        Session::flash('success', 'Bienvenido al Panel, ' . $result['user']['nombre'] . '.');
        $this->redirect(Auth::homePathForRole((string) ($result['user']['rol'] ?? 'admin')));
    }

    public function logout(): void
    {
        $this->requireCsrf(false);
        Auth::logout();
        Session::start();
        Session::flash('success', 'Sesión cerrada correctamente.');
        $this->redirect('/login');
    }

    public function showSetup(): void
    {
        if (!Auth::needsInitialSetup()) {
            http_response_code(404);
            $this->render('errors/404', ['title' => 'No disponible'], null);
            return;
        }

        $this->render('auth/setup', [
            'title' => 'Configuración Inicial Master — Cantera Granate Carabobo FC',
        ], null);
    }

    public function storeSetup(): void
    {
        $this->requireCsrf(false);

        if (!Auth::needsInitialSetup()) {
            http_response_code(404);
            $this->render('errors/404', ['title' => 'No disponible'], null);
            return;
        }

        $nombre = Validator::requiredString($_POST['nombre'] ?? '', 3, 120);
        $email = Validator::email($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');

        if (!$nombre || !$email) {
            Session::flash('error', 'Complete un nombre válido y correo electrónico institucional.');
            $this->redirect('/setup');
        }

        if (strlen($password) < 8 || $password !== $confirm) {
            Session::flash('error', 'La contraseña debe tener al menos 8 caracteres y coincidir en ambos campos.');
            $this->redirect('/setup');
        }

        if (User::findByEmail($email)) {
            Session::flash('error', 'Ese correo ya se encuentra registrado.');
            $this->redirect('/setup');
        }

        $hash = Auth::hashPassword($password);
        User::create($nombre, $email, $hash, 'master', 1);

        Session::flash('success', 'Usuario Master configurado con éxito. Ya puede iniciar sesión.');
        $this->redirect('/login');
    }
}
