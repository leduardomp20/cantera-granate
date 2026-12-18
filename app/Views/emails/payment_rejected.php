<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"></head>
<body style="font-family: Arial, sans-serif; background:#f5f4f2; margin:0; padding:24px; color:#111111;">
    <div style="max-width:600px; margin:0 auto; background:#ffffff; border-radius:14px; overflow:hidden; border:1px solid #e5e7eb;">
        <div style="background:#5E1219; color:#ffffff; padding:20px 28px; border-bottom:4px solid #C5A059;">
            <div style="font-size:11px; text-transform:uppercase; letter-spacing:1.5px; color:#C5A059; font-weight:bold;">Cantera Granate Carabobo FC</div>
            <h2 style="margin:4px 0 0 0; font-size:19px;">Notificación sobre Reporte de Pago #<?= (int) $pago['id'] ?></h2>
        </div>

        <div style="padding:24px 28px; font-size:14px; line-height:1.5;">
            <p>Estimado(a) <strong><?= e($pago['rep_nombre']) ?></strong>,</p>
            <p>Su reporte de pago por <strong><?= e(format_bs($pago['monto_bs'])) ?></strong> (<?= e(format_usd($pago['monto_usd'])) ?>) no pudo ser aprobado por el siguiente motivo:</p>

            <div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; border-radius:10px; padding:14px; margin:16px 0; font-weight:bold;">
                <?= e($reason) ?>
            </div>

            <p style="font-size:13px; color:#4b5563;">
                La referencia ha sido liberada en el sistema para que pueda verificar los datos y reportar nuevamente su pago a través del portal web o directamente en taquilla.
            </p>
        </div>
    </div>
</body>
</html>
