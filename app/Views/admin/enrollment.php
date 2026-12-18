<?php
use App\Core\Csrf;

$inputCls = 'w-full h-11 px-3.5 rounded-lg border border-gray-300 bg-white text-sm text-[#111111] focus:outline-none focus:ring-2 focus:ring-[#7A1C24] focus:border-[#7A1C24]';
$labelCls = 'block text-sm font-medium text-gray-700 mb-1.5';
$todayYmd = date('Y-m-d');
?>
<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-[#111111]">Nuevos Ingresos: Representantes y Alumnos</h1>
    <p class="text-sm text-gray-600">Registre nuevos grupos familiares 1 a 1 o realice una carga masiva desde Excel (.xlsx) / CSV.</p>
</div>

<!-- Carga Masiva de Clientes (Excel .xlsx / CSV) -->
<div class="bg-white rounded-2xl border border-[#C5A059]/60 shadow-sm border-t-4 border-t-[#C5A059] p-6 mb-8">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-gray-100">
        <div>
            <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] uppercase tracking-wider font-bold bg-[#7A1C24]/10 text-[#7A1C24] mb-1">
                Importación Masiva
            </span>
            <h2 class="text-lg font-bold text-[#111111]">Carga Masiva de Representantes y Alumnos (.xlsx / .csv)</h2>
            <p class="text-xs text-gray-500">Descargue la plantilla oficial, complete sus registros (admite varios hijos por representante) y súbala para importar en bloque.</p>
        </div>
        <div class="flex flex-wrap gap-2 shrink-0">
            <a href="<?= e(base_url('/admin/ingresos/plantilla-excel')) ?>"
               class="inline-flex items-center h-10 px-4 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition">
                ⬇ Plantilla Excel (.xlsx)
            </a>
            <a href="<?= e(base_url('/admin/ingresos/plantilla-csv')) ?>"
               class="inline-flex items-center h-10 px-4 rounded-lg border border-gray-300 hover:bg-gray-100 text-xs font-bold transition">
                ⬇ Plantilla CSV
            </a>
        </div>
    </div>

    <form action="<?= e(base_url('/admin/ingresos/carga-masiva')) ?>" method="POST" enctype="multipart/form-data"
          class="mt-5 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 items-end">
        <?= Csrf::field() ?>
        <div>
            <label class="<?= $labelCls ?>">Archivo Excel (.xlsx) o CSV (.csv) *</label>
            <input type="file" name="archivo_masivo" accept=".xlsx,.csv,.txt" required
                   class="w-full h-11 px-3 py-2 rounded-lg border border-gray-300 text-xs bg-gray-50 file:mr-3 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-bold file:bg-[#7A1C24] file:text-white">
        </div>
        <div>
            <label class="<?= $labelCls ?>">Tarifa Inscripción Única (USD)</label>
            <input type="number" step="0.01" min="0" name="monto_inscripcion_usd"
                   value="<?= e(number_format((float) ($regConfig['tarifa_inscripcion_usd'] ?? 25), 2, '.', '')) ?>"
                   class="<?= $inputCls ?> font-bold">
        </div>
        <div class="flex items-end">
            <button type="submit" class="w-full h-11 px-5 rounded-lg bg-[#111111] hover:bg-[#7A1C24] text-white text-sm font-bold transition">
                Importar Archivo
            </button>
        </div>
        <div class="md:col-span-2 lg:col-span-3 flex flex-wrap gap-6 pt-1">
            <label class="inline-flex items-center gap-2 text-xs text-gray-700 cursor-pointer">
                <input type="checkbox" name="generar_cuota_actual" value="1" checked class="w-4 h-4 accent-[#7A1C24]">
                <span>Generar mensualidad del mes actual a los importados</span>
            </label>
            <label class="inline-flex items-center gap-2 text-xs text-gray-700 cursor-pointer">
                <input type="checkbox" name="cargar_inscripcion_anual" value="1" class="w-4 h-4 accent-[#7A1C24]">
                <span>Cargar Inscripción Anual (Pago Único) según tarifa indicada</span>
            </label>
        </div>
    </form>

    <?php if (!empty($bulkReport)): ?>
        <div class="mt-5 p-4 rounded-xl bg-gray-50 border border-gray-200 text-xs space-y-2">
            <div class="font-bold text-sm text-[#111111]">Resultado de Carga Masiva</div>
            <div class="flex flex-wrap gap-4">
                <span>Filas procesadas: <strong><?= (int) $bulkReport['total_filas'] ?></strong></span>
                <span class="text-emerald-700">Alumnos creados: <strong><?= (int) $bulkReport['alumnos_creados'] ?></strong></span>
                <span>Representantes nuevos: <strong><?= (int) $bulkReport['representantes_nuevos'] ?></strong></span>
                <span>Representantes reutilizados: <strong><?= (int) $bulkReport['representantes_reutilizados'] ?></strong></span>
                <span>Mensualidades creadas: <strong><?= (int) $bulkReport['cuotas_mensuales'] ?></strong></span>
                <span>Cargos Inscripción Anual: <strong><?= (int) $bulkReport['cargos_inscripcion'] ?></strong></span>
            </div>
            <?php if (!empty($bulkReport['errores'])): ?>
                <div class="pt-2 border-t border-gray-200">
                    <div class="font-bold text-red-700 mb-1">Observaciones por fila (<?= count($bulkReport['errores']) ?>):</div>
                    <ul class="list-disc list-inside space-y-0.5 text-red-800 max-h-40 overflow-y-auto">
                        <?php foreach ($bulkReport['errores'] as $err): ?>
                            <li>Fila <?= (int) $err['fila'] ?>: <?= e($err['detalle']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Flujo Inteligente de Inscripcion (Layout Simetrico) -->
<div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 mb-8">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 items-end pb-5 border-b border-gray-100">
        <div class="lg:col-span-2">
            <label for="enrollLookupCedula" class="block text-xs font-bold uppercase tracking-wider text-[#7A1C24] mb-1.5">
                Paso 1 — Verificar Cédula del Representante
            </label>
            <input type="text" id="enrollLookupCedula" placeholder="Ej. V-16450890"
                   class="<?= $inputCls ?>">
        </div>
        <div>
            <button type="button" id="btnEnrollLookup"
                    class="w-full h-11 px-5 rounded-lg bg-[#111111] hover:bg-[#7A1C24] text-white font-bold text-sm transition">
                Verificar Cédula
            </button>
        </div>
    </div>

    <div id="enrollStatusBanner" class="hidden mt-4 p-4 rounded-xl text-sm"></div>

    <form id="enrollForm" action="<?= e(base_url('/admin/ingresos')) ?>" method="POST" class="mt-6 space-y-6">
        <?= Csrf::field() ?>

        <div>
            <h3 class="text-sm font-bold uppercase tracking-wider text-[#7A1C24] mb-3">Datos del Representante</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label for="enrollRepCedula" class="<?= $labelCls ?>">Cédula Representante *</label>
                    <input type="text" name="rep_cedula" id="enrollRepCedula" required placeholder="V-12345678"
                           class="<?= $inputCls ?>">
                </div>
                <div>
                    <label for="enrollRepNombre" class="<?= $labelCls ?>">Nombre Completo Representante *</label>
                    <input type="text" name="rep_nombre" id="enrollRepNombre" required placeholder="Nombre y Apellido"
                           class="<?= $inputCls ?>">
                </div>
                <div>
                    <label for="enrollRepTelefono" class="<?= $labelCls ?>">Teléfono *</label>
                    <input type="text" name="rep_telefono" id="enrollRepTelefono" required placeholder="0414-0000000"
                           class="<?= $inputCls ?>">
                </div>
                <div>
                    <label for="enrollRepEmail" class="<?= $labelCls ?>">Correo Electrónico</label>
                    <input type="email" name="rep_email" id="enrollRepEmail" placeholder="correo@ejemplo.com"
                           class="<?= $inputCls ?>">
                </div>
                <div class="md:col-span-2 lg:col-span-2">
                    <label for="enrollRepDireccion" class="<?= $labelCls ?>">Dirección (Opcional)</label>
                    <input type="text" name="rep_direccion" id="enrollRepDireccion" placeholder="Municipio / Urbanización"
                           class="<?= $inputCls ?>">
                </div>
            </div>
        </div>

        <div id="existingChildrenBox" class="hidden bg-amber-50 border border-amber-200 rounded-xl p-4 text-xs">
            <div class="font-bold text-amber-900 mb-1.5">Hijos ya inscritos bajo este representante:</div>
            <ul id="existingChildrenList" class="list-disc list-inside space-y-1 text-amber-800"></ul>
        </div>

        <!-- Alumnos a inscribir (Grid 2x3 estrictamente simetrico) -->
        <div>
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <h3 class="text-sm font-bold uppercase tracking-wider text-[#7A1C24]">Paso 2 — Datos del Alumno(s) a Inscribir</h3>
                <button type="button" id="btnAddStudentRow"
                        class="h-9 px-3.5 rounded-lg bg-[#C5A059]/20 hover:bg-[#C5A059]/40 text-[#5E1219] text-xs font-bold border border-[#C5A059] transition">
                    + Añadir Otro Hijo
                </button>
            </div>
            <?php if (empty($categories)): ?>
                <div class="mb-3 p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 font-semibold">
                    No hay categorías abiertas para esta temporada.
                    <?php if (($authUser['rol'] ?? '') !== 'ingresos'): ?>
                        <a href="<?= e(base_url('/admin/categorias')) ?>" class="underline text-[#7A1C24]">Habilite al menos una categoría aquí</a> antes de inscribir nuevos alumnos.
                    <?php else: ?>
                        Solicite al personal Administrativo o Master habilitar al menos una categoría antes de inscribir nuevos alumnos.
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div id="studentRowsContainer" class="space-y-4">
                <div class="student-row p-5 rounded-xl bg-gray-50 border border-gray-200">
                    <div class="flex items-center justify-between mb-3 pb-2 border-b border-gray-200">
                        <span class="student-row-title text-xs font-bold uppercase tracking-wider text-gray-600">Ficha del Alumno</span>
                        <div class="student-row-actions"></div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div>
                            <label class="<?= $labelCls ?>">Nombre Completo del Niño *</label>
                            <input type="text" name="alumno_nombre[]" required placeholder="Nombre y Apellido"
                                   class="<?= $inputCls ?>">
                        </div>
                        <div>
                            <label class="<?= $labelCls ?>">Cédula / ID Escolar *</label>
                            <input type="text" name="alumno_cedula_escolar[]" required placeholder="CE-2026-001"
                                   class="<?= $inputCls ?>">
                        </div>
                        <div>
                            <label class="<?= $labelCls ?>">Categoría *</label>
                            <select name="alumno_categoria_id[]" required class="<?= $inputCls ?>">
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int) $cat['id'] ?>"><?= e($cat['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="<?= $labelCls ?>">Condición *</label>
                            <select name="alumno_condicion_id[]" required class="<?= $inputCls ?>">
                                <?php foreach ($conditions as $cond): ?>
                                    <option value="<?= (int) $cond['id'] ?>">
                                        <?= e($cond['nombre']) ?> (<?= e(format_usd($cond['tarifa_usd'])) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="<?= $labelCls ?>">Fecha de Nacimiento</label>
                            <input type="date" name="alumno_fecha_nacimiento[]"
                                   class="<?= $inputCls ?>">
                        </div>
                        <div>
                            <label class="<?= $labelCls ?>">Fecha de Inscripción *</label>
                            <input type="date" name="alumno_fecha_inscripcion[]" required value="<?= e($todayYmd) ?>" data-default-today="<?= e($todayYmd) ?>"
                                   class="<?= $inputCls ?>">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 items-center pt-4 border-t border-gray-100">
            <div class="md:col-span-2 lg:col-span-2 space-y-2.5">
                <label class="inline-flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                    <input type="checkbox" name="generar_cuota_actual" value="1" checked class="w-4 h-4 accent-[#7A1C24]">
                    <span>Generar automáticamente la mensualidad del mes en curso al inscribir</span>
                </label>
                <div class="flex flex-wrap items-center gap-2.5">
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                        <input type="checkbox" name="cargar_inscripcion_anual" value="1" class="w-4 h-4 accent-[#7A1C24]">
                        <span>Cargar Inscripción Anual (Pago Único extra):</span>
                    </label>
                    <input type="number" step="0.01" min="0" name="monto_inscripcion_usd"
                           value="<?= e(number_format((float) ($regConfig['tarifa_inscripcion_usd'] ?? 25), 2, '.', '')) ?>"
                           class="w-28 h-10 px-3 rounded-lg border border-gray-300 text-sm font-bold bg-white">
                    <span class="text-xs font-semibold text-gray-500">USD (se renueva anualmente)</span>
                </div>
            </div>

            <div class="flex lg:justify-end">
                <button type="submit" class="w-full lg:w-auto h-11 px-7 rounded-lg bg-[#7A1C24] hover:bg-[#5E1219] text-white font-bold text-sm shadow transition">
                    Guardar Inscripción
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Directorio de Alumnos Inscritos -->
<div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
    <div class="p-5 border-b border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <h2 class="text-lg font-bold text-[#111111]">Directorio de Alumnos y Grupos Familiares</h2>
        <form method="GET" action="<?= e(base_url('/admin/ingresos')) ?>" class="flex flex-wrap gap-2">
            <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Buscar niño, ID o representante..."
                   class="h-10 px-3 text-sm rounded-lg border border-gray-300">
            <select name="categoria_id" class="h-10 px-3 text-sm rounded-lg border border-gray-300 bg-white">
                <option value="">Todas las categorías</option>
                <?php foreach ($allCategories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= (int) ($filters['categoria_id'] ?? 0) === (int) $cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['nombre']) ?><?= (int) $cat['activo'] === 0 ? ' (Cerrada)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="h-10 px-4 rounded-lg bg-[#111111] text-white text-sm font-semibold">Filtrar</button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-xs uppercase text-gray-600 border-b border-gray-200">
                <tr>
                    <th class="px-4 py-3">Alumno</th>
                    <th class="px-4 py-3">Categoría</th>
                    <th class="px-4 py-3">Condición</th>
                    <th class="px-4 py-3">Inscripción / Antigüedad</th>
                    <th class="px-4 py-3">Representante</th>
                    <th class="px-4 py-3 text-right">Deuda Actual</th>
                    <th class="px-4 py-3 text-center">Estado</th>
                    <th class="px-4 py-3 text-center">Editar</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($students)): ?>
                    <tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">No se encontraron alumnos.</td></tr>
                <?php else: ?>
                    <?php foreach ($students as $st): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <div class="font-bold text-[#111111]"><?= e($st['nombre_completo']) ?></div>
                                <div class="text-xs text-gray-500">ID: <?= e($st['cedula_escolar']) ?></div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#7A1C24]/10 text-[#7A1C24]"><?= e($st['categoria_nombre']) ?></span>
                            </td>
                            <td class="px-4 py-3 text-xs"><?= e($st['condicion_nombre']) ?> (<?= e(format_usd($st['tarifa_usd'])) ?>)</td>
                            <td class="px-4 py-3">
                                <div class="text-xs font-semibold text-[#111111]"><?= e(format_date($st['fecha_inscripcion'] ?? null)) ?></div>
                                <div class="inline-block mt-0.5 px-2 py-0.5 rounded bg-[#C5A059]/20 text-[#5E1219] text-[11px] font-bold">
                                    <?= e(tenure_es($st['fecha_inscripcion'] ?? null)) ?>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium"><?= e($st['rep_nombre']) ?></div>
                                <div class="text-xs text-gray-500"><?= e($st['rep_cedula']) ?> · <?= e($st['rep_telefono']) ?></div>
                            </td>
                            <td class="px-4 py-3 text-right font-bold <?= (float) $st['deuda_usd'] > 0 ? 'text-red-700' : 'text-emerald-700' ?>">
                                <?= e(format_usd($st['deuda_usd'])) ?>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-xs font-bold <?= (int) $st['activo'] === 1 ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-600' ?>">
                                    <?= (int) $st['activo'] === 1 ? 'Activo' : 'Inactivo' ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <button type="button"
                                        class="btn-edit-student px-3 py-1.5 rounded-lg border border-gray-300 hover:bg-gray-100 text-xs font-semibold"
                                        data-student='<?= e(json_encode([
                                            'id' => (int) $st['id'],
                                            'nombre_completo' => $st['nombre_completo'],
                                            'cedula_escolar' => $st['cedula_escolar'],
                                            'categoria_id' => (int) $st['categoria_id'],
                                            'condicion_id' => (int) $st['condicion_id'],
                                            'fecha_nacimiento' => $st['fecha_nacimiento'] ?? '',
                                            'fecha_inscripcion' => $st['fecha_inscripcion'] ?? $todayYmd,
                                            'activo' => (int) $st['activo'],
                                        ])) ?>'>
                                    Editar
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Editar Alumno (Grid Simetrico) -->
<div id="editStudentModal" class="fixed inset-0 bg-black/60 z-40 hidden items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl my-6">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100">
            <h3 class="text-lg font-bold">Editar Ficha de Alumno</h3>
            <button type="button" id="closeEditStudentModal" class="text-2xl text-gray-500 hover:text-black">&times;</button>
        </div>
        <form id="editStudentForm" method="POST" action="" class="space-y-4">
            <?= Csrf::field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="<?= $labelCls ?>">Nombre Completo *</label>
                    <input type="text" name="nombre_completo" id="editStNombre" required class="<?= $inputCls ?>">
                </div>
                <div>
                    <label class="<?= $labelCls ?>">Cédula / ID Escolar *</label>
                    <input type="text" name="cedula_escolar" id="editStCedula" required class="<?= $inputCls ?>">
                </div>
                <div>
                    <label class="<?= $labelCls ?>">Categoría *</label>
                    <select name="categoria_id" id="editStCat" class="<?= $inputCls ?>">
                        <?php foreach ($allCategories as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>"><?= e($cat['nombre']) ?><?= (int) $cat['activo'] === 0 ? ' (Cerrada)' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="<?= $labelCls ?>">Condición *</label>
                    <select name="condicion_id" id="editStCond" class="<?= $inputCls ?>">
                        <?php foreach ($conditions as $cond): ?>
                            <option value="<?= (int) $cond['id'] ?>"><?= e($cond['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="<?= $labelCls ?>">Fecha de Nacimiento</label>
                    <input type="date" name="fecha_nacimiento" id="editStFnac" class="<?= $inputCls ?>">
                </div>
                <div>
                    <label class="<?= $labelCls ?>">Fecha de Inscripción *</label>
                    <input type="date" name="fecha_inscripcion" id="editStFinsc" required class="<?= $inputCls ?>">
                </div>
            </div>
            <label class="inline-flex items-center gap-2 text-sm cursor-pointer">
                <input type="checkbox" name="activo" id="editStActivo" value="1" class="w-4 h-4 accent-[#7A1C24]">
                <span>Alumno Activo</span>
            </label>
            <div class="pt-3 flex justify-end gap-2 border-t border-gray-100">
                <button type="submit" class="h-11 px-6 rounded-lg bg-[#7A1C24] hover:bg-[#5E1219] text-white text-sm font-bold">
                    Guardar Cambios
                </button>
            </div>
        </form>
    </div>
</div>
