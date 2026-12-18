<?php
use App\Core\Csrf;
$flashes = $flashes ?? [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Configuración Inicial Master') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= e(asset_url('css/app.css')) ?>">
</head>
<body class="min-h-screen bg-[#111111] flex items-center justify-center p-4 relative overflow-hidden">
    <div class="absolute inset-0 bg-gradient-to-br from-[#5E1219]/85 via-[#111111] to-[#111111] pointer-events-none"></div>

    <div class="relative z-10 w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-[#C5A059]/40 overflow-hidden">
        <div class="bg-gradient-to-r from-[#5E1219] to-[#7A1C24] px-8 py-6 text-white border-b-4 border-[#C5A059]">
            <div class="flex items-center gap-4">
                <img src="<?= e(logo_url()) ?>" alt="Logo Carabobo FC" class="w-16 h-16 rounded-xl object-cover border-2 border-[#C5A059] shadow">
                <div>
                    <span class="inline-block text-[11px] uppercase tracking-widest font-bold px-2.5 py-0.5 rounded-full bg-[#C5A059] text-[#111111] mb-1">Instalación Única</span>
                    <h1 class="text-xl font-bold">Crear Cuenta Master Principal</h1>
                    <p class="text-xs text-white/80">Cantera Granate Carabobo FC — Seguridad Inicial</p>
                </div>
            </div>
        </div>

        <div class="p-8">
            <p class="text-sm text-gray-600 mb-5 bg-amber-50 border border-amber-200 rounded-xl p-3.5">
                No existe ningún usuario <strong>Master</strong> activo todavía. Cree las credenciales del administrador principal (la contraseña se cifra con Argon2id/Bcrypt). Una vez creada, esta pantalla quedará deshabilitada permanentemente.
            </p>

            <?php foreach ($flashes as $type => $msg): ?>
                <div class="mb-5 px-4 py-3 rounded-xl text-sm font-medium border <?= $type === 'error' ? 'bg-red-50 text-red-800 border-red-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200' ?>">
                    <?= e($msg) ?>
                </div>
            <?php endforeach; ?>

            <form action="<?= e(base_url('/setup')) ?>" method="POST" class="space-y-4">
                <?= Csrf::field() ?>

                <div>
                    <label for="nombre" class="block text-sm font-semibold text-gray-700 mb-1">Nombre Completo</label>
                    <input type="text" id="nombre" name="nombre" required minlength="3" maxlength="120"
                           placeholder="Ej. Director Administrativo Granate"
                           class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#7A1C24]">
                </div>

                <div>
                    <label for="email" class="block text-sm font-semibold text-gray-700 mb-1">Correo Institucional</label>
                    <input type="email" id="email" name="email" required
                           placeholder="master@carabobofc.org"
                           class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#7A1C24]">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-sm font-semibold text-gray-700 mb-1">Contraseña (mín. 8)</label>
                        <input type="password" id="password" name="password" required minlength="8"
                               class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#7A1C24]">
                    </div>
                    <div>
                        <label for="password_confirm" class="block text-sm font-semibold text-gray-700 mb-1">Confirmar Contraseña</label>
                        <input type="password" id="password_confirm" name="password_confirm" required minlength="8"
                               class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#7A1C24]">
                    </div>
                </div>

                <button type="submit"
                        class="w-full py-3 rounded-xl bg-[#7A1C24] hover:bg-[#5E1219] text-white font-bold transition shadow-lg">
                    Crear Usuario Master y Continuar
                </button>
            </form>
        </div>
    </div>
</body>
</html>
