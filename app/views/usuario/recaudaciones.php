<?php
declare(strict_types=1);

$app_name = defined('APP_NAME') ? APP_NAME : 'ASOBOSQUE';
$recaudaciones = is_array($recaudaciones ?? null) ? $recaudaciones : [];
$viviendas = is_array($viviendas ?? null) ? $viviendas : [];
$sin_viviendas = empty($viviendas);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recaudaciones extraordinarias | <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php
require dirname(__DIR__) . '/layouts/navbar.php';
?>

<main class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h4 mb-1">Recaudaciones extraordinarias</h1>
            <p class="text-muted small mb-0">Cobros extraordinarios aprobados y actualmente activos.</p>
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

    <?php if ($sin_viviendas): ?>
        <div class="alert alert-info" role="alert">
            No tienes viviendas asignadas. Contacta al administrador para solicitar acceso.
        </div>
    <?php elseif (empty($recaudaciones)): ?>
        <div class="alert alert-info" role="alert">
            No hay recaudaciones extraordinarias activas en este momento.
        </div>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
            <?php foreach ($recaudaciones as $recaudacion): ?>
                <?php
                $recaudacion_id = (int) ($recaudacion['id'] ?? 0);
                $titulo = (string) ($recaudacion['titulo'] ?? '');
                $descripcion = trim((string) ($recaudacion['descripcion'] ?? ''));
                // fecha_limite es DATE sin timezone: se formatea en UTC para no desplazar el día.
                $fecha_limite = format_fecha_corta((string) ($recaudacion['fecha_limite'] ?? ''), 'UTC');
                $monto_usd = number_format((float) ($recaudacion['monto_usd'] ?? 0), 2, '.', ',');
                $subir_url = '?c=Pago&a=subirComprobante&tipo=extraordinario&recaudacion_id=' . $recaudacion_id;
                ?>
                <div class="col">
                    <article class="card shadow-sm border-0 h-100">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <h2 class="h5 mb-0"><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?></h2>
                                <span class="badge bg-success">Activa</span>
                            </div>
                            <?php if ($descripcion !== ''): ?>
                                <p class="text-muted small mb-3"><?= htmlspecialchars($descripcion, ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endif; ?>
                            <dl class="row g-1 small mb-3">
                                <dt class="col-6 text-muted fw-normal">Monto por vivienda</dt>
                                <dd class="col-6 text-end fw-semibold mb-0">$<?= htmlspecialchars($monto_usd, ENT_QUOTES, 'UTF-8') ?></dd>
                                <dt class="col-6 text-muted fw-normal">Fecha límite</dt>
                                <dd class="col-6 text-end mb-0"><?= htmlspecialchars($fecha_limite, ENT_QUOTES, 'UTF-8') ?></dd>
                            </dl>
                            <a href="<?= htmlspecialchars($subir_url, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary btn-sm mt-auto align-self-start">
                                Subir comprobante
                            </a>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
