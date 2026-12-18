<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Category;
use App\Models\Condition;
use App\Models\RegistrationConfig;
use App\Models\Representative;
use App\Models\Student;
use App\Services\BillingService;
use App\Services\BulkImportService;
use App\Services\ExcelExportService;
use PDO;
use RuntimeException;

class EnrollmentController extends Controller
{
    public function index(): void
    {
        Auth::requireRole(['master', 'admin', 'ingresos']);

        $catFilter = isset($_GET['categoria_id']) && $_GET['categoria_id'] !== '' ? (int) $_GET['categoria_id'] : null;
        $search = isset($_GET['q']) ? trim((string) $_GET['q']) : null;

        $bulkReport = Session::get('bulk_import_report');
        if ($bulkReport !== null) {
            Session::remove('bulk_import_report');
        }

        $this->render('admin/enrollment', [
            'title' => 'Nuevos Ingresos, Representantes y Alumnos — Cantera Granate Carabobo FC',
            'activeMenu' => 'enrollment',
            'categories' => Category::allActive(),
            'allCategories' => Category::all(),
            'conditions' => Condition::allActive(),
            'regConfig' => RegistrationConfig::get(),
            'students' => Student::directory($catFilter, $search),
            'bulkReport' => $bulkReport,
            'filters' => [
                'categoria_id' => $catFilter,
                'q' => $search ?? '',
            ],
        ], 'admin');
    }

    public function lookupRepresentative(): void
    {
        Auth::requireRole(['master', 'admin', 'ingresos'], true);

        $cedula = Validator::cedula($_GET['cedula'] ?? '');
        if (!$cedula) {
            $this->json(['ok' => false, 'message' => 'Formato de cédula inválido (ej. V-12345678).'], 422);
        }

        $rep = Representative::findByCedula($cedula);
        if (!$rep) {
            $this->json([
                'ok' => true,
                'exists' => false,
                'cedula' => $cedula,
            ]);
        }

        $children = Student::byRepresentative((int) $rep['id'], false);

        $this->json([
            'ok' => true,
            'exists' => true,
            'representante' => [
                'id' => (int) $rep['id'],
                'cedula' => $rep['cedula'],
                'nombre_completo' => $rep['nombre_completo'],
                'telefono' => $rep['telefono'],
                'email' => $rep['email'] ?? '',
                'direccion' => $rep['direccion'] ?? '',
            ],
            'hijos' => array_map(static fn (array $s): array => [
                'id' => (int) $s['id'],
                'nombre_completo' => $s['nombre_completo'],
                'cedula_escolar' => $s['cedula_escolar'],
                'categoria_nombre' => $s['categoria_nombre'],
                'condicion_nombre' => $s['condicion_nombre'],
                'activo' => (int) $s['activo'] === 1,
            ], $children),
        ]);
    }

    public function store(): void
    {
        Auth::requireRole(['master', 'admin', 'ingresos']);
        $this->requireCsrf(false);

        $cedula = Validator::cedula($_POST['rep_cedula'] ?? '');
        $repNombre = Validator::requiredString($_POST['rep_nombre'] ?? '', 3, 150);
        $repTelefono = Validator::requiredString($_POST['rep_telefono'] ?? '', 7, 30);
        $repEmail = !empty($_POST['rep_email']) ? Validator::email($_POST['rep_email']) : null;
        $repDireccion = Validator::requiredString($_POST['rep_direccion'] ?? '', 1, 255);

        if (!$cedula || !$repNombre || !$repTelefono) {
            Session::flash('error', 'Complete cédula válida, nombre y teléfono del representante.');
            $this->redirect('/admin/ingresos');
        }
        if (!empty($_POST['rep_email']) && !$repEmail) {
            Session::flash('error', 'El correo electrónico del representante no es válido.');
            $this->redirect('/admin/ingresos');
        }

        $nombres = $_POST['alumno_nombre'] ?? [];
        $cedulasEscolares = $_POST['alumno_cedula_escolar'] ?? [];
        $categorias = $_POST['alumno_categoria_id'] ?? [];
        $condiciones = $_POST['alumno_condicion_id'] ?? [];
        $fechasNac = $_POST['alumno_fecha_nacimiento'] ?? [];
        $fechasInsc = $_POST['alumno_fecha_inscripcion'] ?? [];
        $generarCuotaMes = isset($_POST['generar_cuota_actual']);
        $cargarInscripcion = isset($_POST['cargar_inscripcion_anual']);
        $regCfg = RegistrationConfig::get();
        $montoInscripcion = Validator::nonNegativeDecimal($_POST['monto_inscripcion_usd'] ?? $regCfg['tarifa_inscripcion_usd'], 99999.99);
        if ($montoInscripcion === null) {
            $montoInscripcion = (float) ($regCfg['tarifa_inscripcion_usd'] ?? 25.00);
        }

        if (!is_array($nombres) || count($nombres) === 0) {
            Session::flash('error', 'Debe agregar al menos un alumno para inscribir.');
            $this->redirect('/admin/ingresos');
        }

        $studentsToCreate = [];
        for ($i = 0; $i < count($nombres); $i++) {
            $nom = Validator::requiredString($nombres[$i] ?? '', 3, 150);
            $ce = Validator::requiredString($cedulasEscolares[$i] ?? '', 3, 30);
            $catId = (int) ($categorias[$i] ?? 0);
            $condId = (int) ($condiciones[$i] ?? 0);
            $fnac = !empty($fechasNac[$i]) ? Validator::dateYmd($fechasNac[$i]) : null;
            $finsc = !empty($fechasInsc[$i]) ? Validator::dateYmd($fechasInsc[$i]) : date('Y-m-d');
            if ($finsc === null) {
                $finsc = date('Y-m-d');
            }

            if (!$nom || !$ce || $catId <= 0 || $condId <= 0) {
                Session::flash('error', 'Todos los alumnos deben tener nombre, cédula/ID escolar, categoría y condición.');
                $this->redirect('/admin/ingresos');
            }

            if (Student::findByCedulaEscolar($ce)) {
                Session::flash('error', "La Cédula/ID Escolar '{$ce}' ya está asignada a otro alumno.");
                $this->redirect('/admin/ingresos');
            }

            $studentsToCreate[] = [
                'nombre_completo' => $nom,
                'cedula_escolar' => strtoupper($ce),
                'categoria_id' => $catId,
                'condicion_id' => $condId,
                'fecha_nacimiento' => $fnac,
                'fecha_inscripcion' => $finsc,
            ];
        }

        try {
            $createdCount = Database::transaction(function (PDO $pdo) use (
                $cedula, $repNombre, $repTelefono, $repEmail, $repDireccion,
                $studentsToCreate, $generarCuotaMes, $cargarInscripcion, $montoInscripcion
            ): int {
                $existingRep = Representative::findByCedula($cedula);
                if ($existingRep) {
                    $repId = (int) $existingRep['id'];
                    Representative::update($repId, [
                        'nombre_completo' => $repNombre,
                        'telefono' => $repTelefono,
                        'email' => $repEmail ?? $existingRep['email'],
                        'direccion' => $repDireccion ?? $existingRep['direccion'],
                    ]);
                } else {
                    $repId = Representative::create([
                        'cedula' => $cedula,
                        'nombre_completo' => $repNombre,
                        'telefono' => $repTelefono,
                        'email' => $repEmail,
                        'direccion' => $repDireccion,
                    ]);
                }

                $count = 0;
                foreach ($studentsToCreate as $st) {
                    $cat = Category::findById($st['categoria_id']);
                    if (!$cat || (int) $cat['activo'] !== 1) {
                        throw new RuntimeException('La categoría seleccionada no existe o está cerrada para nuevos ingresos esta temporada.');
                    }
                    if (!Condition::findById($st['condicion_id'])) {
                        throw new RuntimeException('Condición seleccionada no existe.');
                    }
                    $st['representante_id'] = $repId;
                    $alumnoId = Student::create($st);
                    if ($generarCuotaMes) {
                        BillingService::generateCurrentMonthForStudent($pdo, $alumnoId);
                    }
                    if ($cargarInscripcion) {
                        BillingService::generateAnnualRegistrationForStudent($pdo, $alumnoId, $montoInscripcion);
                    }
                    $count++;
                }
                return $count;
            });

            $extraMsg = $cargarInscripcion ? ' Se incluyó cargo de Inscripción Anual ($' . number_format($montoInscripcion, 2) . ').' : '';
            Session::flash('success', "Inscripción guardada: {$createdCount} alumno(s) asociado(s) al representante {$repNombre} ({$cedula}).{$extraMsg}");
        } catch (\Throwable $e) {
            Session::flash('error', 'No se pudo completar la inscripción: ' . $e->getMessage());
        }

        $this->redirect('/admin/ingresos');
    }

    public function downloadBulkTemplateExcel(): void
    {
        Auth::requireRole(['master', 'admin', 'ingresos']);
        ExcelExportService::downloadBulkEnrollmentTemplateXlsx(Category::allActive(), Condition::allActive());
    }

    public function downloadBulkTemplateCsv(): void
    {
        Auth::requireRole(['master', 'admin', 'ingresos']);
        BulkImportService::downloadTemplateCsv(Category::allActive(), Condition::allActive());
    }

    public function bulkImport(): void
    {
        Auth::requireRole(['master', 'admin', 'ingresos']);
        $this->requireCsrf(false);

        if (!isset($_FILES['archivo_masivo'])) {
            Session::flash('error', 'Seleccione un archivo .xlsx o .csv para procesar.');
            $this->redirect('/admin/ingresos');
        }

        $regCfg = RegistrationConfig::get();
        $montoInscripcion = Validator::nonNegativeDecimal($_POST['monto_inscripcion_usd'] ?? $regCfg['tarifa_inscripcion_usd'], 99999.99);
        if ($montoInscripcion === null) {
            $montoInscripcion = (float) ($regCfg['tarifa_inscripcion_usd'] ?? 25.00);
        }

        try {
            $rows = BulkImportService::parseUploadedFile($_FILES['archivo_masivo']);
            $report = BulkImportService::importRows($rows, [
                'generar_cuota_actual' => isset($_POST['generar_cuota_actual']),
                'cargar_inscripcion_anual' => isset($_POST['cargar_inscripcion_anual']),
                'monto_inscripcion_usd' => $montoInscripcion,
            ]);

            Session::set('bulk_import_report', $report);

            $errCount = count($report['errores']);
            if ($report['alumnos_creados'] > 0 && $errCount === 0) {
                Session::flash('success', "Carga masiva completada: {$report['alumnos_creados']} alumno(s) importados correctamente.");
            } elseif ($report['alumnos_creados'] > 0 && $errCount > 0) {
                Session::flash('warning', "Carga masiva parcial: {$report['alumnos_creados']} alumno(s) importados y {$errCount} fila(s) con observaciones.");
            } else {
                Session::flash('error', "No se importó ningún alumno. Revise las {$errCount} observaciones abajo.");
            }
        } catch (\Throwable $e) {
            Session::flash('error', 'Error en carga masiva: ' . $e->getMessage());
        }

        $this->redirect('/admin/ingresos');
    }

    public function updateStudent(string $id): void
    {
        Auth::requireRole(['master', 'admin', 'ingresos']);
        $this->requireCsrf(false);

        $alumnoId = (int) $id;
        $student = Student::findById($alumnoId);
        if (!$student) {
            Session::flash('error', 'Alumno no encontrado.');
            $this->redirect('/admin/ingresos');
        }

        $nombre = Validator::requiredString($_POST['nombre_completo'] ?? '', 3, 150);
        $ce = Validator::requiredString($_POST['cedula_escolar'] ?? '', 3, 30);
        $catId = (int) ($_POST['categoria_id'] ?? 0);
        $condId = (int) ($_POST['condicion_id'] ?? 0);
        $fnac = !empty($_POST['fecha_nacimiento']) ? Validator::dateYmd($_POST['fecha_nacimiento']) : null;
        $finsc = !empty($_POST['fecha_inscripcion']) ? Validator::dateYmd($_POST['fecha_inscripcion']) : ($student['fecha_inscripcion'] ?? date('Y-m-d'));
        $activo = isset($_POST['activo']) ? 1 : 0;

        if (!$nombre || !$ce || !$finsc || !Category::findById($catId) || !Condition::findById($condId)) {
            Session::flash('error', 'Datos inválidos para actualizar el alumno.');
            $this->redirect('/admin/ingresos');
        }

        $existingCe = Student::findByCedulaEscolar($ce);
        if ($existingCe && (int) $existingCe['id'] !== $alumnoId) {
            Session::flash('error', "La Cédula/ID Escolar '{$ce}' pertenece a otro alumno.");
            $this->redirect('/admin/ingresos');
        }

        Student::update($alumnoId, [
            'nombre_completo' => $nombre,
            'cedula_escolar' => $ce,
            'categoria_id' => $catId,
            'condicion_id' => $condId,
            'fecha_nacimiento' => $fnac,
            'fecha_inscripcion' => $finsc,
            'activo' => $activo,
        ]);

        Session::flash('success', "Ficha de {$nombre} actualizada correctamente.");
        $this->redirect('/admin/ingresos');
    }
}
