<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class PaymentDetail
{
    public static function byPaymentId(int $pagoId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT pd.*,
                   COALESCE(a.nombre_completo, "General / Representante") AS alumno_nombre,
                   COALESCE(a.cedula_escolar, "—") AS cedula_escolar,
                   COALESCE(c.nombre, "Cargo Extra") AS categoria_nombre,
                   COALESCE(co.nombre, "Cargo Manual") AS condicion_nombre,
                   cxc.tipo_cargo,
                   cxc.concepto,
                   cxc.periodo_anio,
                   cxc.periodo_mes,
                   cxc.monto_usd AS cuota_total_usd,
                   cxc.monto_pagado_usd AS cuota_pagado_usd,
                   cxc.estado AS cuota_estado
            FROM pago_detalles pd
            JOIN cuentas_por_cobrar cxc ON cxc.id = pd.cuenta_por_cobrar_id
            LEFT JOIN alumnos a ON a.id = pd.alumno_id
            LEFT JOIN categorias c ON c.id = a.categoria_id
            LEFT JOIN condiciones co ON co.id = cxc.condicion_id
            WHERE pd.pago_id = :pago_id
            ORDER BY alumno_nombre ASC, cxc.periodo_anio ASC, cxc.periodo_mes ASC
        ');
        $stmt->execute([':pago_id' => $pagoId]);
        return $stmt->fetchAll();
    }
}
