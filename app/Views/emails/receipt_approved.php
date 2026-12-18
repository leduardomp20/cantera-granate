<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"></head>
<body style="font-family: Arial, sans-serif; background:#f5f4f2; margin:0; padding:24px; color:#111111;">
    <div style="max-width:600px; margin:0 auto; background:#ffffff; border-radius:14px; overflow:hidden; border:1px solid #e5e7eb;">
        <div style="background:linear-gradient(90deg,#5E1219,#7A1C24); color:#ffffff; padding:22px 28px; border-bottom:4px solid #C5A059;">
            <div style="font-size:11px; text-transform:uppercase; letter-spacing:1.5px; color:#C5A059; font-weight:bold;">Cantera Granate Carabobo FC</div>
            <h2 style="margin:4px 0 0 0; font-size:20px;">Recibo Oficial de Pago: <?= e($receipt['codigo_recibo']) ?></h2>
        </div>

        <div style="padding:24px 28px; font-size:14px; line-height:1.5;">
            <p>Estimado(a) <strong><?= e($receipt['rep_nombre']) ?></strong>,</p>
            <p>Confirmamos que su pago ha sido verificado y aprobado. Adjunto encontrará su recibo oficial en formato PDF.</p>

            <div style="background:#f9fafb; border:1px solid #e5e7eb; border-radius:10px; padding:14px; margin:16px 0; font-size:13px;">
                <?php
                $sfAplicado = round((float) ($receipt['saldo_favor_aplicado_usd'] ?? 0), 2);
                $cajaRecibido = round(max(0.0, (float) $receipt['monto_usd'] - $sfAplicado), 2);
                $mLabel = payment_method_label((string) $receipt['metodo_pago']);
                if ($sfAplicado >= 0.01 && (string) $receipt['metodo_pago'] !== 'saldo_favor') {
                    $mLabel .= ' + Aplicación de Saldo a Favor';
                }
                ?>
                <div><strong>N° Recibo:</strong> <?= e($receipt['codigo_recibo']) ?></div>
                <div><strong>Código de Verificación:</strong> <?= e($receipt['codigo_verificacion']) ?></div>
                <div><strong>Método:</strong> <?= e($mLabel) ?> (Ref: <?= e($receipt['referencia'] ?: 'N/A') ?>)</div>
                <div><strong>Total Aplicado:</strong> <?= e(format_bs($receipt['monto_bs'])) ?> / <?= e(format_usd($receipt['monto_usd'])) ?> (Tasa: <?= number_format((float) $receipt['tasa_aplicada'], 4, ',', '.') ?>)</div>
                <?php if ($sfAplicado >= 0.01): ?>
                    <div style="margin-top:6px; color:#92400e;"><strong>Saldo a Favor aplicado:</strong> <?= e(format_usd($sfAplicado)) ?> · <strong>Recibido en caja/banco:</strong> <?= e(format_usd($cajaRecibido)) ?></div>
                <?php endif; ?>
                <?php if ((float) ($receipt['excedente_favor_usd'] ?? 0) >= 0.01): ?>
                    <div style="margin-top:6px; color:#7A1C24;"><strong>Abono a saldo a favor:</strong> <?= e(format_usd($receipt['excedente_favor_usd'])) ?></div>
                <?php endif; ?>
            </div>

            <h4 style="margin:18px 0 8px 0; color:#7A1C24;">Desglose por Alumno</h4>
            <table style="width:100%; border-collapse:collapse; font-size:12px;">
                <thead>
                    <tr style="background:#111111; color:#ffffff; text-align:left;">
                        <th style="padding:8px;">Alumno</th>
                        <th style="padding:8px;">Categoría</th>
                        <th style="padding:8px;">Concepto</th>
                        <th style="padding:8px; text-align:right;">Monto</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($details as $d): ?>
                        <tr style="border-bottom:1px solid #e5e7eb;">
                            <td style="padding:8px;"><strong><?= e($d['alumno_nombre'] ?: 'General / Representante') ?></strong></td>
                            <td style="padding:8px;"><?= e($d['categoria_nombre'] ?: 'Cargo Extra') ?></td>
                            <td style="padding:8px;"><?= e($d['concepto']) ?></td>
                            <td style="padding:8px; text-align:right;"><strong><?= e(format_usd($d['monto_aplicado_usd'])) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <p style="font-size:12px; color:#6b7280; margin-top:20px;">
                ¡Gracias por formar parte de la familia Granate!
            </p>
        </div>
    </div>
</body>
</html>
