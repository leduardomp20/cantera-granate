<?php
/**
 * Front Controller — Sistema Web de Gestión y Registro de Pagos
 * Cantera Granate Carabobo FC (PHP 8.2+ / HostingSSI cPanel)
 */

declare(strict_types=1);

$rootDir = __DIR__;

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

require_once $rootDir . '/app/Core/functions.php';

use App\Controllers\AuthController;
use App\Controllers\CashierController;
use App\Controllers\CategoryController;
use App\Controllers\ConditionController;
use App\Controllers\DashboardController;
use App\Controllers\EnrollmentController;
use App\Controllers\HistoryController;
use App\Controllers\PaymentVerificationController;
use App\Controllers\PortalController;
use App\Controllers\RateController;
use App\Controllers\ReceiptController;
use App\Controllers\UserController;
use App\Core\Helpers;
use App\Core\Router;
use App\Core\Session;

$timezone = (string) Helpers::config('app.timezone', 'America/Caracas');
date_default_timezone_set($timezone);

if (Helpers::config('app.debug', false)) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED);
}

set_exception_handler(static function (Throwable $e): void {
    Helpers::logMessage('error', $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $isJson = str_contains($accept, 'application/json') || str_starts_with((string) ($_SERVER['REQUEST_URI'] ?? ''), '/api/');

    http_response_code(500);
    if ($isJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'message' => Helpers::config('app.debug', false)
                ? $e->getMessage()
                : 'Ocurrió un error interno en el servidor. Intente nuevamente.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Error del Servidor</title></head><body style="font-family:sans-serif;padding:40px;background:#f5f4f2;"><div style="max-width:520px;margin:auto;background:#fff;padding:28px;border-radius:14px;border-top:4px solid #7A1C24;"><h2>Error Temporal</h2><p>'
        . Helpers::e(Helpers::config('app.debug', false) ? $e->getMessage() : 'No se pudo procesar su solicitud. Revise config/config.php y los logs del sistema.')
        . '</p></div></body></html>';
});

Session::start();

$router = new Router();

// --- Portal Público de Representantes ---
$router->get('/', [PortalController::class, 'index']);
$router->get('/api/portal/consultar-cedula', [PortalController::class, 'lookupCedula']);
$router->post('/api/portal/reportar-pago', [PortalController::class, 'submitPayment']);
$router->get('/verificar-recibo', [PortalController::class, 'verifyReceipt']);

// --- Autenticación y Configuración Inicial Master ---
$router->get('/setup', [AuthController::class, 'showSetup']);
$router->post('/setup', [AuthController::class, 'storeSetup']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);

// --- Panel Administrativo (Master + Admin) ---
$router->get('/admin', [DashboardController::class, 'index']);
$router->get('/admin/cuentas-por-cobrar/exportar', [DashboardController::class, 'exportExcel']);
$router->get('/admin/cargos-manuales/hijos', [DashboardController::class, 'representativeChildrenJson']);
$router->post('/admin/cargos-manuales', [DashboardController::class, 'storeManualCharge']);
$router->post('/admin/cargos-manuales/{id}/anular', [DashboardController::class, 'cancelManualCharge']);

$router->get('/admin/tasas', [RateController::class, 'index']);
$router->post('/admin/tasas', [RateController::class, 'store']);

$router->get('/admin/pagos-pendientes', [PaymentVerificationController::class, 'index']);
$router->get('/admin/pagos/{id}/detalle', [PaymentVerificationController::class, 'showJson']);
$router->get('/admin/pagos/{id}/comprobante', [PaymentVerificationController::class, 'proof']);
$router->post('/admin/pagos/{id}/aprobar', [PaymentVerificationController::class, 'approve']);
$router->post('/admin/pagos/{id}/rechazar', [PaymentVerificationController::class, 'reject']);

$router->get('/admin/caja', [CashierController::class, 'index']);
$router->get('/admin/caja/buscar', [CashierController::class, 'lookupByCedula']);
$router->post('/admin/caja', [CashierController::class, 'store']);

$router->get('/admin/ingresos', [EnrollmentController::class, 'index']);
$router->get('/admin/ingresos/buscar-representante', [EnrollmentController::class, 'lookupRepresentative']);
$router->get('/admin/ingresos/plantilla-excel', [EnrollmentController::class, 'downloadBulkTemplateExcel']);
$router->get('/admin/ingresos/plantilla-csv', [EnrollmentController::class, 'downloadBulkTemplateCsv']);
$router->post('/admin/ingresos/carga-masiva', [EnrollmentController::class, 'bulkImport']);
$router->post('/admin/ingresos', [EnrollmentController::class, 'store']);
$router->post('/admin/alumnos/{id}/editar', [EnrollmentController::class, 'updateStudent']);

$router->get('/admin/categorias', [CategoryController::class, 'index']);
$router->post('/admin/categorias', [CategoryController::class, 'store']);
$router->post('/admin/categorias/{id}', [CategoryController::class, 'update']);
$router->post('/admin/categorias/{id}/toggle', [CategoryController::class, 'toggle']);
$router->post('/admin/categorias/{id}/eliminar', [CategoryController::class, 'delete']);

$router->get('/admin/condiciones', [ConditionController::class, 'index']);
$router->post('/admin/condiciones/inscripcion-anual', [ConditionController::class, 'updateRegistrationConfig']);
$router->post('/admin/condiciones', [ConditionController::class, 'store']);
$router->post('/admin/condiciones/{id}', [ConditionController::class, 'update']);
$router->post('/admin/condiciones/{id}/eliminar', [ConditionController::class, 'delete']);

$router->get('/admin/historial', [HistoryController::class, 'index']);
$router->get('/admin/historial/exportar', [HistoryController::class, 'exportCsv']);
$router->get('/admin/facturacion', [HistoryController::class, 'billingIndex']);
$router->post('/admin/facturacion/ejecutar', [HistoryController::class, 'runBilling']);
$router->post('/admin/facturacion/renovar-inscripcion', [HistoryController::class, 'runAnnualRegistration']);

$router->get('/admin/recibos/{id}/pdf', [ReceiptController::class, 'downloadPdf']);
$router->post('/admin/recibos/{id}/reenviar', [ReceiptController::class, 'resendEmail']);

// --- Gestión de Usuarios y Datos Bancarios (Exclusivo Master) ---
$router->get('/admin/usuarios', [UserController::class, 'index']);
$router->post('/admin/usuarios', [UserController::class, 'store']);
$router->post('/admin/usuarios/datos-bancarios', [UserController::class, 'updateBankConfig']);
$router->post('/admin/usuarios/{id}', [UserController::class, 'update']);
$router->post('/admin/usuarios/{id}/toggle', [UserController::class, 'toggle']);
$router->post('/admin/usuarios/{id}/password', [UserController::class, 'resetPassword']);

$router->dispatch();
