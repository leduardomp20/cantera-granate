<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 — Página no encontrada | Cantera Granate Carabobo FC</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#111111] text-white flex items-center justify-center p-6">
    <div class="max-w-md w-full bg-white text-[#111111] rounded-2xl p-8 text-center shadow-2xl border-t-4 border-[#7A1C24]">
        <div class="text-5xl font-black text-[#7A1C24] mb-2">404</div>
        <h1 class="text-xl font-bold mb-2">Ruta no encontrada</h1>
        <p class="text-sm text-gray-600 mb-6">El recurso solicitado no existe o no se encuentra disponible en este momento.</p>
        <a href="<?= e(base_url('/')) ?>" class="inline-block px-5 py-2.5 rounded-xl bg-[#7A1C24] hover:bg-[#5E1219] text-white font-semibold text-sm transition">
            Ir al Portal Principal
        </a>
    </div>
</body>
</html>
