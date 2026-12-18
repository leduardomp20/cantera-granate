# Arquitectura del Sistema y Diagrama Entidad-Relación (ERD)
## Sistema Web de Gestión y Registro de Pagos — Cantera Granate Carabobo FC

---

## 1. Arquitectura General (MVC Nativo PHP 8.2+ para HostingSSI / cPanel)

El sistema está diseñado bajo el patrón **Model-View-Controller (MVC)** en PHP 8.2+ nativo sin dependencias obligatorias de Composer, lo que permite un despliegue directo vía FTP o Administrador de Archivos de cPanel en HostingSSI (`public_html/` o subdirectorio/subdominio).

```text
proyecto-academia-carabobofc/
├── index.php                     # Front Controller y tabla de rutas limpias
├── .htaccess                     # RewriteEngine, cabeceras de seguridad, bloqueo de archivos sensibles
├── config/
│   ├── config.php                # Configuración de BD, SMTP, seguridad y app
│   ├── config.example.php        # Plantilla de configuración
│   └── .htaccess                 # Denegación total HTTP
├── app/
│   ├── Core/                     # Database (PDO), Router, Auth, Session, Csrf, Validator, View, Helpers
│   ├── Controllers/              # PortalController, AuthController, DashboardController, etc.
│   ├── Models/                   # Modelos PDO con consultas preparadas
│   ├── Services/                 # PaymentAllocationService, BillingService, CreditBalanceService, PdfReceiptGenerator, SmtpMailer, FileUploadService, ExcelExportService, BulkImportService
│   ├── Views/                    # Layouts (public, admin), auth, portal, admin, emails
│   └── .htaccess                 # Denegación total HTTP
├── assets/
│   ├── css/app.css               # Tema oficial Carabobo FC (#7A1C24, #5E1219, #C5A059, #111111)
│   ├── js/app.js                 # Utilitarios globales, Toasts, Fetch con CSRF, formateadores
│   ├── js/portal.js              # Portal de Representantes: validación cédula, multi-hijo, calculadora bimoneda
│   ├── js/admin.js               # Panel Admin: filtros, verificación modal, caja, nuevos ingresos, cargos manuales
│   └── img/escudo-carabobo.svg   # Escudo vectorial institucional
├── database/
│   ├── schema.sql                # Script SQL completo para importar en phpMyAdmin
│   ├── seed_demo.sql             # Datos de prueba realistas (familias multi-hijo, cuotas, pagos)
│   ├── migracion_saldo_cargos_fecha.sql # Migración incremental (saldo a favor, cargos extras, fecha inscripción)
│   ├── migracion_saldo_aplicacion_rol_ingresos.sql # Migración incremental (aplicar saldo en caja + rol ingresos)
│   └── .htaccess                 # Denegación total HTTP
├── cron/
│   ├── facturacion_mensual.php   # Script Cron Job (día 1 de cada mes)
│   └── .htaccess                 # Denegación total HTTP (solo ejecución CLI)
├── storage/
│   ├── recibos/                  # PDFs oficiales generados (REC-0001.pdf, ...)
│   ├── logs/                     # Bitácora de errores, SMTP y cron
│   └── .htaccess                 # Denegación total HTTP
└── uploads/
    └── comprobantes/             # Comprobantes subidos con nombre hash aleatorio
        └── .htaccess             # Bloqueo estricto de ejecución PHP/scripts y acceso directo
```

---

## 2. Diagrama Entidad-Relación (ERD)

```mermaid
erDiagram
    USUARIOS {
        int id PK
        varchar nombre
        varchar email UK
        varchar password_hash
        enum rol "master | admin | ingresos"
        tinyint activo
        datetime ultimo_acceso
    }

    TASAS_CAMBIO {
        int id PK
        decimal tasa_bs_usd "14,4"
        varchar fuente
        int usuario_id FK
        datetime created_at
    }

    CATEGORIAS {
        int id PK
        varchar nombre UK
        varchar descripcion
        smallint orden
        tinyint activo
    }

    CONDICIONES {
        int id PK
        varchar nombre UK
        varchar descripcion
        decimal tarifa_usd "10,2"
        tinyint activo
    }

    REPRESENTANTES {
        int id PK
        varchar cedula UK
        varchar nombre_completo
        varchar telefono
        varchar email
        varchar direccion
        decimal saldo_favor_usd "10,2"
        tinyint activo
    }

    ALUMNOS {
        int id PK
        int representante_id FK
        int categoria_id FK
        int condicion_id FK
        varchar nombre_completo
        varchar cedula_escolar UK
        date fecha_nacimiento
        date fecha_inscripcion
        tinyint activo
    }

    CUENTAS_POR_COBRAR {
        int id PK
        int representante_id FK
        int alumno_id "FK NULL"
        int condicion_id "FK NULL"
        enum tipo_cargo "mensualidad | inscripcion_anual | extra_manual"
        smallint periodo_anio
        tinyint periodo_mes
        varchar clave_unicidad UK
        varchar concepto
        decimal monto_usd "10,2"
        decimal monto_pagado_usd "10,2"
        enum estado "pendiente | parcial | pagado | exonerado | anulado"
        int creado_por "FK NULL"
        date fecha_emision
        date fecha_vencimiento
    }

    PAGOS {
        int id PK
        int representante_id FK
        int usuario_registro_id FK
        int usuario_verifico_id FK
        enum origen "portal | caja"
        enum metodo_pago "pago_movil | transferencia | efectivo_usd | efectivo_bs | saldo_favor"
        varchar banco_emisor
        varchar referencia
        varchar referencia_activa UK
        enum moneda_pago "BS | USD"
        decimal tasa_aplicada "14,4"
        decimal monto_bs "14,2"
        decimal monto_usd "10,2"
        decimal saldo_favor_aplicado_usd "10,2"
        decimal excedente_favor_usd "10,2"
        varchar email_notificacion
        varchar comprobante_path
        enum estado "pendiente | aprobado | rechazado"
        varchar motivo_rechazo
        date fecha_pago
        datetime fecha_verificacion
    }

    PAGO_DETALLES {
        int id PK
        int pago_id FK
        int cuenta_por_cobrar_id FK
        int alumno_id "FK NULL"
        decimal monto_aplicado_usd "10,2"
        decimal monto_aplicado_bs "14,2"
        tinyint es_abono
    }

    MOVIMIENTOS_SALDO_FAVOR {
        int id PK
        int representante_id FK
        enum tipo "credito | debito"
        decimal monto_usd "10,2"
        int pago_id "FK NULL"
        int cargo_id "FK NULL"
        varchar descripcion
        datetime created_at
    }

    RECIBOS {
        int id PK
        int pago_id FK
        int numero_correlativo UK
        varchar codigo_recibo UK
        varchar codigo_verificacion UK
        varchar pdf_path
        tinyint enviado_email
        datetime fecha_envio_email
        varchar error_email
    }

    CRON_LOGS {
        int id PK
        varchar tarea
        smallint periodo_anio
        tinyint periodo_mes
        int generados
        int omitidos
        int exonerados
        text detalle
    }

    CONFIGURACION_BANCARIA {
        tinyint id PK
        varchar pm_banco
        varchar pm_codigo_banco
        varchar pm_rif
        varchar pm_telefono
        varchar tr_banco
        varchar tr_tipo_cuenta
        varchar tr_numero_cuenta
        varchar tr_titular
        varchar tr_rif
        int usuario_id FK
    }

    CONFIGURACION_INSCRIPCION {
        tinyint id PK
        decimal tarifa_inscripcion_usd "10,2"
        tinyint mes_renovacion
        tinyint activo
        int usuario_id FK
    }

    USUARIOS ||--o{ TASAS_CAMBIO : "actualiza"
    USUARIOS ||--o{ PAGOS : "registra_o_verifica"
    REPRESENTANTES ||--o{ ALUMNOS : "representa (1:N)"
    CATEGORIAS ||--o{ ALUMNOS : "clasifica (1:N)"
    CONDICIONES ||--o{ ALUMNOS : "asigna tarifa (1:N)"
    CONDICIONES ||--o{ CUENTAS_POR_COBRAR : "tarifa historica"
    ALUMNOS ||--o{ CUENTAS_POR_COBRAR : "genera cuotas (1:N)"
    REPRESENTANTES ||--o{ PAGOS : "emite pagos (1:N)"
    PAGOS ||--o{ PAGO_DETALLES : "desglosa (1:N)"
    CUENTAS_POR_COBRAR ||--o{ PAGO_DETALLES : "recibe abonos (1:N)"
    ALUMNOS ||--o{ PAGO_DETALLES : "beneficia"
    REPRESENTANTES ||--o{ MOVIMIENTOS_SALDO_FAVOR : "saldo a favor (1:N)"
    PAGOS ||--o| RECIBOS : "emite (1:1)"
```

---

## 3. Reglas de Negocio Clave Garantizadas por el Esquema

1. **Soporte Multi-Hijo (1:N):**
   - Cada `representante` se identifica por su `cedula` única (`V-12345678`, `E-12345678`, `J-...`).
   - Puede tener $N$ `alumnos` en distintas `categorias` y con diferentes `condiciones` (ej. un hijo en Sub-8 `Regular` y otro en Sub-12 `Descuento Hermanos`).
2. **Bimoneda y Congelamiento de Tasa:**
   - La tarifa base mensual reside en `condiciones.tarifa_usd`.
   - El administrador registra la tasa oficial en `tasas_cambio` (historial inmutable; la última fila es la vigente).
   - Al registrar un pago en `pagos`, se congela `tasa_aplicada`, `monto_bs` y `monto_usd`, así como `monto_aplicado_usd` y `monto_aplicado_bs` en cada línea de `pago_detalles`. Modificar la tasa en días posteriores nunca altera pagos históricos.
3. **Pagos Consolidados (Maestro-Detalle) y Abonos Parciales:**
   - Un único registro en `pagos` (con un solo comprobante y una sola referencia bancaria) agrupa múltiples filas en `pago_detalles`, cada una apuntando a una cuota específica en `cuentas_por_cobrar` y a su `alumno_id`.
   - Se permiten pagos totales o abonos parciales: al aprobar el pago, el servicio transaccional suma `monto_aplicado_usd` a `cuentas_por_cobrar.monto_pagado_usd` usando bloqueo pesimista (`SELECT ... FOR UPDATE`) y actualiza el estado a `pagado` o `parcial`.
4. **Control de Referencias Duplicadas con Reintento tras Rechazo:**
   - Para pagos electrónicos (`pago_movil`, `transferencia`) se exige referencia de 6 dígitos.
   - La columna `referencia_activa` posee restricción `UNIQUE`. Cuando un pago está `pendiente` o `aprobado`, `referencia_activa = referencia`. Si el administrador rechaza el pago, `referencia_activa` pasa a `NULL`, permitiendo al representante corregir y reenviar el reporte sin dejar rastro duplicado en pagos válidos.
5. **Facturación Mensual, Cargos Extras e Idempotencia:**
   - La columna `clave_unicidad` (`UNIQUE`, `NULL` permitido para cargos extras manuales) en `cuentas_por_cobrar` impide duplicar mensualidades (`M-{alumno}-{año}-{mes}`) o inscripciones anuales (`I-{alumno}-{año}`), permitiendo múltiples cargos manuales (`extra_manual`, ligados a un alumno o generales del representante).
   - Alumnos cuya condición tiene `tarifa_usd = 0.00` (ej. `Becado 100%`) se registran automáticamente con estado `exonerado`.
6. **Saldo a Favor (Excedentes, Descuento Automático y Aplicación en Caja):**
   - Si un pago aprobado excede la suma de las cuotas seleccionadas, el excedente se guarda en `pagos.excedente_favor_usd` y se acredita a `representantes.saldo_favor_usd` registrando un `credito` en `movimientos_saldo_favor`.
   - Al generar nuevas mensualidades/renovaciones (Cron) o al emitir un cargo manual con compensación activa, el sistema descuenta automáticamente el crédito disponible y registra un `debito` en `movimientos_saldo_favor`.
   - En Caja Manual, un representante con `saldo_favor_usd > 0` puede aplicar su crédito total (`metodo_pago = 'saldo_favor'`, recibido en caja `$0.00`) o parcialmente en pago mixto; el monto aplicado se almacena en `pagos.saldo_favor_aplicado_usd` y se excluye del ingreso nuevo mensual del Dashboard para evitar doble contabilización.
7. **Control de Acceso por Roles (`master`, `admin`, `ingresos`):**
   - `master`: acceso total incluyendo gestión de usuarios y datos bancarios.
   - `admin`: operación financiera, cobros, verificaciones, facturación, categorías, condiciones y alumnos.
   - `ingresos` (**Operador de Ingresos**): acceso estricto al módulo **Ingresos y Alumnos**; bloqueado en menú lateral y en el middleware `Auth::requireRole` con respuesta `403` / redirección hacia `/admin/ingresos`.
