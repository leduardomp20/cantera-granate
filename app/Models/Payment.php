<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Payment
{
    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT p.*,
                   r.cedula AS rep_cedula, r.nombre_completo AS rep_nombre,
                   r.telefono AS rep_telefono, r.email AS rep_email,
                   u_reg.nombre AS usuario_registro_nombre,
                   u_ver.nombre AS usuario_verifico_nombre,
                   rec.id AS recibo_id, rec.codigo_recibo, rec.codigo_verificacion, rec.pdf_path, rec.enviado_email
            FROM pagos p
            JOIN representantes r ON r.id = p.representante_id
            LEFT JOIN usuarios u_reg ON u_reg.id = p.usuario_registro_id
            LEFT JOIN usuarios u_ver ON u_ver.id = p.usuario_verifico_id
            LEFT JOIN recibos rec ON rec.pago_id = p.id
            WHERE p.id = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function referenceExists(string $referencia): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT id FROM pagos WHERE referencia_activa = :ref LIMIT 1');
        $stmt->execute([':ref' => $referencia]);
        return (bool) $stmt->fetchColumn();
    }

    public static function pendingList(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('
            SELECT p.*,
                   r.cedula AS rep_cedula, r.nombre_completo AS rep_nombre, r.telefono AS rep_telefono,
                   COUNT(pd.id) AS total_items,
                   GROUP_CONCAT(DISTINCT COALESCE(a.nombre_completo, "General / Representante") ORDER BY a.nombre_completo SEPARATOR ", ") AS alumnos_resumen
            FROM pagos p
            JOIN representantes r ON r.id = p.representante_id
            LEFT JOIN pago_detalles pd ON pd.pago_id = p.id
            LEFT JOIN alumnos a ON a.id = pd.alumno_id
            WHERE p.estado = "pendiente"
            GROUP BY p.id, r.cedula, r.nombre_completo, r.telefono
            ORDER BY p.created_at ASC
        ');
        return $stmt->fetchAll();
    }

    public static function countPending(): int
    {
        $pdo = Database::getConnection();
        return (int) $pdo->query('SELECT COUNT(*) FROM pagos WHERE estado = "pendiente"')->fetchColumn();
    }

    public static function monthlyCollectedTotals(int $year, int $month): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT COALESCE(SUM(GREATEST(monto_usd - saldo_favor_aplicado_usd, 0)), 0) AS total_usd,
                   COALESCE(SUM(GREATEST(monto_bs - ROUND(saldo_favor_aplicado_usd * tasa_aplicada, 2), 0)), 0) AS total_bs,
                   COALESCE(SUM(CASE WHEN (monto_usd - saldo_favor_aplicado_usd) > 0.009 THEN 1 ELSE 0 END), 0) AS cantidad,
                   COALESCE(SUM(saldo_favor_aplicado_usd), 0) AS credito_aplicado_usd
            FROM pagos
            WHERE estado = "aprobado"
              AND YEAR(fecha_pago) = :yr
              AND MONTH(fecha_pago) = :mo
        ');
        $stmt->execute([':yr' => $year, ':mo' => $month]);
        $row = $stmt->fetch();
        return $row ?: ['total_usd' => 0, 'total_bs' => 0, 'cantidad' => 0, 'credito_aplicado_usd' => 0];
    }

    public static function approvedHistory(array $filters = []): array
    {
        $pdo = Database::getConnection();
        $sql = '
            SELECT p.id, p.origen, p.metodo_pago, p.banco_emisor, p.referencia, p.moneda_pago,
                   p.tasa_aplicada, p.monto_bs, p.monto_usd, p.saldo_favor_aplicado_usd, p.excedente_favor_usd,
                   p.fecha_pago, p.fecha_verificacion,
                   r.cedula AS rep_cedula, r.nombre_completo AS rep_nombre, r.email AS rep_email,
                   rec.id AS recibo_id, rec.numero_correlativo, rec.codigo_recibo, rec.enviado_email,
                   GROUP_CONCAT(DISTINCT COALESCE(a.nombre_completo, "General / Representante") ORDER BY a.nombre_completo SEPARATOR ", ") AS alumnos_nombres,
                   GROUP_CONCAT(DISTINCT COALESCE(c.nombre, "Cargo Extra") ORDER BY c.orden SEPARATOR ", ") AS categorias_nombres,
                   GROUP_CONCAT(DISTINCT COALESCE(co.nombre, "Cargo Manual") ORDER BY co.nombre SEPARATOR ", ") AS condiciones_nombres
            FROM pagos p
            JOIN representantes r ON r.id = p.representante_id
            LEFT JOIN recibos rec ON rec.pago_id = p.id
            JOIN pago_detalles pd ON pd.pago_id = p.id
            JOIN cuentas_por_cobrar cxc ON cxc.id = pd.cuenta_por_cobrar_id
            LEFT JOIN alumnos a ON a.id = pd.alumno_id
            LEFT JOIN categorias c ON c.id = a.categoria_id
            LEFT JOIN condiciones co ON co.id = cxc.condicion_id
            WHERE p.estado = "aprobado"
        ';

        $params = [];
        if (!empty($filters['search'])) {
            $sql .= ' AND (r.nombre_completo LIKE :q1 OR r.cedula LIKE :q2 OR a.nombre_completo LIKE :q3 OR p.referencia LIKE :q4 OR rec.codigo_recibo LIKE :q5) ';
            $term = '%' . trim((string) $filters['search']) . '%';
            $params[':q1'] = $term;
            $params[':q2'] = $term;
            $params[':q3'] = $term;
            $params[':q4'] = $term;
            $params[':q5'] = $term;
        }
        if (!empty($filters['categoria_id'])) {
            $sql .= ' AND a.categoria_id = :cat_id ';
            $params[':cat_id'] = (int) $filters['categoria_id'];
        }
        if (!empty($filters['fecha_desde'])) {
            $sql .= ' AND p.fecha_pago >= :f_desde ';
            $params[':f_desde'] = $filters['fecha_desde'];
        }
        if (!empty($filters['fecha_hasta'])) {
            $sql .= ' AND p.fecha_pago <= :f_hasta ';
            $params[':f_hasta'] = $filters['fecha_hasta'];
        }

        $sql .= '
            GROUP BY p.id, p.origen, p.metodo_pago, p.banco_emisor, p.referencia, p.moneda_pago,
                     p.tasa_aplicada, p.monto_bs, p.monto_usd, p.saldo_favor_aplicado_usd, p.excedente_favor_usd,
                     p.fecha_pago, p.fecha_verificacion,
                     r.cedula, r.nombre_completo, r.email,
                     rec.id, rec.numero_correlativo, rec.codigo_recibo, rec.enviado_email
            ORDER BY p.fecha_pago DESC, p.id DESC
        ';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
