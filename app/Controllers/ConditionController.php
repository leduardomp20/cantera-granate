<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Condition;
use App\Models\RegistrationConfig;

class ConditionController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['master', 'admin']);

        $this->render('admin/conditions', [
            'title' => 'Condiciones y Tarifas — Cantera Granate Carabobo FC',
            'activeMenu' => 'conditions',
            'conditions' => Condition::allWithUsage(),
            'regConfig' => RegistrationConfig::get(),
        ], 'admin');
    }

    public function updateRegistrationConfig(): void
    {
        $user = Auth::requireRole(['master', 'admin']);
        $this->requireCsrf(false);

        $tarifa = Validator::nonNegativeDecimal($_POST['tarifa_inscripcion_usd'] ?? null, 99999.99);
        $mes = (int) ($_POST['mes_renovacion'] ?? 1);
        $activo = isset($_POST['activo']) ? 1 : 0;

        if ($tarifa === null || $mes < 1 || $mes > 12) {
            Session::flash('error', 'Indique un monto válido en USD y un mes de renovación válido (Enero-Diciembre).');
            $this->redirect('/admin/condiciones');
        }

        RegistrationConfig::save($tarifa, $mes, $activo, (int) $user['id']);
        Session::flash(
            'success',
            sprintf(
                'Inscripción Anual configurada: $%s USD (Renovación automática en %s).',
                number_format($tarifa, 2),
                month_name_es($mes)
            )
        );
        $this->redirect('/admin/condiciones');
    }

    public function store(): void
    {
        Auth::requireRole(['master', 'admin']);
        $this->requireCsrf(false);

        $nombre = Validator::requiredString($_POST['nombre'] ?? '', 2, 80);
        $descripcion = Validator::requiredString($_POST['descripcion'] ?? '', 0, 220) ?? '';
        $tarifa = Validator::nonNegativeDecimal($_POST['tarifa_usd'] ?? null, 99999.99);

        if (!$nombre || $tarifa === null) {
            Session::flash('error', 'Indique un nombre válido y una tarifa mensual en USD (0.00 o superior).');
            $this->redirect('/admin/condiciones');
        }

        if (Condition::findByName($nombre)) {
            Session::flash('error', "Ya existe una condición llamada '{$nombre}'.");
            $this->redirect('/admin/condiciones');
        }

        Condition::create($nombre, $descripcion, $tarifa);
        Session::flash('success', "Condición '{$nombre}' creada con tarifa de $" . number_format($tarifa, 2) . ' USD.');
        $this->redirect('/admin/condiciones');
    }

    public function update(string $id): void
    {
        Auth::requireRole(['master', 'admin']);
        $this->requireCsrf(false);

        $condId = (int) $id;
        $condition = Condition::findById($condId);
        if (!$condition) {
            Session::flash('error', 'Condición no encontrada.');
            $this->redirect('/admin/condiciones');
        }

        $nombre = Validator::requiredString($_POST['nombre'] ?? '', 2, 80);
        $descripcion = Validator::requiredString($_POST['descripcion'] ?? '', 0, 220) ?? '';
        $tarifa = Validator::nonNegativeDecimal($_POST['tarifa_usd'] ?? null, 99999.99);
        $activo = isset($_POST['activo']) ? 1 : 0;

        if (!$nombre || $tarifa === null) {
            Session::flash('error', 'Datos inválidos al editar la condición.');
            $this->redirect('/admin/condiciones');
        }

        $existing = Condition::findByName($nombre);
        if ($existing && (int) $existing['id'] !== $condId) {
            Session::flash('error', "Otra condición ya usa el nombre '{$nombre}'.");
            $this->redirect('/admin/condiciones');
        }

        Condition::update($condId, $nombre, $descripcion, $tarifa, $activo);
        Session::flash('success', "Condición '{$nombre}' actualizada correctamente.");
        $this->redirect('/admin/condiciones');
    }

    public function delete(string $id): void
    {
        Auth::requireRole(['master', 'admin']);
        $this->requireCsrf(false);

        $condId = (int) $id;
        $condition = Condition::findById($condId);
        if (!$condition) {
            Session::flash('error', 'Condición no encontrada.');
            $this->redirect('/admin/condiciones');
        }

        if (Condition::countReferences($condId) > 0) {
            Condition::update($condId, (string) $condition['nombre'], (string) ($condition['descripcion'] ?? ''), (float) $condition['tarifa_usd'], 0);
            Session::flash('warning', "La condición '{$condition['nombre']}' tiene alumnos o cuotas históricas asociadas, por lo que fue desactivada en lugar de eliminarse.");
            $this->redirect('/admin/condiciones');
        }

        Condition::delete($condId);
        Session::flash('success', "Condición '{$condition['nombre']}' eliminada permanentemente.");
        $this->redirect('/admin/condiciones');
    }
}
