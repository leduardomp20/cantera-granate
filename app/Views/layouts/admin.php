<?php
use App\Core\Csrf;
use App\Models\Payment;

$activeMenu = $activeMenu ?? '';
$userRol = (string) ($authUser['rol'] ?? 'admin');
$pendingBadge = $userRol === 'ingresos' ? 0 : ($pendingPaymentsCount ?? Payment::countPending());
$flashes = $flashes ?? [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
    <title><?= e($title ?? 'Panel Administrativo — Cantera Granate Carabobo FC') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?= e(asset_url('css/app.css')) ?>">
    <script>
        window.APP_CONFIG = {
            baseUrl: <?= json_encode(rtrim(base_url('/'), '/')) ?>,
            csrfToken: <?= json_encode(Csrf::token()) ?>
        };
    </script>
</head>
<body class="bg-[#F5F4F2] text-[#111111] min-h-screen flex flex-col lg:flex-row">
    <!-- Mobile Top Bar -->
    <header class="lg:hidden bg-[#111111] text-white px-4 py-3 flex items-center justify-between border-b-2 border-[#C5A059] sticky top-0 z-30">
        <div class="flex items-center gap-2.5">
            <img src="<?= e(logo_url()) ?>" alt="Logo Carabobo FC" class="w-9 h-9 rounded-lg object-cover border border-[#C5A059]">
            <div>
                <div class="font-bold text-sm leading-tight">Cantera Granate</div>
                <div class="text-[10px] text-[#C5A059] uppercase tracking-wider">Carabobo FC</div>
            </div>
        </div>
        <button type="button" id="mobileSidebarToggle" class="p-2 rounded-lg bg-[#7A1C24] text-white text-xs font-bold">
            Menú ☰
        </button>
    </header>

    <!-- Sidebar -->
    <aside id="adminSidebar" class="hidden lg:flex lg:flex-col w-full lg:w-72 bg-[#111111] text-white shrink-0 border-r border-[#C5A059]/25 lg:min-h-screen z-20">
        <div class="p-6 bg-gradient-to-br from-[#5E1219] to-[#7A1C24] border-b-4 border-[#C5A059]">
            <div class="flex items-center gap-3">
                <img src="<?= e(logo_url()) ?>" alt="Carabobo FC" class="w-12 h-12 shrink-0 rounded-xl object-cover border-2 border-[#C5A059] shadow">
                <div>
                    <div class="text-[10px] uppercase tracking-widest text-[#C5A059] font-bold">Cantera Granate</div>
                    <div class="text-base font-extrabold leading-tight">Carabobo FC</div>
                    <div class="text-xs text-white/80">Gestión de Pagos</div>
                </div>
            </div>
        </div>

        <nav class="flex-1 p-4 space-y-1 text-sm overflow-y-auto">
            <?php
            if ($userRol === 'ingresos') {
                $navItems = [
                    ['key' => 'enrollment', 'url' => '/admin/ingresos', 'label' => 'Ingresos y Alumnos', 'icon' => '⚽'],
                ];
            } else {
                $navItems = [
                    ['key' => 'dashboard', 'url' => '/admin', 'label' => 'Dashboard y CxC', 'icon' => '📊'],
                    ['key' => 'pending', 'url' => '/admin/pagos-pendientes', 'label' => 'Verificar Pagos', 'icon' => '🧾', 'badge' => $pendingBadge],
                    ['key' => 'cashier', 'url' => '/admin/caja', 'label' => 'Pago Manual / Caja', 'icon' => '💵'],
                    ['key' => 'enrollment', 'url' => '/admin/ingresos', 'label' => 'Ingresos y Alumnos', 'icon' => '⚽'],
                    ['key' => 'categories', 'url' => '/admin/categorias', 'label' => 'Categorías (Temporada)', 'icon' => '🏆'],
                    ['key' => 'rates', 'url' => '/admin/tasas', 'label' => 'Tasa de Cambio', 'icon' => '💱'],
                    ['key' => 'conditions', 'url' => '/admin/condiciones', 'label' => 'Condiciones y Tarifas', 'icon' => '🏷️'],
                    ['key' => 'history', 'url' => '/admin/historial', 'label' => 'Historial Aprobados', 'icon' => '📑'],
                    ['key' => 'billing', 'url' => '/admin/facturacion', 'label' => 'Facturación Mensual', 'icon' => '🗓️'],
                ];
                if ($userRol === 'master') {
                    $navItems[] = ['key' => 'users', 'url' => '/admin/usuarios', 'label' => 'Usuarios del Sistema', 'icon' => '🔐'];
                }
            }
            ?>
            <?php foreach ($navItems as $item): ?>
                <?php $isActive = $activeMenu === $item['key']; ?>
                <a href="<?= e(base_url($item['url'])) ?>"
                   class="flex items-center justify-between px-3.5 py-2.5 rounded-xl transition font-medium <?= $isActive ? 'bg-[#7A1C24] text-white shadow border-l-4 border-[#C5A059]' : 'text-gray-300 hover:bg-white/10 hover:text-white' ?>">
                    <span class="flex items-center gap-2.5">
                        <span><?= $item['icon'] ?></span>
                        <span><?= e($item['label']) ?></span>
                    </span>
                    <?php if (!empty($item['badge']) && (int) $item['badge'] > 0): ?>
                        <span class="px-2 py-0.5 text-[11px] font-bold rounded-full bg-[#C5A059] text-[#111111]">
                            <?= (int) $item['badge'] ?>
                        </span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>

            <div class="pt-4 mt-4 border-t border-white/10">
                <a href="<?= e(base_url('/')) ?>" target="_blank"
                   class="flex items-center gap-2.5 px-3.5 py-2 rounded-xl text-xs text-[#C5A059] hover:bg-white/10 transition font-semibold">
                    <span>🌐</span>
                    <span>Abrir Portal Representantes ↗</span>
                </a>
            </div>
        </nav>

        <div class="p-4 border-t border-white/10 bg-black/40">
            <div class="flex items-center justify-between mb-3">
                <div class="min-w-0">
                    <div class="text-sm font-bold truncate"><?= e($authUser['nombre'] ?? 'Usuario') ?></div>
                    <div class="text-[11px] text-[#C5A059] uppercase font-semibold tracking-wider">
                        <?= e(role_label($userRol)) ?>
                    </div>
                </div>
            </div>
            <form action="<?= e(base_url('/logout')) ?>" method="POST">
                <?= Csrf::field() ?>
                <button type="submit" class="w-full py-2 px-3 rounded-lg bg-white/10 hover:bg-[#7A1C24] text-xs font-semibold text-white transition">
                    Cerrar Sesión
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8">
        <?php foreach ($flashes as $type => $msg): ?>
            <div class="mb-5 px-4 py-3.5 rounded-xl text-sm font-medium border shadow-sm flex items-center justify-between <?= $type === 'error' ? 'bg-red-50 text-red-900 border-red-200' : ($type === 'warning' ? 'bg-amber-50 text-amber-900 border-amber-200' : 'bg-emerald-50 text-emerald-900 border-emerald-200') ?>">
                <span><?= e($msg) ?></span>
            </div>
        <?php endforeach; ?>

        <?= $content ?>
    </main>

    <div id="toastContainer" class="fixed bottom-5 right-5 z-50 space-y-2 max-w-sm w-full pointer-events-none"></div>

    <script src="<?= e(asset_url('js/app.js')) ?>"></script>
    <script src="<?= e(asset_url('js/admin.js')) ?>"></script>
</body>
</html>
