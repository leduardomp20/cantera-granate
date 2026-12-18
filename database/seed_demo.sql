-- ============================================================================
-- DATOS DE PRUEBA (Opcional - Importar despues de schema.sql para testing)
-- ============================================================================

USE `academia_carabobofc`;

-- Representantes de ejemplo (Familia multi-hijo y familia individual)
INSERT INTO `representantes` (`cedula`, `nombre_completo`, `telefono`, `email`, `direccion`, `activo`) VALUES
('V-16450890', 'Carlos Eduardo Mendoza', '0414-4201122', 'cmendoza.ejemplo@correo.com', 'Urb. Prebo, Valencia, Edo. Carabobo', 1),
('V-18920341', 'María Gabriela Silva', '0412-5558899', 'msilva.ejemplo@correo.com', 'Naguanagua, Edo. Carabobo', 1),
('V-14330210', 'José Gregorio Ramírez', '0424-4093344', 'jramirez.ejemplo@correo.com', 'San Diego, Edo. Carabobo', 1)
ON DUPLICATE KEY UPDATE `nombre_completo` = VALUES(`nombre_completo`);

-- Alumnos de ejemplo (Carlos tiene 2 hijos en diferentes categorias y condiciones)
INSERT INTO `alumnos` (`representante_id`, `categoria_id`, `condicion_id`, `nombre_completo`, `cedula_escolar`, `fecha_nacimiento`, `fecha_inscripcion`, `activo`)
SELECT r.id, c.id, co.id, 'Santiago Andrés Mendoza', 'CE-2018-001', '2018-04-12', DATE_SUB(CURDATE(), INTERVAL 16 MONTH), 1
FROM `representantes` r
JOIN `categorias` c ON c.nombre = 'Sub-8'
JOIN `condiciones` co ON co.nombre = 'Regular'
WHERE r.cedula = 'V-16450890'
AND NOT EXISTS (SELECT 1 FROM `alumnos` WHERE `cedula_escolar` = 'CE-2018-001');

INSERT INTO `alumnos` (`representante_id`, `categoria_id`, `condicion_id`, `nombre_completo`, `cedula_escolar`, `fecha_nacimiento`, `fecha_inscripcion`, `activo`)
SELECT r.id, c.id, co.id, 'Mateo Alejandro Mendoza', 'CE-2014-002', '2014-09-25', DATE_SUB(CURDATE(), INTERVAL 10 MONTH), 1
FROM `representantes` r
JOIN `categorias` c ON c.nombre = 'Sub-12'
JOIN `condiciones` co ON co.nombre = 'Descuento Hermanos'
WHERE r.cedula = 'V-16450890'
AND NOT EXISTS (SELECT 1 FROM `alumnos` WHERE `cedula_escolar` = 'CE-2014-002');

INSERT INTO `alumnos` (`representante_id`, `categoria_id`, `condicion_id`, `nombre_completo`, `cedula_escolar`, `fecha_nacimiento`, `fecha_inscripcion`, `activo`)
SELECT r.id, c.id, co.id, 'Luciana Sofía Silva', 'CE-2016-003', '2016-02-18', DATE_SUB(CURDATE(), INTERVAL 6 MONTH), 1
FROM `representantes` r
JOIN `categorias` c ON c.nombre = 'Femenino'
JOIN `condiciones` co ON co.nombre = 'Media Beca'
WHERE r.cedula = 'V-18920341'
AND NOT EXISTS (SELECT 1 FROM `alumnos` WHERE `cedula_escolar` = 'CE-2016-003');

INSERT INTO `alumnos` (`representante_id`, `categoria_id`, `condicion_id`, `nombre_completo`, `cedula_escolar`, `fecha_nacimiento`, `fecha_inscripcion`, `activo`)
SELECT r.id, c.id, co.id, 'Sebastián José Ramírez', 'CE-2012-004', '2012-11-05', DATE_SUB(CURDATE(), INTERVAL 3 MONTH), 1
FROM `representantes` r
JOIN `categorias` c ON c.nombre = 'Sub-14'
JOIN `condiciones` co ON co.nombre = 'Becado 100%'
WHERE r.cedula = 'V-14330210'
AND NOT EXISTS (SELECT 1 FROM `alumnos` WHERE `cedula_escolar` = 'CE-2012-004');

-- Cuotas del mes actual (si no existen)
INSERT IGNORE INTO `cuentas_por_cobrar`
(`representante_id`, `alumno_id`, `condicion_id`, `tipo_cargo`, `clave_unicidad`, `periodo_anio`, `periodo_mes`, `concepto`, `monto_usd`, `monto_pagado_usd`, `estado`, `fecha_emision`, `fecha_vencimiento`)
SELECT
  a.representante_id,
  a.id,
  a.condicion_id,
  'mensualidad',
  CONCAT('M-', a.id, '-', YEAR(CURDATE()), '-', MONTH(CURDATE())),
  YEAR(CURDATE()),
  MONTH(CURDATE()),
  CONCAT('Mensualidad ', DATE_FORMAT(CURDATE(), '%m/%Y'), ' - ', co.nombre),
  co.tarifa_usd,
  0.00,
  IF(co.tarifa_usd <= 0, 'exonerado', 'pendiente'),
  DATE_FORMAT(CURDATE(), '%Y-%m-01'),
  DATE_FORMAT(CURDATE(), '%Y-%m-05')
FROM `alumnos` a
JOIN `condiciones` co ON co.id = a.condicion_id
WHERE a.activo = 1;
