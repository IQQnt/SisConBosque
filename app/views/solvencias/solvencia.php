<?php
declare(strict_types=1);

$app_name = defined('APP_NAME') ? APP_NAME : 'ASOBOSQUE';

$codigo_solvencia = (string) ($pago['solvencia_codigo'] ?? '');
$periodo = (string) ($pago['periodo'] ?? '');
$vivienda_codigo = (string) ($pago['vivienda_codigo'] ?? '');
$propietario_nombre = (string) ($pago['propietario_nombre'] ?? '');
if ($propietario_nombre === '') {
    $propietario_nombre = '—';
}
$confirmado_por_nombre = (string) ($pago['confirmado_por_nombre'] ?? '');
if ($confirmado_por_nombre === '') {
    $confirmado_por_nombre = 'Usuario #' . (int) ($pago['confirmado_por'] ?? 0);
}
$monto_usd = number_format((float) ($pago['monto_usd'] ?? 0), 2, '.', ',');
$monto_bs = number_format((float) ($pago['monto_bs'] ?? 0), 2, '.', ',');
// fecha_pago es DATE sin timezone: se formatea en UTC para no desplazar el día.
$fecha_pago = format_fecha_corta((string) ($pago['fecha_pago'] ?? ''), 'UTC');
$referencia = trim((string) ($pago['referencia'] ?? ''));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solvencia <?= htmlspecialchars($codigo_solvencia, ENT_QUOTES, 'UTF-8') ?> | <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .solvencia-card { max-width: 820px; margin: 2rem auto; }
        .solvencia-header { border-bottom: 2px solid #212529; padding-bottom: 1rem; margin-bottom: 1.5rem; }
        .solvencia-codigo { font-family: monospace; font-size: 1.25rem; letter-spacing: 0.04em; }
        @media print {
            @page { margin: 18mm; }
            body { background: #fff !important; }
            .no-print { display: none !important; }
            .solvencia-card {
                max-width: none;
                margin: 0;
                border: 0 !important;
                box-shadow: none !important;
            }
            .card-body { padding: 0 !important; }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 no-print">
        <a href="?c=Dashboard&amp;a=index" class="btn btn-outline-secondary btn-sm">Volver</a>
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Imprimir / Guardar como PDF</button>
    </div>

    <div class="card shadow-sm border-0 solvencia-card">
        <div class="card-body p-4 p-md-5">
            <div class="solvencia-header d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <div class="h4 mb-1"><?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="text-muted small">Asociación de Vecinos Urbanización El Bosque</div>
                </div>
                <div class="text-md-end">
                    <div class="text-muted small text-uppercase">Solvencia</div>
                    <div class="solvencia-codigo fw-semibold"><?= htmlspecialchars($codigo_solvencia, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>

            <p class="mb-4">
                Se deja constancia de que la vivienda
                <strong><?= htmlspecialchars($vivienda_codigo, ENT_QUOTES, 'UTF-8') ?></strong>,
                a nombre de <strong><?= htmlspecialchars($propietario_nombre, ENT_QUOTES, 'UTF-8') ?></strong>,
                registra el pago correspondiente al período
                <strong><?= htmlspecialchars($periodo, ENT_QUOTES, 'UTF-8') ?></strong>.
            </p>

            <div class="row g-3">
                <div class="col-sm-6">
                    <div class="text-muted small">Código de solvencia</div>
                    <div class="fw-semibold"><?= htmlspecialchars($codigo_solvencia, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-sm-6">
                    <div class="text-muted small">Código de vivienda</div>
                    <div class="fw-semibold"><?= htmlspecialchars($vivienda_codigo, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-sm-6">
                    <div class="text-muted small">Propietario</div>
                    <div class="fw-semibold"><?= htmlspecialchars($propietario_nombre, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-sm-6">
                    <div class="text-muted small">Período</div>
                    <div class="fw-semibold"><?= htmlspecialchars($periodo, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-sm-6">
                    <div class="text-muted small">Fecha de pago</div>
                    <div class="fw-semibold"><?= htmlspecialchars($fecha_pago, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-sm-6">
                    <div class="text-muted small">Referencia</div>
                    <div class="fw-semibold"><?= htmlspecialchars($referencia !== '' ? $referencia : '—', ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-sm-6">
                    <div class="text-muted small">Monto USD</div>
                    <div class="fw-semibold">$<?= htmlspecialchars($monto_usd, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-sm-6">
                    <div class="text-muted small">Monto Bs</div>
                    <div class="fw-semibold">Bs <?= htmlspecialchars($monto_bs, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-12">
                    <div class="text-muted small">Confirmado por</div>
                    <div class="fw-semibold"><?= htmlspecialchars($confirmado_por_nombre, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
