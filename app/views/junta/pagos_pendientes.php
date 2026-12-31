<?php
declare(strict_types=1);

$app_name = defined('APP_NAME') ? APP_NAME : 'ASOBOSQUE';
$nombre_usuario = htmlspecialchars((string) ($_SESSION['nombre'] ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pagos pendientes | <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="?c=Dashboard&amp;a=index"><?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></a>
        <div class="d-flex align-items-center text-white gap-3">
            <a href="?c=Dashboard&amp;a=index" class="btn btn-outline-light btn-sm">Dashboard</a>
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
            <h1 class="h4 mb-0">Pagos pendientes</h1>
            <span class="text-muted small">Comprobantes pendientes de validación por la Junta Directiva.</span>
        </div>
        <a href="?c=Dashboard&amp;a=index" class="btn btn-outline-secondary btn-sm">Volver</a>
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

    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Vivienda</th>
                        <th>Propietario</th>
                        <th>Tipo</th>
                        <th>Período</th>
                        <th class="text-end">Monto USD</th>
                        <th>Método</th>
                        <th>Fecha de subida</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($pagos)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            No hay pagos pendientes por revisar.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pagos as $pago): ?>
                        <?php
                        $pago_id = (int) ($pago['id'] ?? 0);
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
                        ?>
                        <tr>
                            <td class="fw-semibold">
                                <?= htmlspecialchars((string) ($pago['vivienda_codigo'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <?= htmlspecialchars((string) ($pago['propietario_nombre'] ?? '—'), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <span class="badge <?= $tipo === 'extraordinario' ? 'bg-info text-dark' : 'bg-primary' ?>">
                                    <?= htmlspecialchars($etiqueta_tipo, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars((string) ($pago['periodo'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end">
                                $<?= htmlspecialchars(number_format((float) ($pago['monto_usd'] ?? 0), 2, '.', ','), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td><?= htmlspecialchars($etiqueta_metodo, ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?= htmlspecialchars(format_fecha_corta((string) ($pago['creado_en'] ?? '')), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="text-end">
                                <a href="?c=Pago&amp;a=verDetalle&amp;pago_id=<?= $pago_id ?>"
                                   class="btn btn-outline-primary btn-sm">Ver detalle</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
</body>
</html>
