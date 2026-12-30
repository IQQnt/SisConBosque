<?php
declare(strict_types=1);

$app_name = defined('APP_NAME') ? APP_NAME : 'ASOBOSQUE';
$nombre_seguro = htmlspecialchars((string) ($nombre ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Junta Directiva | <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="?c=Dashboard&amp;a=index"><?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></a>
        <div class="d-flex align-items-center text-white gap-3">
            <span class="badge bg-success">Junta Directiva</span>
            <span class="small"><?= $nombre_seguro ?></span>
            <form method="POST" action="?c=Auth&amp;a=logout" class="m-0">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-light btn-sm">Cerrar sesión</button>
            </form>
        </div>
    </div>
</nav>

<main class="container py-5">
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

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-4">
            <h1 class="h4 mb-2">Bienvenido, <?= $nombre_seguro ?></h1>
            <p class="text-muted mb-0">
                Panel de la Junta Directiva. Desde aquí podrás revisar y confirmar pagos, publicar el Debe-Haber mensual y gestionar recaudaciones extraordinarias.
            </p>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h2 class="h5 mb-1">Pagos pendientes</h2>
                <p class="text-muted small mb-0">Disponible próximamente (Phase 2).</p>
            </div>
            <a href="?c=Pago&amp;a=listarPendientes"
               class="btn btn-primary disabled"
               aria-disabled="true"
               tabindex="-1">Pagos pendientes</a>
        </div>
    </div>
</main>
</body>
</html>
