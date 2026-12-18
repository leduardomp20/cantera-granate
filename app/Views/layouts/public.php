<?php
use App\Core\Csrf;
$flashes = $flashes ?? [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
    <title><?= e($title ?? 'Cantera Granate Carabobo FC — Portal de Pagos') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= e(asset_url('css/app.css')) ?>">
    <script>
        window.APP_CONFIG = {
            baseUrl: <?= json_encode(rtrim(base_url('/'), '/')) ?>,
            csrfToken: <?= json_encode(Csrf::token()) ?>
        };
    </script>
</head>
<body class="bg-[#F5F4F2] text-[#111111] min-h-screen flex flex-col">
    <!-- Top Institutional Bar -->
    <header class="bg-gradient-to-r from-[#5E1219] via-[#7A1C24] to-[#5E1219] text-white border-b-4 border-[#C5A059] shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-wrap items-center justify-between gap-4">
            <a href="<?= e(base_url('/')) ?>" class="flex items-center gap-3.5">
                <img src="<?= e(logo_url()) ?>" alt="Logo Cantera Granate Carabobo FC" class="w-14 h-14 rounded-xl object-cover border-2 border-[#C5A059] shadow-md bg-[#5E1219]">
                <div>
                    <div class="text-[11px] uppercase tracking-widest text-[#C5A059] font-extrabold">Cantera Granate</div>
                    <h1 class="text-lg sm:text-xl font-black tracking-tight leading-tight">Cantera Granate Carabobo FC</h1>
                    <p class="text-xs text-white/80">Portal de Gestión y Reporte de Pagos</p>
                </div>
            </a>

            <div class="flex items-center gap-3">
                <a href="<?= e(base_url('/verificar-recibo')) ?>"
                   class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-semibold transition">
                    Verificar Recibo
                </a>
                <a href="<?= e(base_url('/login')) ?>"
                   class="px-4 py-2 rounded-xl bg-[#111111] hover:bg-[#C5A059] hover:text-[#111111] text-white text-xs font-bold border border-[#C5A059]/60 transition">
                    Acceso Administrativo
                </a>
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <?php foreach ($flashes as $type => $msg): ?>
            <div class="mb-6 px-4 py-3 rounded-xl text-sm font-medium border <?= $type === 'error' ? 'bg-red-50 text-red-900 border-red-200' : 'bg-emerald-50 text-emerald-900 border-emerald-200' ?>">
                <?= e($msg) ?>
            </div>
        <?php endforeach; ?>

        <?= $content ?>
    </main>

    <footer class="bg-[#111111] text-gray-400 text-xs border-t-2 border-[#7A1C24] mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col sm:flex-row items-center justify-between gap-3">
            <div>
                <strong class="text-white">Cantera Granate Carabobo FC</strong> · Valencia, Estado Carabobo
            </div>
            <div class="text-center sm:text-right">
                Pagos verificados con tasa oficial BCV y recibo digital correlativo ·
                <a href="https://carabobofc.org/" target="_blank" rel="noopener" class="text-[#C5A059] hover:underline">carabobofc.org</a>
            </div>
        </div>
    </footer>

    <div id="toastContainer" class="fixed bottom-5 right-5 z-50 space-y-2 max-w-sm w-full pointer-events-none"></div>

    <script src="<?= e(asset_url('js/app.js')) ?>"></script>
    <script src="<?= e(asset_url('js/portal.js')) ?>"></script>
</body>
</html>
