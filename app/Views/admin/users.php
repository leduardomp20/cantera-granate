<?php
use App\Core\Csrf;
?>
<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-[#111111]">Configuración Master: Usuarios y Datos Bancarios</h1>
    <p class="text-sm text-gray-600">Gestione cuentas Administrativas/Master y actualice las cuentas receptoras oficiales de Pago Móvil y Transferencia mostradas en el portal.</p>
</div>

<!-- Configuracion de Datos Bancarios de Cantera Granate Carabobo FC (Pago Movil y Transferencia) -->
<div class="bg-white rounded-2xl p-6 border border-[#C5A059]/60 shadow-sm border-t-4 border-t-[#C5A059] mb-8">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-5 pb-3 border-b border-gray-100">
        <div>
            <h2 class="text-lg font-bold text-[#111111]">Datos Bancarios — Cantera Granate Carabobo FC (Pago Móvil y Transferencia)</h2>
            <p class="text-xs text-gray-500">Esta información se muestra en tiempo real en el portal público de pagos para los representantes.</p>
        </div>
        <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-[#111111] text-[#C5A059]">
            Actualizado: <?= e(format_date($bankConfig['updated_at'] ?? null, 'd/m/Y H:i')) ?>
        </span>
    </div>

    <form action="<?= e(base_url('/admin/usuarios/datos-bancarios')) ?>" method="POST" class="space-y-6">
        <?= Csrf::field() ?>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Pago Movil -->
            <div class="bg-gray-50 rounded-2xl p-5 border border-gray-200 space-y-3.5">
                <h3 class="text-sm font-extrabold uppercase tracking-wider text-[#7A1C24]">Pago Móvil</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Banco *</label>
                        <input type="text" name="pm_banco" value="<?= e($bankConfig['pm_banco'] ?? '') ?>" required maxlength="80"
                               class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Código Bancario *</label>
                        <input type="text" name="pm_codigo_banco" value="<?= e($bankConfig['pm_codigo_banco'] ?? '') ?>" required maxlength="10" placeholder="0134"
                               class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">RIF / Cédula *</label>
                        <input type="text" name="pm_rif" value="<?= e($bankConfig['pm_rif'] ?? '') ?>" required maxlength="25" placeholder="J-30123456-7"
                               class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Teléfono Afiliado *</label>
                        <input type="text" name="pm_telefono" value="<?= e($bankConfig['pm_telefono'] ?? '') ?>" required maxlength="25" placeholder="0414-0000000"
                               class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm bg-white">
                    </div>
                </div>
            </div>

            <!-- Transferencia Bancaria -->
            <div class="bg-gray-50 rounded-2xl p-5 border border-gray-200 space-y-3.5">
                <h3 class="text-sm font-extrabold uppercase tracking-wider text-[#7A1C24]">Transferencia Bancaria</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Banco *</label>
                        <input type="text" name="tr_banco" value="<?= e($bankConfig['tr_banco'] ?? '') ?>" required maxlength="80"
                               class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Tipo de Cuenta *</label>
                        <input type="text" name="tr_tipo_cuenta" value="<?= e($bankConfig['tr_tipo_cuenta'] ?? '') ?>" required maxlength="40" placeholder="Corriente"
                               class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm bg-white">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-gray-700 mb-1">Número de Cuenta (20 dígitos) *</label>
                        <input type="text" name="tr_numero_cuenta" value="<?= e($bankConfig['tr_numero_cuenta'] ?? '') ?>" required maxlength="35"
                               class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm font-mono bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Titular de la Cuenta *</label>
                        <input type="text" name="tr_titular" value="<?= e($bankConfig['tr_titular'] ?? '') ?>" required maxlength="150"
                               class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">RIF / Cédula Titular *</label>
                        <input type="text" name="tr_rif" value="<?= e($bankConfig['tr_rif'] ?? '') ?>" required maxlength="25"
                               class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm bg-white">
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#7A1C24] hover:bg-[#5E1219] text-white font-bold text-sm shadow transition">
                Guardar Datos Bancarios
            </button>
        </div>
    </form>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Crear usuario -->
    <div class="bg-white rounded-2xl p-6 border border-gray-200 shadow-sm border-t-4 border-t-[#7A1C24] h-fit">
        <h2 class="text-lg font-bold mb-4">Nuevo Usuario</h2>
        <form action="<?= e(base_url('/admin/usuarios')) ?>" method="POST" class="space-y-4">
            <?= Csrf::field() ?>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Nombre Completo *</label>
                <input type="text" name="nombre" required minlength="3" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Correo Electrónico *</label>
                <input type="email" name="email" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Rol de Acceso *</label>
                <select name="rol" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm bg-white">
                    <option value="admin">Administrativo (Gestión y Caja)</option>
                    <option value="ingresos">Operador de Ingresos (Solo Alumnos)</option>
                    <option value="master">Master (Acceso Total + Usuarios)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Contraseña Inicial (mín. 8) *</label>
                <input type="password" name="password" required minlength="8" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-[#7A1C24] hover:bg-[#5E1219] text-white font-bold text-sm transition">
                Crear Usuario
            </button>
        </form>
    </div>

    <!-- Lista de usuarios -->
    <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-100">
            <h2 class="text-lg font-bold">Cuentas Registradas</h2>
        </div>
        <div class="divide-y divide-gray-100">
            <?php foreach ($users as $u): ?>
                <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <?php
                            $uRolBadgeCls = match ($u['rol']) {
                                'master' => 'bg-[#C5A059] text-[#111111]',
                                'ingresos' => 'bg-sky-100 text-sky-900 border border-sky-200',
                                default => 'bg-[#7A1C24]/10 text-[#7A1C24]',
                            };
                            ?>
                            <span class="font-bold text-[#111111]"><?= e($u['nombre']) ?></span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase <?= $uRolBadgeCls ?>">
                                <?= e(role_label((string) $u['rol'])) ?>
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= (int) $u['activo'] === 1 ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' ?>">
                                <?= (int) $u['activo'] === 1 ? 'Activo' : 'Desactivado' ?>
                            </span>
                        </div>
                        <div class="text-xs text-gray-600 mt-1"><?= e($u['email']) ?></div>
                        <div class="text-[11px] text-gray-400">Último acceso: <?= e(format_date($u['ultimo_acceso'], 'd/m/Y H:i')) ?></div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button"
                                class="btn-edit-user px-3 py-1.5 rounded-lg border border-gray-300 hover:bg-gray-100 text-xs font-bold"
                                data-user='<?= e(json_encode([
                                    'id' => (int) $u['id'],
                                    'nombre' => $u['nombre'],
                                    'email' => $u['email'],
                                    'rol' => $u['rol'],
                                ])) ?>'>
                            Editar
                        </button>
                        <button type="button"
                                class="btn-reset-pass px-3 py-1.5 rounded-lg border border-amber-300 text-amber-900 hover:bg-amber-50 text-xs font-bold"
                                data-user-id="<?= (int) $u['id'] ?>"
                                data-user-name="<?= e($u['nombre']) ?>">
                            Clave
                        </button>
                        <?php if ((int) $u['id'] !== (int) $currentUserId): ?>
                            <form action="<?= e(base_url('/admin/usuarios/' . $u['id'] . '/toggle')) ?>" method="POST" class="inline">
                                <?= Csrf::field() ?>
                                <button type="submit" class="px-3 py-1.5 rounded-lg border border-gray-300 hover:bg-gray-100 text-xs font-bold">
                                    <?= (int) $u['activo'] === 1 ? 'Desactivar' : 'Activar' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Modal Editar Usuario -->
<div id="editUserModal" class="fixed inset-0 bg-black/60 z-40 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold">Editar Usuario</h3>
            <button type="button" id="closeEditUserModal" class="text-2xl text-gray-500">&times;</button>
        </div>
        <form id="editUserForm" method="POST" action="" class="space-y-4">
            <?= Csrf::field() ?>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Nombre Completo</label>
                <input type="text" name="nombre" id="editUserNombre" required class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Correo Electrónico</label>
                <input type="email" name="email" id="editUserEmail" required class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Rol</label>
                <select name="rol" id="editUserRol" class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm bg-white">
                    <option value="admin">Administrativo (Gestión y Caja)</option>
                    <option value="ingresos">Operador de Ingresos (Solo Alumnos)</option>
                    <option value="master">Master (Acceso Total + Usuarios)</option>
                </select>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#7A1C24] hover:bg-[#5E1219] text-white text-sm font-bold">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Restablecer Contraseña -->
<div id="resetPassModal" class="fixed inset-0 bg-black/60 z-40 hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold">Restablecer Contraseña</h3>
            <button type="button" id="closeResetPassModal" class="text-2xl text-gray-500">&times;</button>
        </div>
        <p class="text-xs text-gray-600 mb-4">Asignando nueva contraseña para: <strong id="resetPassTargetName"></strong></p>
        <form id="resetPassForm" method="POST" action="" class="space-y-4">
            <?= Csrf::field() ?>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Nueva Contraseña (mín. 8 caracteres)</label>
                <input type="password" name="new_password" required minlength="8" class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 mb-1">Confirmar Nueva Contraseña</label>
                <input type="password" name="new_password_confirm" required minlength="8" class="w-full px-3 py-2 rounded-xl border border-gray-300 text-sm">
            </div>
            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#7A1C24] hover:bg-[#5E1219] text-white text-sm font-bold">Restablecer Clave</button>
            </div>
        </form>
    </div>
</div>
