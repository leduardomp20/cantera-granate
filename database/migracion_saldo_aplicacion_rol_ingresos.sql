-- ============================================================================
-- MIGRACION INCREMENTAL SIN PERDIDA DE DATOS — CANTERA GRANATE CARABOBO FC
-- Importar en phpMyAdmin sobre la base de datos existente (academia_carabobofc)
-- Incluye:
--   1) Soporte para aplicar Saldo a Favor existente en Caja (metodo 'saldo_favor'
--      y columna pagos.saldo_favor_aplicado_usd para evitar doble contabilizacion)
--   2) Tercer rol de usuario 'ingresos' (Operador de Ingresos) en tabla usuarios
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "-04:00";

-- Nota: Si importa en HostingSSI/cPanel sobre una BD con prefijo distinto,
-- omita USE o seleccione su base de datos previamente en phpMyAdmin.
USE `academia_carabobofc`;

-- ----------------------------------------------------------------------------
-- 1. AMPLIAR ENUM DE ROLES EN USUARIOS ('ingresos' = Operador de Ingresos)
-- ----------------------------------------------------------------------------
ALTER TABLE `usuarios`
  MODIFY COLUMN `rol` ENUM('master', 'admin', 'ingresos') NOT NULL DEFAULT 'admin';

-- ----------------------------------------------------------------------------
-- 2. AMPLIAR METODO DE PAGO Y REGISTRAR SALDO A FAVOR APLICADO EN PAGOS
-- ----------------------------------------------------------------------------
ALTER TABLE `pagos`
  MODIFY COLUMN `metodo_pago` ENUM('pago_movil', 'transferencia', 'efectivo_usd', 'efectivo_bs', 'saldo_favor') NOT NULL;

SET @col_exists := (
  SELECT COUNT(*)
  FROM `INFORMATION_SCHEMA`.`COLUMNS`
  WHERE `TABLE_SCHEMA` = DATABASE()
    AND `TABLE_NAME` = 'pagos'
    AND `COLUMN_NAME` = 'saldo_favor_aplicado_usd'
);

SET @sql_add_col := IF(
  @col_exists = 0,
  'ALTER TABLE `pagos` ADD COLUMN `saldo_favor_aplicado_usd` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `monto_usd`',
  'SELECT "Columna pagos.saldo_favor_aplicado_usd ya existe" AS info'
);

PREPARE stmt_add_col FROM @sql_add_col;
EXECUTE stmt_add_col;
DEALLOCATE PREPARE stmt_add_col;
