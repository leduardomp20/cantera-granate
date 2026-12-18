-- ============================================================================
-- MIGRACION INCREMENTAL SIN PERDIDA DE DATOS — CANTERA GRANATE CARABOBO FC
-- Importar en phpMyAdmin sobre la base de datos existente (academia_carabobofc)
-- Incluye:
--   1) Saldo a Favor en representantes + tabla movimientos_saldo_favor + excedente en pagos
--   2) Cargos Manuales Extras en cuentas_por_cobrar (representante_id, alumno_id NULL, extra_manual)
--   3) Fecha de Inscripcion (fecha_inscripcion) en alumnos con backfill desde created_at
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "-04:00";

-- ----------------------------------------------------------------------------
-- 1. SALDO A FAVOR (EXCEDENTES DE PAGO Y AUDITORIA CONTABLE)
-- ----------------------------------------------------------------------------
ALTER TABLE `representantes`
  ADD COLUMN `saldo_favor_usd` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `direccion`;

ALTER TABLE `pagos`
  ADD COLUMN `excedente_favor_usd` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `monto_usd`;

-- ----------------------------------------------------------------------------
-- 2. CARGOS MANUALES EXTRAS EN CUENTAS POR COBRAR
-- ----------------------------------------------------------------------------
-- Agregar representante_id, creado_por y clave_unicidad
ALTER TABLE `cuentas_por_cobrar`
  ADD COLUMN `representante_id` INT UNSIGNED NULL DEFAULT NULL AFTER `id`,
  ADD COLUMN `creado_por` INT UNSIGNED NULL DEFAULT NULL AFTER `condicion_id`,
  ADD COLUMN `clave_unicidad` VARCHAR(60) NULL DEFAULT NULL AFTER `tipo_cargo`;

-- Backfill de representante_id y clave_unicidad para registros existentes
UPDATE `cuentas_por_cobrar` cxc
JOIN `alumnos` a ON a.id = cxc.alumno_id
SET cxc.representante_id = a.representante_id,
    cxc.clave_unicidad = CASE
      WHEN cxc.tipo_cargo = 'inscripcion_anual' THEN CONCAT('I-', cxc.alumno_id, '-', cxc.periodo_anio)
      ELSE CONCAT('M-', cxc.alumno_id, '-', cxc.periodo_anio, '-', cxc.periodo_mes)
    END
WHERE cxc.representante_id IS NULL;

-- Permitir alumno_id y condicion_id NULL (para cargos manuales generales del representante),
-- ampliar ENUM tipo_cargo e indexar correctamente antes de retirar el indice anterior
ALTER TABLE `cuentas_por_cobrar`
  MODIFY COLUMN `representante_id` INT UNSIGNED NOT NULL,
  MODIFY COLUMN `alumno_id` INT UNSIGNED NULL DEFAULT NULL,
  MODIFY COLUMN `condicion_id` INT UNSIGNED NULL DEFAULT NULL,
  MODIFY COLUMN `tipo_cargo` ENUM('mensualidad', 'inscripcion_anual', 'extra_manual') NOT NULL DEFAULT 'mensualidad',
  ADD KEY `idx_cxc_rep` (`representante_id`, `estado`),
  ADD KEY `idx_cxc_alumno` (`alumno_id`),
  ADD UNIQUE KEY `uq_cxc_clave_unicidad` (`clave_unicidad`),
  ADD CONSTRAINT `fk_cxc_representante` FOREIGN KEY (`representante_id`) REFERENCES `representantes` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cxc_creado_por` FOREIGN KEY (`creado_por`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- Retirar la restriccion unica antigua para permitir multiples cargos extra_manual en el mismo mes
ALTER TABLE `cuentas_por_cobrar`
  DROP INDEX `uq_cxc_alumno_tipo_periodo`;

-- Permitir alumno_id NULL en pago_detalles cuando se paga un cargo manual general
ALTER TABLE `pago_detalles`
  MODIFY COLUMN `alumno_id` INT UNSIGNED NULL DEFAULT NULL;

-- Tabla de auditoria contable de movimientos de saldo a favor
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

-- ----------------------------------------------------------------------------
-- 3. FECHA DE INSCRIPCION EN ALUMNOS (Preservando registros existentes)
-- ----------------------------------------------------------------------------
ALTER TABLE `alumnos`
  ADD COLUMN `fecha_inscripcion` DATE NULL DEFAULT NULL AFTER `fecha_nacimiento`;

UPDATE `alumnos`
SET `fecha_inscripcion` = DATE(`created_at`)
WHERE `fecha_inscripcion` IS NULL;

ALTER TABLE `alumnos`
  MODIFY COLUMN `fecha_inscripcion` DATE NOT NULL;
