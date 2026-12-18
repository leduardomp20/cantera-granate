<?php
/**
 * Archivo de configuracion de plantilla para HostingSSI (cPanel).
 * Copiar o editar config/config.php con las credenciales reales de MySQL y SMTP.
 */
return [
    'app' => [
        'name' => 'Cantera Granate Carabobo FC',
        'subtitle' => 'Sistema de Gestión y Registro de Pagos',
        // Dejar vacio ('') para autodeteccion desde SCRIPT_NAME.
        // Si se despliega en subcarpeta fija, puede indicarse p.ej. '/academia'
        'base_url' => '',
        'timezone' => 'America/Caracas',
        'debug' => false,
        'club_rif' => 'J-30123456-7',
        'club_address' => 'Complejo Deportivo Misael Delgado, Valencia, Edo. Carabobo',
        'club_phone' => '+58 (241) 824-0000',
        'club_email' => 'canteragranate@carabobofc.org',
        'club_web' => 'https://carabobofc.org/',
    ],
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'academia_carabobofc',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'smtp' => [
        'enabled' => true,
        'host' => 'mail.tudominio.com',
        'port' => 465, // 465 (ssl) o 587 (tls)
        'encryption' => 'ssl', // 'ssl', 'tls' o ''
        'username' => 'pagos@tudominio.com',
        'password' => 'CAMBIAR_CLAVE_SMTP',
        'from_email' => 'pagos@tudominio.com',
        'from_name' => 'Cantera Granate Carabobo FC - Administración',
        'timeout' => 15,
    ],
    'security' => [
        'session_name' => 'CARABOBO_ACAD_SESS',
        'session_lifetime_seconds' => 1800, // 30 minutos por inactividad
        'max_upload_bytes' => 5242880, // 5 MB
        'login_max_attempts' => 5,
        'login_lockout_seconds' => 600,
    ],
    'paths' => [
        'uploads_comprobantes' => __DIR__ . '/../uploads/comprobantes',
        'recibos_pdf' => __DIR__ . '/../storage/recibos',
        'logs' => __DIR__ . '/../storage/logs',
    ],
];
