<?php
declare(strict_types=1);

$app_name = defined('APP_NAME') ? APP_NAME : 'ASOBOSQUE';
$nombre_usuario = htmlspecialchars((string) ($_SESSION['nombre'] ?? ''), ENT_QUOTES, 'UTF-8');

$pago_id = (int) ($pago['id'] ?? 0);
$estado = (string) ($pago['estado'] ?? '');
$es_pendiente = $estado === 'pendiente';
$tipo = (string) ($pago['tipo'] ?? '');
$etiqueta_tipo = $tipo === 'ordinario'
    ? 'Ordinario'
    : ($tipo === 'extraordinario' ? 'Extraordinario' : $tipo);
$metodo = (string) ($pago['metodo'] ?? '');
$etiqueta_metodo = match ($metodo) {
    'transferencia' => 'Transferencia',
    'pago_movil' => 'Pago móvil',
    'efectivo' => 'Efectivo',
    default => $metodo,
};
$propietario_nombre = (string) ($pago['propietario_nombre'] ?? '');
$propietario_cedula = (string) ($pago['propietario_cedula'] ?? '');
$creado_por_nombre = (string) ($pago['creado_por_nombre'] ?? '');
if ($creado_por_nombre === '') {
    $creado_por_nombre = 'Usuario #' . (int) ($pago['creado_por'] ?? 0);
}
$recibido_por_nombre = (string) ($pago['recibido_por_nombre'] ?? '');
if ($recibido_por_nombre === '') {
    $recibido_por_nombre = '—';
}
$comprobante_url = trim((string) ($pago['comprobante_url'] ?? ''));
$solvencia_codigo = trim((string) ($pago['solvencia_codigo'] ?? ''));
$puede_descargar_solvencia = $estado === 'aprobado' && $solvencia_codigo !== '';
$solvencia_url = '?c=Solvencia&a=ver&pago_id=' . $pago_id;
$errores = isset($errores) && is_array($errores) ? $errores : [];
$error_motivo = (string) ($errores['motivo_rechazo'] ?? '');
$motivo_old_raw = old_get('motivo_rechazo', '');
$motivo_old = is_string($motivo_old_raw) ? $motivo_old_raw : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle de pago #<?= $pago_id ?> | <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="?c=Dashboard&amp;a=index"><?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></a>
        <div class="d-flex align-items-center text-white gap-3">
            <a href="?c=Dashboard&amp;a=index" class="btn btn-outline-light btn-sm">Dashboard</a>
            <a href="?c=Pago&amp;a=listarPendientes" class="btn btn-outline-light btn-sm">Pagos pendientes</a>
            <span class="badge bg-success">Junta Directiva</span>
            <?php if ($nombre_usuario !== ''): ?>
                <span class="small"><?= $nombre_usuario ?></span>
            <?php endif; ?>
            <form method="POST" action="?c=Auth&amp;a=logout" class="m-0">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-light btn-sm">Cerrar sesión</button>
            </form>
        </div>
    </div>
</nav>

<main class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h4 mb-0">Detalle de pago #<?= $pago_id ?></h1>
            <span class="text-muted small">Revisa el comprobante antes de confirmar o rechazar.</span>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($puede_descargar_solvencia): ?>
                <a href="<?= htmlspecialchars($solvencia_url, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-success btn-sm">Descargar solvencia</a>
            <?php endif; ?>
            <a href="?c=Pago&amp;a=listarPendientes" class="btn btn-outline-secondary btn-sm">Volver a pendientes</a>
        </div>
    </div>

    <?php if (!empty($flash_error)): ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars((string) $flash_error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($flash_exito)): ?>
        <div class="alert alert-success" role="alert">
            <?= htmlspecialchars((string) $flash_exito, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($errores)): ?>
        <div class="alert alert-danger" role="alert">
            Corrige <?= count($errores) ?> campo<?= count($errores) === 1 ? '' : 's' ?> antes de continuar.
        </div>
    <?php endif; ?>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h5 mb-0">Datos del pago</h2>
                <?php if ($estado === 'pendiente'): ?>
                    <span class="badge bg-warning text-dark">Pendiente</span>
                <?php elseif ($estado === 'aprobado'): ?>
                    <span class="badge bg-success">Aprobado</span>
                <?php elseif ($estado === 'rechazado'): ?>
                    <span class="badge bg-danger">Rechazado</span>
                <?php else: ?>
                    <span class="badge bg-secondary"><?= htmlspecialchars($estado, ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <div class="text-muted small">Vivienda</div>
                    <div class="fw-semibold"><?= htmlspecialchars((string) ($pago['vivienda_codigo'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-md-6">
                    <div class="text-muted small">Propietario</div>
                    <div>
                        <?= htmlspecialchars($propietario_nombre !== '' ? $propietario_nombre : '—', ENT_QUOTES, 'UTF-8') ?>
                        <?php if ($propietario_cedula !== ''): ?>
                            <span class="text-muted small">(<?= htmlspecialchars($propietario_cedula, ENT_QUOTES, 'UTF-8') ?>)</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Tipo</div>
                    <div>
                        <span class="badge <?= $tipo === 'extraordinario' ? 'bg-info text-dark' : 'bg-primary' ?>">
                            <?= htmlspecialchars($etiqueta_tipo, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Período</div>
                    <div class="fw-semibold"><?= htmlspecialchars((string) ($pago['periodo'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Método</div>
                    <div><?= htmlspecialchars($etiqueta_metodo, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Monto USD</div>
                    <div class="fw-semibold">$<?= htmlspecialchars(number_format((float) ($pago['monto_usd'] ?? 0), 2, '.', ','), ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Tasa (Bs/USD)</div>
                    <div><?= htmlspecialchars(number_format((float) ($pago['tasa'] ?? 0), 2, '.', ','), ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Monto Bs</div>
                    <div class="fw-semibold">Bs <?= htmlspecialchars(number_format((float) ($pago['monto_bs'] ?? 0), 2, '.', ','), ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Referencia</div>
                    <div><?= htmlspecialchars((string) ($pago['referencia'] ?? '') !== '' ? (string) $pago['referencia'] : '—', ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Banco</div>
                    <div><?= htmlspecialchars((string) ($pago['banco'] ?? '') !== '' ? (string) $pago['banco'] : '—', ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Fecha de pago</div>
                    <div><?= htmlspecialchars((string) ($pago['fecha_pago'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Recibido por</div>
                    <div><?= htmlspecialchars($recibido_por_nombre, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Subido por</div>
                    <div><?= htmlspecialchars($creado_por_nombre, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Fecha de subida</div>
                    <div><?= htmlspecialchars(format_fecha((string) ($pago['creado_en'] ?? '')), ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small">Comprobante</div>
                    <div>
                        <?php if ($comprobante_url !== ''): ?>
                            <a href="archivo.php?tipo=pago&amp;id=<?= $pago_id ?>" target="_blank" rel="noopener noreferrer">
                                Ver comprobante
                            </a>
                        <?php else: ?>
                            <span class="text-muted">Sin comprobante</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($estado === 'rechazado' && (string) ($pago['motivo_rechazo'] ?? '') !== ''): ?>
                    <div class="col-12">
                        <div class="text-muted small">Motivo de rechazo</div>
                        <div><?= htmlspecialchars((string) $pago['motivo_rechazo'], ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($es_pendiente): ?>
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-white">
                        <strong>Confirmar pago</strong>
                    </div>
                    <div class="card-body">
                        <p class="text-muted small">
                            Al confirmar se generará la solvencia del período y se notificará al usuario que subió el pago.
                        </p>
                        <form method="POST" action="?c=Pago&amp;a=confirmar"
                              onsubmit="this.querySelector('button[type=submit]').disabled=true; return true;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="pago_id" value="<?= $pago_id ?>">
                            <button type="submit" class="btn btn-success">Confirmar</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-white">
                        <strong>Rechazar pago</strong>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="?c=Pago&amp;a=rechazar"
                              onsubmit="this.querySelector('button[type=submit]').disabled=true; return true;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="pago_id" value="<?= $pago_id ?>">
                            <div class="mb-3">
                                <label for="motivo_rechazo" class="form-label">Motivo de rechazo</label>
                                <textarea
                                    class="form-control<?= $error_motivo !== '' ? ' is-invalid' : '' ?>"
                                    id="motivo_rechazo"
                                    name="motivo_rechazo"
                                    rows="3"
                                    maxlength="255"
                                    required
                                ><?= htmlspecialchars($motivo_old, ENT_QUOTES, 'UTF-8') ?></textarea>
                                <?php if ($error_motivo !== ''): ?>
                                    <div class="invalid-feedback d-block">
                                        <?= htmlspecialchars($error_motivo, ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                                <div class="form-text">Máximo 255 caracteres. El usuario recibirá una notificación con el motivo.</div>
                            </div>
                            <button type="submit" class="btn btn-danger">Rechazar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
<?php old_clear(); ?>
