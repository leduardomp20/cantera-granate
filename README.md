# Sistema Web de Gestión y Registro de Pagos — Cantera Granate Carabobo FC

Aplicación web MVC en **PHP 8.2+ nativo + PDO + MySQL/MariaDB + Tailwind CSS + Vanilla JS**, diseñada específicamente para desplegarse sin fricción en hosting compartido **HostingSSI (cPanel)** sin requerir Composer ni Node.js en producción.

---

## Fases Implementadas

1. **Arquitectura y Base de Datos (`docs/arquitectura_erd.md`, `database/schema.sql`)**:
   - Modelo relacional 1:N (`representantes` → `alumnos` → `cuentas_por_cobrar`) y estructura Maestro-Detalle (`pagos` → `pago_detalles`).
   - Tasa bimoneda congelada por transacción (`tasa_aplicada`, `monto_bs`, `monto_usd`).
   - Control estricto de referencia duplicada (`referencia_activa UNIQUE`) con liberación automática al rechazar un pago.
2. **Autenticación, Roles y Seguridad (`app/Core/`, `app/Controllers/AuthController.php`, `UserController.php`)**:
   - Hashing con `PASSWORD_ARGON2ID` (fallback `PASSWORD_BCRYPT`).
   - Sesiones seguras (`httponly`, `samesite=Lax`, regeneración de ID, expiración a los 30 min).
   - Protección SQL Injection (PDO `EMULATE_PREPARES => false`), XSS (`e()`), CSRF en todos los formularios y fetch API.
   - Validación real de archivos subidos (`finfo` + *magic bytes* JPG/PNG/PDF, máx. 5 MB, nombres hash, `.htaccess` anti-ejecución y streaming autenticado).
3. **Panel Administrativo y Master (`app/Views/admin/`)**:
   - Dashboard financiero (recaudado del mes, pendiente por cobrar, tasa del día en vivo, filtro de solventes vs morosos).
   - Verificación de pagos pendientes con visor modal de comprobante y desglose por hijo.
   - Registro de Pago Manual / Caja con emisión instantánea de recibo.
   - Nuevos Ingresos inteligente (autocompleta representante existente por cédula para añadir nuevos hijos).
   - CRUD de Condiciones y Tarifas USD + Historial de pagos aprobados con exportación CSV/Excel + Gestión de usuarios (Master).
4. **Portal Público de Representantes (`app/Views/portal/`)**:
   - Acceso validado por Cédula (bloquea spam).
   - Selección multi-hijo y abonos parciales/totales con suma automática.
   - Calculadora bimoneda en tiempo real, previsualización de comprobante y verificador de autenticidad de recibos.
5. **Recibos PDF, SMTP y Cron Job (`app/Services/PdfReceiptGenerator.php`, `SmtpMailer.php`, `cron/facturacion_mensual.php`)**:
   - Generador PDF nativo con identidad Carabobo FC (`#7A1C24`, `#5E1219`, `#C5A059`, `#111111`), numeración correlativa (`REC-0001`) y tabla desglosada.
   - Cliente SMTP nativo SSL/STARTTLS (y soporte automático si se instala PHPMailer vía Composer).
   - Script Cron Job idempotente para el día 1 de cada mes.

---

## Guía de Despliegue en HostingSSI (cPanel)

### 1. Subir Archivos
1. Comprima el contenido del proyecto en un `.zip` y súbalo mediante el **Administrador de Archivos** de cPanel a `public_html/` (o a la carpeta de su subdominio).
2. Descomprima el archivo verificando que el `.htaccess` raíz quede en la misma carpeta que `index.php`.
3. Verifique permisos de escritura (`750` o `755`) en:
   - `uploads/comprobantes/`
   - `storage/recibos/`
   - `storage/logs/`

### 2. Crear e Importar Base de Datos (phpMyAdmin)
1. En cPanel → **Bases de datos MySQL**, cree una base de datos (ej. `usuario_academia`), un usuario MySQL y asígnele **Todos los Privilegios**.
2. Abra **phpMyAdmin**, seleccione su nueva base de datos y vaya a la pestaña **Importar**.
3. Importe `database/schema.sql`.
4. *(Opcional para pruebas)* Importe `database/seed_demo.sql` si desea familias y cuotas de demostración (ej. cédula `V-16450890`).

### 3. Configurar `config/config.php`
Edite `config/config.php` con sus datos de cPanel:
```php
'db' => [
    'host' => 'localhost',
    'name' => 'usuario_academia',
    'user' => 'usuario_db',
    'pass' => 'CLAVE_SEGURA',
],
'smtp' => [
    'enabled' => true,
    'host' => 'mail.tudominio.com',
    'port' => 465,
    'encryption' => 'ssl',
    'username' => 'pagos@tudominio.com',
    'password' => 'CLAVE_CORREO',
    'from_email' => 'pagos@tudominio.com',
],
```

### 4. Crear el Primer Usuario Master
1. Visite `https://tudominio.com/login` o `https://tudominio.com/setup`.
2. Como la tabla `usuarios` inicia vacía por seguridad, el sistema mostrará el asistente único para crear la cuenta **Master**.
3. Una vez creada, `/setup` quedará bloqueado permanentemente (HTTP 404).

### 5. Configurar el Cron Job Mensual en cPanel
En cPanel → **Trabajos de Cron (Cron Jobs)**, agregue una tarea para el día 1 de cada mes (`5 0 1 * *`):
```bash
/usr/local/bin/php /home/TU_USUARIO_CPANEL/public_html/cron/facturacion_mensual.php >> /dev/null 2>&1
```
*(Puede probar y monitorear este motor también desde el módulo **Facturación Mensual** dentro del Panel Administrativo).*
