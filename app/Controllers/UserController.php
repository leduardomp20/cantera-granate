<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Helpers;
use App\Core\Session;
use App\Core\Validator;
use App\Models\BankConfig;
use App\Models\User;

class UserController extends Controller
{
    public function index(): void
    {
        $currentUser = Auth::requireRole('master');

        $this->render('admin/users', [
            'title' => 'Gestión de Usuarios y Datos Bancarios',
            'activeMenu' => 'users',
            'users' => User::all(),
            'bankConfig' => BankConfig::get(),
            'currentUserId' => $currentUser['id'],
        ], 'admin');
    }

    public function updateBankConfig(): void
    {
        $currentUser = Auth::requireRole('master');
        $this->requireCsrf(false);

        $pmBanco = Validator::requiredString($_POST['pm_banco'] ?? '', 2, 80);
        $pmCodigo = Validator::requiredString($_POST['pm_codigo_banco'] ?? '', 4, 10);
        $pmRif = Validator::requiredString($_POST['pm_rif'] ?? '', 5, 25);
        $pmTel = Validator::requiredString($_POST['pm_telefono'] ?? '', 7, 25);

        $trBanco = Validator::requiredString($_POST['tr_banco'] ?? '', 2, 80);
        $trTipo = Validator::requiredString($_POST['tr_tipo_cuenta'] ?? '', 3, 40);
        $trCuenta = Validator::requiredString($_POST['tr_numero_cuenta'] ?? '', 10, 35);
        $trTitular = Validator::requiredString($_POST['tr_titular'] ?? '', 3, 150);
        $trRif = Validator::requiredString($_POST['tr_rif'] ?? '', 5, 25);

        if (!$pmBanco || !$pmCodigo || !$pmRif || !$pmTel || !$trBanco || !$trTipo || !$trCuenta || !$trTitular || !$trRif) {
            Session::flash('error', 'Complete todos los campos requeridos de Pago Móvil y Transferencia.');
            $this->redirect('/admin/usuarios');
        }

        BankConfig::save([
            'pm_banco' => $pmBanco,
            'pm_codigo_banco' => $pmCodigo,
            'pm_rif' => $pmRif,
            'pm_telefono' => $pmTel,
            'tr_banco' => $trBanco,
            'tr_tipo_cuenta' => $trTipo,
            'tr_numero_cuenta' => $trCuenta,
            'tr_titular' => $trTitular,
            'tr_rif' => $trRif,
        ], (int) $currentUser['id']);

        Session::flash('success', 'Datos bancarios de Cantera Granate Carabobo FC (Pago Móvil y Transferencia) actualizados correctamente.');
        $this->redirect('/admin/usuarios');
    }

    public function store(): void
    {
        Auth::requireRole('master');
        $this->requireCsrf(false);

        $nombre = Validator::requiredString($_POST['nombre'] ?? '', 3, 120);
        $email = Validator::email($_POST['email'] ?? '');
        $rol = in_array($_POST['rol'] ?? '', User::VALID_ROLES, true) ? (string) $_POST['rol'] : 'admin';
        $password = (string) ($_POST['password'] ?? '');

        if (!$nombre || !$email || strlen($password) < 8) {
            Session::flash('error', 'Nombre, correo válido y contraseña mínima de 8 caracteres son obligatorios.');
            $this->redirect('/admin/usuarios');
        }

        if (User::findByEmail($email)) {
            Session::flash('error', 'Ya existe una cuenta registrada con ese correo electrónico.');
            $this->redirect('/admin/usuarios');
        }

        User::create($nombre, $email, Auth::hashPassword($password), $rol, 1);
        Session::flash('success', "Usuario {$nombre} (" . Helpers::roleLabel($rol) . ") creado correctamente.");
        $this->redirect('/admin/usuarios');
    }

    public function update(string $id): void
    {
        $currentUser = Auth::requireRole('master');
        $this->requireCsrf(false);

        $targetId = (int) $id;
        $target = User::findById($targetId);
        if (!$target) {
            Session::flash('error', 'Usuario no encontrado.');
            $this->redirect('/admin/usuarios');
        }

        $nombre = Validator::requiredString($_POST['nombre'] ?? '', 3, 120);
        $email = Validator::email($_POST['email'] ?? '');
        $rol = in_array($_POST['rol'] ?? '', User::VALID_ROLES, true) ? (string) $_POST['rol'] : 'admin';

        if (!$nombre || !$email) {
            Session::flash('error', 'Nombre y correo válido son obligatorios.');
            $this->redirect('/admin/usuarios');
        }

        $existing = User::findByEmail($email);
        if ($existing && (int) $existing['id'] !== $targetId) {
            Session::flash('error', 'El correo ya pertenece a otro usuario.');
            $this->redirect('/admin/usuarios');
        }

        if ($target['rol'] === 'master' && $rol !== 'master' && User::countActiveMasters($targetId) === 0) {
            Session::flash('error', 'No puede degradar al único usuario Master activo del sistema.');
            $this->redirect('/admin/usuarios');
        }

        if ($targetId === $currentUser['id'] && $rol !== 'master') {
            Session::flash('error', 'No puede cambiar su propio rol Master mientras está en sesión.');
            $this->redirect('/admin/usuarios');
        }

        User::update($targetId, $nombre, $email, $rol);
        Session::flash('success', 'Datos del usuario actualizados correctamente.');
        $this->redirect('/admin/usuarios');
    }

    public function toggle(string $id): void
    {
        $currentUser = Auth::requireRole('master');
        $this->requireCsrf(false);

        $targetId = (int) $id;
        $target = User::findById($targetId);
        if (!$target) {
            Session::flash('error', 'Usuario no encontrado.');
            $this->redirect('/admin/usuarios');
        }

        if ($targetId === $currentUser['id']) {
            Session::flash('error', 'No puede desactivar su propia cuenta en sesión.');
            $this->redirect('/admin/usuarios');
        }

        $newState = ((int) $target['activo'] === 1) ? 0 : 1;
        if ($newState === 0 && $target['rol'] === 'master' && User::countActiveMasters($targetId) === 0) {
            Session::flash('error', 'Debe existir al menos un usuario Master activo en el sistema.');
            $this->redirect('/admin/usuarios');
        }

        User::setActive($targetId, $newState);
        Session::flash('success', $newState ? 'Usuario activado correctamente.' : 'Usuario desactivado.');
        $this->redirect('/admin/usuarios');
    }

    public function resetPassword(string $id): void
    {
        Auth::requireRole('master');
        $this->requireCsrf(false);

        $targetId = (int) $id;
        $target = User::findById($targetId);
        if (!$target) {
            Session::flash('error', 'Usuario no encontrado.');
            $this->redirect('/admin/usuarios');
        }

        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['new_password_confirm'] ?? '');

        if (strlen($newPassword) < 8 || $newPassword !== $confirm) {
            Session::flash('error', 'La nueva contraseña debe tener mínimo 8 caracteres y coincidir.');
            $this->redirect('/admin/usuarios');
        }

        User::updatePasswordHash($targetId, Auth::hashPassword($newPassword));
        Session::flash('success', 'Contraseña restablecida para ' . $target['nombre'] . '.');
        $this->redirect('/admin/usuarios');
    }
}
