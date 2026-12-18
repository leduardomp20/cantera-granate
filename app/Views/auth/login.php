<?php
use App\Core\Csrf;
$flashes = $flashes ?? [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Acceso Administrativo — Cantera Granate Carabobo FC') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= e(asset_url('css/app.css')) ?>">
</head>
<body class="min-h-screen bg-[#111111] flex items-center justify-center p-4 relative overflow-hidden">
    <div class="absolute inset-0 bg-gradient-to-br from-[#5E1219]/80 via-[#111111] to-[#111111] pointer-events-none"></div>

    <div class="relative z-10 w-full max-w-md bg-white rounded-2xl shadow-2xl border border-[#C5A059]/30 overflow-hidden">
        <div class="bg-gradient-to-r from-[#5E1219] to-[#7A1C24] px-8 py-7 text-white text-center border-b-4 border-[#C5A059]">
            <img src="<?= e(logo_url()) ?>" alt="Logo Carabobo FC" class="w-20 h-20 mx-auto mb-3 rounded-2xl object-cover border-2 border-[#C5A059] shadow-lg">
            <h1 class="text-xl font-bold tracking-tight">Cantera Granate Carabobo FC</h1>
            <p class="text-xs uppercase tracking-widest text-[#C5A059] font-semibold mt-1">Panel Administrativo & Caja</p>
        </div>

        <div class="p-8">
            <?php foreach ($flashes as $type => $msg): ?>
                <div class="mb-5 px-4 py-3 rounded-xl text-sm font-medium border <?= $type === 'error' ? 'bg-red-50 text-red-800 border-red-200' : ($type === 'warning' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200') ?>">
                    <?= e($msg) ?>
                </div>
            <?php endforeach; ?>

            <form action="<?= e(base_url('/login')) ?>" method="POST" class="space-y-5">
                <?= Csrf::field() ?>

                <div>
                    <label for="email" class="block text-sm font-semibold text-gray-700 mb-1.5">Correo Electrónico</label>
                    <input type="email" id="email" name="email" required autofocus autocomplete="email"
                           placeholder="admin@carabobofc.org"
                           class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#7A1C24] focus:border-[#7A1C24]">
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-gray-700 mb-1.5">Contraseña</label>
                    <input type="password" id="password" name="password" required autocomplete="current-password"
                           placeholder="••••••••"
                           class="w-full px-4 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#7A1C24] focus:border-[#7A1C24]">
                </div>

                <button type="submit"
                        class="w-full py-3 rounded-xl bg-[#7A1C24] hover:bg-[#5E1219] text-white font-bold tracking-wide transition shadow-lg shadow-[#7A1C24]/25">
                    Ingresar al Panel
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-gray-100 text-center">
                <a href="<?= e(base_url('/')) ?>" class="text-sm font-medium text-[#7A1C24] hover:text-[#5E1219] inline-flex items-center gap-1.5">
                    ← Volver al Portal de Representantes
                </a>
            </div>
        </div>
    </div>
</body>
</html>
