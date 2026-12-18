<?php
use App\Core\Csrf;
?>
<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-[#111111]">Categorías Deportivas por Temporada</h1>
    <p class="text-sm text-gray-600">Cree, edite, elimine o habilite las categorías abiertas por temporada para los registros de nuevos ingresos.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Crear Nueva Categoria -->
    <div class="bg-white rounded-2xl p-6 border border-gray-200 shadow-sm border-t-4 border-t-[#7A1C24] h-fit">
        <h2 class="text-lg font-bold mb-4">Registrar Nueva Categoría</h2>
        <form action="<?= e(base_url('/admin/categorias')) ?>" method="POST" class="space-y-4">
            <?= Csrf::field() ?>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Nombre de la Categoría *</label>
                <input type="text" name="nombre" required maxlength="60" placeholder="Ej. Sub-20 / Compota"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Orden de Visualización</label>
                <input type="number" name="orden" min="0" max="999" value="<?= count($categories) + 1 ?>"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm font-bold">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Descripción / Edades</label>
                <textarea name="descripcion" rows="2" maxlength="180" placeholder="Ej. Jugadores nacidos 2007-2008"
                          class="w-full px-3.5 py-2 rounded-xl border border-gray-300 text-sm"></textarea>
            </div>
            <label class="inline-flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                <input type="checkbox" name="activo" value="1" checked class="w-4 h-4 accent-[#7A1C24]">
                <span>Abierta para nuevos ingresos esta temporada</span>
            </label>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-[#7A1C24] hover:bg-[#5E1219] text-white font-bold text-sm transition">
                + Guardar Categoría
            </button>
        </form>
    </div>

    <!-- Listado de Categorias -->
    <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h2 class="text-lg font-bold">Categorías Configuradas</h2>
                <p class="text-xs text-gray-500">Solo las categorías en estado <strong>Temporada Abierta</strong> aparecen disponibles al inscribir nuevos ingresos.</p>
            </div>
        </div>
        <div class="divide-y divide-gray-100">
            <?php if (empty($categories)): ?>
                <div class="p-8 text-center text-sm text-gray-500">No hay categorías registradas aún.</div>
            <?php else: ?>
                <?php foreach ($categories as $cat): ?>
                    <?php $isOpen = (int) $cat['activo'] === 1; ?>
                    <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-600 text-[11px] font-bold">#<?= (int) $cat['orden'] ?></span>
                                <span class="font-bold text-base text-[#111111]"><?= e($cat['nombre']) ?></span>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold <?= $isOpen ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-700' ?>">
                                    <?= $isOpen ? 'Temporada Abierta' : 'Cerrada' ?>
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#7A1C24]/10 text-[#7A1C24]">
                                    <?= (int) $cat['total_alumnos'] ?> alumno(s)
                                </span>
                            </div>
                            <p class="text-xs text-gray-500 mt-1"><?= e($cat['descripcion'] ?: 'Sin descripción') ?></p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <form action="<?= e(base_url('/admin/categorias/' . $cat['id'] . '/toggle')) ?>" method="POST" class="inline">
                                <?= Csrf::field() ?>
                                <button type="submit"
                                        class="px-3 py-2 rounded-xl border text-xs font-bold transition <?= $isOpen ? 'border-amber-300 text-amber-900 hover:bg-amber-50' : 'border-emerald-300 text-emerald-800 hover:bg-emerald-50' ?>">
                                    <?= $isOpen ? 'Cerrar Temporada' : 'Abrir Temporada' ?>
                                </button>
                            </form>

                            <button type="button"
                                    class="btn-edit-category px-3 py-2 rounded-xl border border-gray-300 hover:bg-gray-100 text-xs font-bold"
                                    data-category='<?= e(json_encode([
                                        'id' => (int) $cat['id'],
                                        'nombre' => $cat['nombre'],
                                        'descripcion' => $cat['descripcion'] ?? '',
                                        'orden' => (int) $cat['orden'],
                                        'activo' => (int) $cat['activo'],
                                    ])) ?>'>
                                Editar
                            </button>

                            <form action="<?= e(base_url('/admin/categorias/' . $cat['id'] . '/eliminar')) ?>" method="POST" class="inline"
                                  onsubmit="return confirm('¿Seguro que desea eliminar o cerrar esta categoría?');">
                                <?= Csrf::field() ?>
                                <button type="submit" class="px-3 py-2 rounded-xl border border-red-200 text-red-700 hover:bg-red-50 text-xs font-bold">
                                    Eliminar
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Editar Categoria -->
<div id="editCategoryModal" class="fixed inset-0 bg-black/60 z-40 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold">Editar Categoría</h3>
            <button type="button" id="closeEditCategoryModal" class="text-2xl text-gray-500 hover:text-black">&times;</button>
        </div>
        <form id="editCategoryForm" method="POST" action="" class="space-y-4">
            <?= Csrf::field() ?>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Nombre *</label>
                <input type="text" name="nombre" id="editCatNombre" required maxlength="60" class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Orden</label>
                <input type="number" name="orden" id="editCatOrden" min="0" max="999" required class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm font-bold">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Descripción</label>
                <textarea name="descripcion" id="editCatDesc" rows="2" maxlength="180" class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm"></textarea>
            </div>
            <label class="inline-flex items-center gap-2 text-sm cursor-pointer">
                <input type="checkbox" name="activo" id="editCatActivo" value="1" class="w-4 h-4 accent-[#7A1C24]">
                <span>Abierta para nuevos ingresos esta temporada</span>
            </label>
            <div class="flex justify-end pt-2">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#7A1C24] hover:bg-[#5E1219] text-white text-sm font-bold">
                    Actualizar Categoría
                </button>
            </div>
        </form>
    </div>
</div>
