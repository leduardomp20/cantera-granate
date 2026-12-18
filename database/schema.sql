-- ============================================================================
-- SISTEMA WEB DE GESTION Y REGISTRO DE PAGOS - CANTERA GRANATE CARABOBO FC
-- Motor: MySQL 8.0+ / MariaDB 10.4+ (Compatible con phpMyAdmin / HostingSSI)
-- Codificacion: utf8mb4_unicode_ci
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "-04:00";

CREATE DATABASE IF NOT EXISTS `academia_carabobofc`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `academia_carabobofc`;

-- ----------------------------------------------------------------------------
-- 1. USUARIOS DEL SISTEMA (Master / Admin / Operador de Ingresos)
-- Nota: Por seguridad, el primer usuario Master se crea desde /setup al iniciar.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `rol` ENUM('master', 'admin', 'ingresos') NOT NULL DEFAULT 'admin',
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `ultimo_acceso` DATETIME NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_usuarios_email` (`email`),
  KEY `idx_usuarios_rol_activo` (`rol`, `activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. HISTORIAL DE TASAS DE CAMBIO (Bs / USD)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tasas_cambio` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tasa_bs_usd` DECIMAL(14,4) NOT NULL,
  `fuente` VARCHAR(80) NOT NULL DEFAULT 'BCV / Oficial',
  `usuario_id` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tasas_created` (`created_at`),
  CONSTRAINT `fk_tasas_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. CATEGORIAS DEPORTIVAS
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categorias` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(60) NOT NULL,
  `descripcion` VARCHAR(180) NULL DEFAULT NULL,
  `orden` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categorias_nombre` (`nombre`),
  KEY `idx_categorias_orden` (`orden`, `activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. CONDICIONES DE INSCRIPCION Y TARIFAS MENSUALES EN USD
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `condiciones` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(80) NOT NULL,
  `descripcion` VARCHAR(220) NULL DEFAULT NULL,
  `tarifa_usd` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_condiciones_nombre` (`nombre`),
  KEY `idx_condiciones_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. REPRESENTANTES (Identificados por Cedula unica)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `representantes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cedula` VARCHAR(20) NOT NULL,
  `nombre_completo` VARCHAR(150) NOT NULL,
  `telefono` VARCHAR(30) NOT NULL,
  `email` VARCHAR(160) NULL DEFAULT NULL,
  `direccion` VARCHAR(255) NULL DEFAULT NULL,
  `saldo_favor_usd` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_representantes_cedula` (`cedula`),
  KEY `idx_representantes_nombre` (`nombre_completo`),
  KEY `idx_representantes_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. ALUMNOS (Relacion 1:N con Representantes, Categorias y Condiciones)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `alumnos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `representante_id` INT UNSIGNED NOT NULL,
  `categoria_id` INT UNSIGNED NOT NULL,
  `condicion_id` INT UNSIGNED NOT NULL,
  `nombre_completo` VARCHAR(150) NOT NULL,
  `cedula_escolar` VARCHAR(30) NOT NULL,
  `fecha_nacimiento` DATE NULL DEFAULT NULL,
  `fecha_inscripcion` DATE NOT NULL,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_alumnos_cedula_escolar` (`cedula_escolar`),
  KEY `idx_alumnos_rep` (`representante_id`, `activo`),
  KEY `idx_alumnos_cat` (`categoria_id`),
  KEY `idx_alumnos_cond` (`condicion_id`),
  CONSTRAINT `fk_alumnos_representante` FOREIGN KEY (`representante_id`) REFERENCES `representantes` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_alumnos_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_alumnos_condicion` FOREIGN KEY (`condicion_id`) REFERENCES `condiciones` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. CUENTAS POR COBRAR (Mensualidades, Inscripcion Anual y Cargos Manuales)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cuentas_por_cobrar` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `representante_id` INT UNSIGNED NOT NULL,
  `alumno_id` INT UNSIGNED NULL DEFAULT NULL,
  `condicion_id` INT UNSIGNED NULL DEFAULT NULL,
  `creado_por` INT UNSIGNED NULL DEFAULT NULL,
  `tipo_cargo` ENUM('mensualidad', 'inscripcion_anual', 'extra_manual') NOT NULL DEFAULT 'mensualidad',
  `clave_unicidad` VARCHAR(60) NULL DEFAULT NULL,
  `periodo_anio` SMALLINT UNSIGNED NOT NULL,
  `periodo_mes` TINYINT UNSIGNED NOT NULL,
  `concepto` VARCHAR(160) NOT NULL,
  `monto_usd` DECIMAL(10,2) NOT NULL,
  `monto_pagado_usd` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `estado` ENUM('pendiente', 'parcial', 'pagado', 'exonerado', 'anulado') NOT NULL DEFAULT 'pendiente',
  `fecha_emision` DATE NOT NULL,
  `fecha_vencimiento` DATE NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cxc_clave_unicidad` (`clave_unicidad`),
  KEY `idx_cxc_rep` (`representante_id`, `estado`),
  KEY `idx_cxc_alumno` (`alumno_id`),
  KEY `idx_cxc_estado` (`estado`, `periodo_anio`, `periodo_mes`),
  CONSTRAINT `fk_cxc_representante` FOREIGN KEY (`representante_id`) REFERENCES `representantes` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_cxc_alumno` FOREIGN KEY (`alumno_id`) REFERENCES `alumnos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_cxc_condicion` FOREIGN KEY (`condicion_id`) REFERENCES `condiciones` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_cxc_creado_por` FOREIGN KEY (`creado_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. PAGOS (Maestro de transaccion unica / consolidada con tasa congelada)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pagos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `representante_id` INT UNSIGNED NOT NULL,
  `usuario_registro_id` INT UNSIGNED NULL DEFAULT NULL,
  `usuario_verifico_id` INT UNSIGNED NULL DEFAULT NULL,
  `origen` ENUM('portal', 'caja') NOT NULL DEFAULT 'portal',
  `metodo_pago` ENUM('pago_movil', 'transferencia', 'efectivo_usd', 'efectivo_bs', 'saldo_favor') NOT NULL,
  `banco_emisor` VARCHAR(100) NULL DEFAULT NULL,
  `referencia` VARCHAR(20) NULL DEFAULT NULL,
  `referencia_activa` VARCHAR(20) NULL DEFAULT NULL,
  `moneda_pago` ENUM('BS', 'USD') NOT NULL DEFAULT 'BS',
  `tasa_aplicada` DECIMAL(14,4) NOT NULL,
  `monto_bs` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `monto_usd` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `saldo_favor_aplicado_usd` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `excedente_favor_usd` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `email_notificacion` VARCHAR(160) NULL DEFAULT NULL,
  `comprobante_path` VARCHAR(255) NULL DEFAULT NULL,
  `comprobante_mime` VARCHAR(80) NULL DEFAULT NULL,
  `observaciones` TEXT NULL,
  `estado` ENUM('pendiente', 'aprobado', 'rechazado') NOT NULL DEFAULT 'pendiente',
  `motivo_rechazo` VARCHAR(255) NULL DEFAULT NULL,
  `fecha_pago` DATE NOT NULL,
  `fecha_verificacion` DATETIME NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pagos_referencia_activa` (`referencia_activa`),
  KEY `idx_pagos_estado_fecha` (`estado`, `created_at`),
  KEY `idx_pagos_rep` (`representante_id`, `estado`),
  KEY `idx_pagos_referencia` (`referencia`),
  CONSTRAINT `fk_pagos_representante` FOREIGN KEY (`representante_id`) REFERENCES `representantes` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_pagos_usuario_reg` FOREIGN KEY (`usuario_registro_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_pagos_usuario_ver` FOREIGN KEY (`usuario_verifico_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. DETALLES DEL PAGO (Distribucion multi-hijo y abonos parciales/totales)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pago_detalles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pago_id` INT UNSIGNED NOT NULL,
  `cuenta_por_cobrar_id` INT UNSIGNED NOT NULL,
  `alumno_id` INT UNSIGNED NULL DEFAULT NULL,
  `monto_aplicado_usd` DECIMAL(10,2) NOT NULL,
  `monto_aplicado_bs` DECIMAL(14,2) NOT NULL,
  `es_abono` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pd_pago` (`pago_id`),
  KEY `idx_pd_cxc` (`cuenta_por_cobrar_id`),
  KEY `idx_pd_alumno` (`alumno_id`),
  CONSTRAINT `fk_pd_pago` FOREIGN KEY (`pago_id`) REFERENCES `pagos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pd_cxc` FOREIGN KEY (`cuenta_por_cobrar_id`) REFERENCES `cuentas_por_cobrar` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_pd_alumno` FOREIGN KEY (`alumno_id`) REFERENCES `alumnos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. RECIBOS OFICIALES PDF (Numeracion correlativa automatica)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `recibos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pago_id` INT UNSIGNED NOT NULL,
  `numero_correlativo` INT UNSIGNED NOT NULL,
  `codigo_recibo` VARCHAR(30) NOT NULL,
  `codigo_verificacion` VARCHAR(40) NOT NULL,
  `pdf_path` VARCHAR(255) NOT NULL,
  `enviado_email` TINYINT(1) NOT NULL DEFAULT 0,
  `fecha_envio_email` DATETIME NULL DEFAULT NULL,
  `error_email` VARCHAR(255) NULL DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_recibos_pago` (`pago_id`),
  UNIQUE KEY `uq_recibos_correlativo` (`numero_correlativo`),
  UNIQUE KEY `uq_recibos_codigo` (`codigo_recibo`),
  UNIQUE KEY `uq_recibos_verificacion` (`codigo_verificacion`),
  CONSTRAINT `fk_recibos_pago` FOREIGN KEY (`pago_id`) REFERENCES `pagos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. BITACORA DE EJECUCIONES CRON (Facturacion Mensual)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cron_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tarea` VARCHAR(80) NOT NULL,
  `periodo_anio` SMALLINT UNSIGNED NOT NULL,
  `periodo_mes` TINYINT UNSIGNED NOT NULL,
  `generados` INT UNSIGNED NOT NULL DEFAULT 0,
  `omitidos` INT UNSIGNED NOT NULL DEFAULT 0,
  `exonerados` INT UNSIGNED NOT NULL DEFAULT 0,
  `detalle` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cron_periodo` (`periodo_anio`, `periodo_mes`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. CONFIGURACION BANCARIA DE LA CANTERA (Pago Movil y Transferencia)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `configuracion_bancaria` (
  `id` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `pm_banco` VARCHAR(80) NOT NULL DEFAULT 'Banesco',
  `pm_codigo_banco` VARCHAR(10) NOT NULL DEFAULT '0134',
  `pm_rif` VARCHAR(25) NOT NULL DEFAULT 'J-30123456-7',
  `pm_telefono` VARCHAR(25) NOT NULL DEFAULT '0414-0000000',
  `tr_banco` VARCHAR(80) NOT NULL DEFAULT 'Banesco',
  `tr_tipo_cuenta` VARCHAR(40) NOT NULL DEFAULT 'Corriente',
  `tr_numero_cuenta` VARCHAR(35) NOT NULL DEFAULT '0134-0000-00-0000000000',
  `tr_titular` VARCHAR(150) NOT NULL DEFAULT 'Cantera Granate Carabobo FC',
  `tr_rif` VARCHAR(25) NOT NULL DEFAULT 'J-30123456-7',
  `usuario_id` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_bancaria_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13. CONFIGURACION DE INSCRIPCION ANUAL (Pago Unico y Renovacion Anual)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `configuracion_inscripcion` (
  `id` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `tarifa_inscripcion_usd` DECIMAL(10,2) NOT NULL DEFAULT 25.00,
  `mes_renovacion` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `usuario_id` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_inscripcion_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 14. MOVIMIENTOS DE SALDO A FAVOR (Auditoria contable credito/debito)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `movimientos_saldo_favor` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `representante_id` INT UNSIGNED NOT NULL,
  `tipo` ENUM('credito', 'debito') NOT NULL,
  `monto_usd` DECIMAL(10,2) NOT NULL,
  `pago_id` INT UNSIGNED NULL DEFAULT NULL,
  `cargo_id` INT UNSIGNED NULL DEFAULT NULL,
  `descripcion` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_msf_rep_fecha` (`representante_id`, `created_at`),
  CONSTRAINT `fk_msf_representante` FOREIGN KEY (`representante_id`) REFERENCES `representantes` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_msf_pago` FOREIGN KEY (`pago_id`) REFERENCES `pagos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_msf_cargo` FOREIGN KEY (`cargo_id`) REFERENCES `cuentas_por_cobrar` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- CATALOGOS BASE INICIALES (Categorias, Condiciones y Tasa de Cambio Inicial)
-- ============================================================================

INSERT INTO `categorias` (`nombre`, `descripcion`, `orden`, `activo`) VALUES
('Sub-6', 'Iniciacion deportiva (5 a 6 años)', 1, 1),
('Sub-8', 'Formacion base (7 a 8 años)', 2, 1),
('Sub-10', 'Desarrollo tecnico (9 a 10 años)', 3, 1),
('Sub-12', 'Pre-competitivo (11 a 12 años)', 4, 1),
('Sub-14', 'Competitivo juvenil menor (13 a 14 años)', 5, 1),
('Sub-16', 'Competitivo juvenil (15 a 16 años)', 6, 1),
('Sub-18', 'Proyeccion reserva (17 a 18 años)', 7, 1),
('Femenino', 'Cantera Femenina Granate', 8, 1)
ON DUPLICATE KEY UPDATE `orden` = VALUES(`orden`);

INSERT INTO `condiciones` (`nombre`, `descripcion`, `tarifa_usd`, `activo`) VALUES
('Regular', 'Mensualidad estandar de la Cantera Granate Carabobo FC', 30.00, 1),
('Descuento Hermanos', 'Tarifa preferencial para 2do o 3er hermano inscrito', 20.00, 1),
('Media Beca', 'Beca parcial del 50% por merito deportivo o convenio', 15.00, 1),
('Becado 100%', 'Exoneracion total aprobada por la Direccion Deportiva', 0.00, 1)
ON DUPLICATE KEY UPDATE `tarifa_usd` = VALUES(`tarifa_usd`);

INSERT INTO `tasas_cambio` (`tasa_bs_usd`, `fuente`, `usuario_id`)
SELECT 50.0000, 'Tasa Inicial BCV (Actualizar en Panel)', NULL
WHERE NOT EXISTS (SELECT 1 FROM `tasas_cambio`);

INSERT INTO `configuracion_bancaria` (`id`, `pm_banco`, `pm_codigo_banco`, `pm_rif`, `pm_telefono`, `tr_banco`, `tr_tipo_cuenta`, `tr_numero_cuenta`, `tr_titular`, `tr_rif`)
SELECT 1, 'Banesco', '0134', 'J-30123456-7', '0414-0000000', 'Banesco', 'Corriente', '0134-0000-00-0000000000', 'Cantera Granate Carabobo FC', 'J-30123456-7'
WHERE NOT EXISTS (SELECT 1 FROM `configuracion_bancaria` WHERE `id` = 1);

INSERT INTO `configuracion_inscripcion` (`id`, `tarifa_inscripcion_usd`, `mes_renovacion`, `activo`)
SELECT 1, 25.00, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM `configuracion_inscripcion` WHERE `id` = 1);
