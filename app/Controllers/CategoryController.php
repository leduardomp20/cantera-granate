<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Category;

class CategoryController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['master', 'admin']);

        $this->render('admin/categories', [
            'title' => 'Categorías por Temporada — Cantera Granate Carabobo FC',
            'activeMenu' => 'categories',
            'categories' => Category::allWithUsage(),
        ], 'admin');
    }

    public function store(): void
    {
        Auth::requireRole(['master', 'admin']);
        $this->requireCsrf(false);

        $nombre = Validator::requiredString($_POST['nombre'] ?? '', 2, 60);
        $descripcion = Validator::requiredString($_POST['descripcion'] ?? '', 0, 180) ?? '';
        $orden = max(0, (int) ($_POST['orden'] ?? 0));
        $activo = isset($_POST['activo']) ? 1 : 0;

        if (!$nombre) {
            Session::flash('error', 'Indique un nombre válido para la categoría (entre 2 y 60 caracteres).');
            $this->redirect('/admin/categorias');
        }

        if (Category::findByName($nombre)) {
            Session::flash('error', "Ya existe una categoría registrada con el nombre '{$nombre}'.");
            $this->redirect('/admin/categorias');
        }

        Category::create($nombre, $descripcion, $orden, $activo);
        $estadoTxt = $activo ? 'abierta para nuevos ingresos' : 'cerrada para nuevos ingresos';
        Session::flash('success', "Categoría '{$nombre}' creada correctamente ({$estadoTxt}).");
        $this->redirect('/admin/categorias');
    }

    public function update(string $id): void
    {
        Auth::requireRole(['master', 'admin']);
        $this->requireCsrf(false);

        $catId = (int) $id;
        $category = Category::findById($catId);
        if (!$category) {
            Session::flash('error', 'Categoría no encontrada.');
            $this->redirect('/admin/categorias');
        }

        $nombre = Validator::requiredString($_POST['nombre'] ?? '', 2, 60);
        $descripcion = Validator::requiredString($_POST['descripcion'] ?? '', 0, 180) ?? '';
        $orden = max(0, (int) ($_POST['orden'] ?? 0));
        $activo = isset($_POST['activo']) ? 1 : 0;

        if (!$nombre) {
            Session::flash('error', 'Indique un nombre válido para la categoría.');
            $this->redirect('/admin/categorias');
        }

        $existing = Category::findByName($nombre);
        if ($existing && (int) $existing['id'] !== $catId) {
            Session::flash('error', "Otra categoría ya utiliza el nombre '{$nombre}'.");
            $this->redirect('/admin/categorias');
        }

        Category::update($catId, $nombre, $descripcion, $orden, $activo);
        Session::flash('success', "Categoría '{$nombre}' actualizada correctamente.");
        $this->redirect('/admin/categorias');
    }

    public function toggle(string $id): void
    {
        Auth::requireRole(['master', 'admin']);
        $this->requireCsrf(false);

        $catId = (int) $id;
        $category = Category::findById($catId);
        if (!$category) {
            Session::flash('error', 'Categoría no encontrada.');
            $this->redirect('/admin/categorias');
        }

        $newState = ((int) $category['activo'] === 1) ? 0 : 1;
        Category::setActive($catId, $newState);

        Session::flash(
            'success',
            $newState
                ? "Categoría '{$category['nombre']}' abierta para nuevos ingresos de temporada."
                : "Categoría '{$category['nombre']}' cerrada para nuevos ingresos."
        );
        $this->redirect('/admin/categorias');
    }

    public function delete(string $id): void
    {
        Auth::requireRole(['master', 'admin']);
        $this->requireCsrf(false);

        $catId = (int) $id;
        $category = Category::findById($catId);
        if (!$category) {
            Session::flash('error', 'Categoría no encontrada.');
            $this->redirect('/admin/categorias');
        }

        if (Category::countReferences($catId) > 0) {
            Category::setActive($catId, 0);
            Session::flash('warning', "La categoría '{$category['nombre']}' posee alumnos históricos inscritos, por lo que fue cerrada para nuevos ingresos en lugar de eliminarse.");
            $this->redirect('/admin/categorias');
        }

        Category::delete($catId);
        Session::flash('success', "Categoría '{$category['nombre']}' eliminada permanentemente.");
        $this->redirect('/admin/categorias');
    }
}
