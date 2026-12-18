<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Helpers;
use App\Core\Validator;
use App\Models\Category;
use App\Models\Condition;
use App\Models\Representative;
use App\Models\Student;
use PDO;
use RuntimeException;

class BulkImportService
{
    public static function parseUploadedFile(array $file): array
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            throw new RuntimeException('Carga de archivo inválida.');
        }

        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_NO_FILE:
                throw new RuntimeException('Seleccione un archivo Excel (.xlsx) o CSV para importar.');
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                throw new RuntimeException('El archivo excede el límite permitido (5 MB).');
            default:
                throw new RuntimeException('Error al recibir el archivo de carga masiva.');
        }

        $maxBytes = (int) Helpers::config('security.max_upload_bytes', 5242880);
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            throw new RuntimeException('El archivo debe pesar entre 1 byte y 5 MB.');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new RuntimeException('Archivo temporal inválido.');
        }

        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
            throw new RuntimeException('Formato no soportado. Suba un archivo Excel (.xlsx) o CSV (.csv).');
        }

        if ($ext === 'xlsx') {
            $fh = @fopen($tmpPath, 'rb');
            $sig = $fh ? fread($fh, 4) : '';
            if ($fh) {
                fclose($fh);
            }
            if ($sig !== "PK\x03\x04") {
                throw new RuntimeException('El archivo .xlsx no posee una firma ZIP/Excel válida.');
            }
            $rows = SimpleXlsx::parseRows($tmpPath);
        } else {
            $rows = self::parseCsvRows($tmpPath);
        }

        if (count($rows) < 2) {
            throw new RuntimeException('El archivo no contiene filas de datos debajo de la cabecera.');
        }

        return $rows;
    }

    public static function importRows(array $rawRows, array $options): array
    {
        $headerRow = array_shift($rawRows);
        $colMap = self::buildColumnMap($headerRow);

        $requiredCols = ['rep_cedula', 'rep_nombre', 'rep_telefono', 'alumno_nombre', 'alumno_cedula_escolar', 'categoria', 'condicion'];
        $missing = [];
        foreach ($requiredCols as $req) {
            if (!isset($colMap[$req])) {
                $missing[] = $req;
            }
        }
        if (!empty($missing)) {
            throw new RuntimeException('Faltan columnas obligatorias en la plantilla: ' . implode(', ', $missing));
        }

        $openCategories = [];
        foreach (Category::allActive() as $cat) {
            $openCategories[self::normalizeKey((string) $cat['nombre'])] = (int) $cat['id'];
        }

        $activeConditions = [];
        foreach (Condition::allActive() as $cond) {
            $activeConditions[self::normalizeKey((string) $cond['nombre'])] = (int) $cond['id'];
        }

        $generarCuota = !empty($options['generar_cuota_actual']);
        $cargarInscripcion = !empty($options['cargar_inscripcion_anual']);
        $montoInscripcion = round(max(0.0, (float) ($options['monto_inscripcion_usd'] ?? 0)), 2);

        $repNew = 0;
        $repReused = 0;
        $studentsCreated = 0;
        $monthlyCount = 0;
        $annualCount = 0;
        $errors = [];
        $seenRepsInBatch = [];

        foreach ($rawRows as $idx => $row) {
            $excelLine = $idx + 2; // 1 = header
            $joined = trim(implode('', array_map('strval', $row)));
            if ($joined === '') {
                continue;
            }

            try {
                $get = static fn (string $key): string => isset($colMap[$key], $row[$colMap[$key]])
                    ? trim((string) $row[$colMap[$key]])
                    : '';

                $repCedula = Validator::cedula($get('rep_cedula'));
                $repNombre = Validator::requiredString($get('rep_nombre'), 3, 150);
                $repTel = Validator::requiredString($get('rep_telefono'), 7, 30);
                $repEmailRaw = $get('rep_email');
                $repEmail = $repEmailRaw !== '' ? Validator::email($repEmailRaw) : null;
                $repDir = Validator::requiredString($get('rep_direccion'), 1, 255);

                if (!$repCedula || !$repNombre || !$repTel) {
                    throw new RuntimeException('Cédula, nombre o teléfono del representante inválido.');
                }
                if ($repEmailRaw !== '' && !$repEmail) {
                    throw new RuntimeException("Correo electrónico inválido: {$repEmailRaw}");
                }

                $alNombre = Validator::requiredString($get('alumno_nombre'), 3, 150);
                $alCe = Validator::requiredString($get('alumno_cedula_escolar'), 3, 30);
                $catName = $get('categoria');
                $condName = $get('condicion');
                $fnacRaw = $get('fecha_nacimiento');
                $fnac = $fnacRaw !== '' ? self::normalizeDate($fnacRaw) : null;
                $finscRaw = $get('fecha_inscripcion');
                $finsc = ($finscRaw !== '' ? self::normalizeDate($finscRaw) : null) ?: date('Y-m-d');

                if (!$alNombre || !$alCe) {
                    throw new RuntimeException('Nombre o Cédula/ID escolar del alumno inválido.');
                }

                $catId = $openCategories[self::normalizeKey($catName)] ?? null;
                if (!$catId) {
                    throw new RuntimeException("Categoría '{$catName}' no existe o está cerrada para esta temporada.");
                }

                $condId = $activeConditions[self::normalizeKey($condName)] ?? null;
                if (!$condId) {
                    throw new RuntimeException("Condición '{$condName}' no encontrada o inactiva.");
                }

                if (Student::findByCedulaEscolar($alCe)) {
                    throw new RuntimeException("La Cédula/ID escolar '{$alCe}' ya se encuentra registrada.");
                }

                $resultRow = Database::transaction(function (PDO $pdo) use (
                    $repCedula, $repNombre, $repTel, $repEmail, $repDir,
                    $alNombre, $alCe, $catId, $condId, $fnac, $finsc,
                    $generarCuota, $cargarInscripcion, $montoInscripcion
                ): array {
                    $existingRep = Representative::findByCedula($repCedula);
                    $isNewRep = false;
                    if ($existingRep) {
                        $repId = (int) $existingRep['id'];
                    } else {
                        $repId = Representative::create([
                            'cedula' => $repCedula,
                            'nombre_completo' => $repNombre,
                            'telefono' => $repTel,
                            'email' => $repEmail,
                            'direccion' => $repDir,
                        ]);
                        $isNewRep = true;
                    }

                    $alumnoId = Student::create([
                        'representante_id' => $repId,
                        'categoria_id' => $catId,
                        'condicion_id' => $condId,
                        'nombre_completo' => $alNombre,
                        'cedula_escolar' => strtoupper($alCe),
                        'fecha_nacimiento' => $fnac,
                        'fecha_inscripcion' => $finsc,
                    ]);

                    $mCreated = false;
                    $aCreated = false;
                    if ($generarCuota) {
                        BillingService::generateCurrentMonthForStudent($pdo, $alumnoId);
                        $mCreated = true;
                    }
                    if ($cargarInscripcion) {
                        $aCreated = BillingService::generateAnnualRegistrationForStudent($pdo, $alumnoId, $montoInscripcion);
                    }

                    return [
                        'is_new_rep' => $isNewRep,
                        'rep_id' => $repId,
                        'monthly' => $mCreated,
                        'annual' => $aCreated,
                    ];
                });

                if ($resultRow['is_new_rep']) {
                    $repNew++;
                    $seenRepsInBatch[$repCedula] = true;
                } elseif (!isset($seenRepsInBatch[$repCedula])) {
                    $repReused++;
                    $seenRepsInBatch[$repCedula] = true;
                }

                $studentsCreated++;
                if ($resultRow['monthly']) {
                    $monthlyCount++;
                }
                if ($resultRow['annual']) {
                    $annualCount++;
                }
            } catch (\Throwable $e) {
                $errors[] = [
                    'fila' => $excelLine,
                    'detalle' => $e->getMessage(),
                ];
            }
        }

        return [
            'total_filas' => count($rawRows),
            'representantes_nuevos' => $repNew,
            'representantes_reutilizados' => $repReused,
            'alumnos_creados' => $studentsCreated,
            'cuotas_mensuales' => $monthlyCount,
            'cargos_inscripcion' => $annualCount,
            'errores' => $errors,
        ];
    }

    public static function downloadTemplateCsv(array $openCategories, array $activeConditions): void
    {
        $cat1 = $openCategories[1]['nombre'] ?? ($openCategories[0]['nombre'] ?? 'Sub-8');
        $cat2 = $openCategories[3]['nombre'] ?? ($openCategories[0]['nombre'] ?? 'Sub-12');
        $cond1 = $activeConditions[0]['nombre'] ?? 'Regular';
        $cond2 = $activeConditions[1]['nombre'] ?? $cond1;

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="plantilla_carga_masiva_cantera_granate.csv"');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        $out = fopen('php://output', 'wb');
        if ($out === false) {
            exit;
        }
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, [
            'rep_cedula',
            'rep_nombre',
            'rep_telefono',
            'rep_email',
            'rep_direccion',
            'alumno_nombre',
            'alumno_cedula_escolar',
            'categoria',
            'condicion',
            'fecha_nacimiento',
        ], ';');

        fputcsv($out, [
            'V-20111222',
            'Andrés Felipe Rojas',
            '0414-7778899',
            'arojas@ejemplo.com',
            'Naguanagua, Carabobo',
            'Gabriel Andrés Rojas',
            'CE-2026-101',
            $cat1,
            $cond1,
            '2018-05-14',
        ], ';');

        fputcsv($out, [
            'V-20111222',
            'Andrés Felipe Rojas',
            '0414-7778899',
            'arojas@ejemplo.com',
            'Naguanagua, Carabobo',
            'Diego Alejandro Rojas',
            'CE-2026-102',
            $cat2,
            $cond2,
            '2014-10-02',
        ], ';');

        fclose($out);
        exit;
    }

    private static function parseCsvRows(string $path): array
    {
        $raw = file_get_contents($path);
        if ($raw === false) {
            throw new RuntimeException('No se pudo leer el archivo CSV.');
        }

        // Quitar BOM UTF-8
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        if (!mb_check_encoding($raw, 'UTF-8')) {
            $converted = @iconv('Windows-1252', 'UTF-8//IGNORE', $raw);
            if ($converted !== false) {
                $raw = $converted;
            }
        }

        $lines = preg_split('/\r\n|\r|\n/', trim($raw)) ?: [];
        if (empty($lines)) {
            return [];
        }

        $firstLine = $lines[0];
        $delimiter = (substr_count($firstLine, ';') >= substr_count($firstLine, ',')) ? ';' : ',';

        $rows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $parsed = str_getcsv($line, $delimiter, '"', '\\');
            $rows[] = array_map(static fn ($v) => trim((string) $v), $parsed);
        }

        return $rows;
    }

    private static function buildColumnMap(array $headers): array
    {
        $aliases = [
            'rep_cedula' => ['rep_cedula', 'cedula_representante', 'cedula', 'ci_representante', 'ci'],
            'rep_nombre' => ['rep_nombre', 'nombre_representante', 'representante', 'nombre_completo_representante'],
            'rep_telefono' => ['rep_telefono', 'telefono', 'telefono_representante', 'celular'],
            'rep_email' => ['rep_email', 'email', 'correo', 'correo_electronico'],
            'rep_direccion' => ['rep_direccion', 'direccion'],
            'alumno_nombre' => ['alumno_nombre', 'nombre_alumno', 'nombre_nino', 'alumno', 'nombre_completo_alumno'],
            'alumno_cedula_escolar' => ['alumno_cedula_escolar', 'cedula_escolar', 'id_escolar', 'codigo_alumno'],
            'categoria' => ['categoria', 'categoria_nombre'],
            'condicion' => ['condicion', 'condicion_nombre', 'plan'],
            'fecha_nacimiento' => ['fecha_nacimiento', 'nacimiento', 'fecha_nac'],
            'fecha_inscripcion' => ['fecha_inscripcion', 'inscripcion_fecha', 'fecha_ingreso'],
        ];

        $map = [];
        foreach ($headers as $idx => $h) {
            $norm = self::normalizeKey((string) $h);
            $norm = str_replace([' ', '-'], '_', $norm);
            foreach ($aliases as $target => $candidates) {
                if (in_array($norm, $candidates, true)) {
                    $map[$target] = $idx;
                    break;
                }
            }
        }
        return $map;
    }

    private static function normalizeKey(string $value): string
    {
        $clean = mb_strtolower(trim($value), 'UTF-8');
        $clean = strtr($clean, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'ü' => 'u', 'ñ' => 'n',
        ]);
        return preg_replace('/\s+/', ' ', $clean) ?? '';
    }

    private static function normalizeDate(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            return Validator::dateYmd($raw);
        }
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $raw, $m)) {
            $ymd = sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
            return Validator::dateYmd($ymd);
        }
        // Serial numerico de Excel (ej. 43234)
        if (is_numeric($raw) && (float) $raw > 20000 && (float) $raw < 80000) {
            $unix = ((int) $raw - 25569) * 86400;
            return gmdate('Y-m-d', $unix);
        }
        return null;
    }
}
