<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Receipt
{
    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT rec.*, p.representante_id, p.metodo_pago, p.banco_emisor, p.referencia, p.moneda_pago,
                   p.tasa_aplicada, p.monto_bs, p.monto_usd, p.saldo_favor_aplicado_usd, p.excedente_favor_usd, p.fecha_pago, p.email_notificacion, p.origen,
                   r.cedula AS rep_cedula, r.nombre_completo AS rep_nombre, r.telefono AS rep_telefono, r.email AS rep_email, r.saldo_favor_usd
            FROM recibos rec
            JOIN pagos p ON p.id = rec.pago_id
            JOIN representantes r ON r.id = p.representante_id
            WHERE rec.id = :id
            LIMIT 1
        ');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByPaymentId(int $pagoId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM recibos WHERE pago_id = :pago_id LIMIT 1');
        $stmt->execute([':pago_id' => $pagoId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByCodeAndVerification(string $codigoRecibo, string $codigoVerificacion): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            SELECT rec.*, p.metodo_pago, p.referencia, p.tasa_aplicada, p.monto_bs, p.monto_usd, p.saldo_favor_aplicado_usd, p.fecha_pago,
                   r.nombre_completo AS rep_nombre, r.cedula AS rep_cedula
            FROM recibos rec
            JOIN pagos p ON p.id = rec.pago_id
            JOIN representantes r ON r.id = p.representante_id
            WHERE rec.codigo_recibo = :codigo AND rec.codigo_verificacion = :verif
            LIMIT 1
        ');
        $stmt->execute([
            ':codigo' => strtoupper(trim($codigoRecibo)),
            ':verif' => strtoupper(trim($codigoVerificacion)),
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function markEmailSent(int $reciboId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            UPDATE recibos
            SET enviado_email = 1, fecha_envio_email = NOW(), error_email = NULL
            WHERE id = :id
        ');
        $stmt->execute([':id' => $reciboId]);
    }

    public static function markEmailError(int $reciboId, string $error): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('
            UPDATE recibos
            SET enviado_email = 0, error_email = :err
            WHERE id = :id
        ');
        $stmt->execute([':id' => $reciboId, ':err' => mb_substr($error, 0, 250)]);
    }
}
