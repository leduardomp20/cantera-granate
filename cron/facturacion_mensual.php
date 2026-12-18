<?php
/**
 * Script Cron Job de Facturacion Mensual y Renovacion Anual de Inscripcion
 * Programar en cPanel (HostingSSI) el dia 1 de cada mes a las 00:05 AM:
 * 5 0 1 * * /usr/local/bin/php /home/TU_USUARIO/public_html/cron/facturacion_mensual.php
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Acceso denegado: este script solo puede ejecutarse por linea de comandos (CLI/Cron).');
}

$rootDir = dirname(__DIR__);

require_once $rootDir . '/app/Core/functions.php';

spl_autoload_register(static function (string $class) use ($rootDir): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = $rootDir . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

use App\Core\Helpers;
use App\Models\RegistrationConfig;
use App\Services\BillingService;

date_default_timezone_set((string) Helpers::config('app.timezone', 'America/Caracas'));

// Opcionales: --anio=2027 --mes=1 --renovar-inscripcion
$options = getopt('', ['anio::', 'mes::', 'renovar-inscripcion']);
$year = isset($options['anio']) ? (int) $options['anio'] : (int) date('Y');
$month = isset($options['mes']) ? (int) $options['mes'] : (int) date('n');
$forceAnnual = isset($options['renovar-inscripcion']);

try {
    $result = BillingService::generateMonthlyCharges($year, $month, 'cron');
    $msg = sprintf(
        "[CRON OK] %s %d -> Activos: %d | Generados: %d | Exonerados: %d | Omitidos: %d | Saldo Favor Aplicado: $%s",
        $result['month_name'],
        $result['year'],
        $result['total_activos'],
        $result['generados'],
        $result['exonerados'],
        $result['omitidos'],
        number_format((float) ($result['creditos_aplicados_usd'] ?? 0), 2)
    );
    Helpers::logMessage('cron', $msg);
    echo $msg . PHP_EOL;

    $regCfg = RegistrationConfig::get();
    $shouldRenewAnnual = $forceAnnual || ((int) ($regCfg['activo'] ?? 0) === 1 && $month === (int) ($regCfg['mes_renovacion'] ?? 1));

    if ($shouldRenewAnnual) {
        $regRes = BillingService::generateAnnualRegistrationCharges($year, 'cron');
        $regMsg = sprintf(
            "[CRON INSCRIPCION ANUAL %d] Tarifa: $%s | Generados: %d | Exonerados: %d | Omitidos: %d | Saldo Favor Aplicado: $%s",
            $regRes['year'],
            number_format($regRes['tarifa_usd'], 2),
            $regRes['generados'],
            $regRes['exonerados'],
            $regRes['omitidos'],
            number_format((float) ($regRes['creditos_aplicados_usd'] ?? 0), 2)
        );
        Helpers::logMessage('cron', $regMsg);
        echo $regMsg . PHP_EOL;
    }

    exit(0);
} catch (Throwable $e) {
    $err = '[CRON ERROR] ' . $e->getMessage();
    Helpers::logMessage('cron', $err);
    fwrite(STDERR, $err . PHP_EOL);
    exit(1);
}
