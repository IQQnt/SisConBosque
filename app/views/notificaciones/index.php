<?php
declare(strict_types=1);

$app_name = defined('APP_NAME') ? APP_NAME : 'ASOBOSQUE';
$nombre_usuario = htmlspecialchars((string) ($_SESSION['nombre'] ?? ''), ENT_QUOTES, 'UTF-8');
$rol_usuario = (string) ($_SESSION['rol'] ?? '');
$notificaciones = is_array($notificaciones ?? null) ? $notificaciones : [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notificaciones | <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="?c=Dashboard&amp;a=index"><?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></a>
        <div class="d-flex align-items-center text-white gap-3">
            <a href="?c=Dashboard&amp;a=index" class="btn btn-outline-light btn-sm">Dashboard</a>
            <span class="badge bg-secondary"><?= htmlspecialchars($rol_usuario !== '' ? $rol_usuario : 'Usuario', ENT_QUOTES, 'UTF-8') ?></span>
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
            <h1 class="h4 mb-1">Notificaciones</h1>
            <span class="text-muted small">Total: <?= (int) ($total ?? 0) ?></span>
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

    <?php if (empty($notificaciones)): ?>
        <div class="alert alert-info" role="alert">
            No tienes notificaciones.
        </div>
    <?php else: ?>
        <div class="list-group shadow-sm">
            <?php foreach ($notificaciones as $notificacion): ?>
                <?php
                $no_leida = (int) ($notificacion['leida'] ?? 0) === 0;
                $mensaje = (string) ($notificacion['mensaje'] ?? '');
                $tipo = (string) ($notificacion['tipo'] ?? '');
                $fecha = format_fecha((string) ($notificacion['creado_en'] ?? ''));
                ?>
                <div class="list-group-item list-group-item-action<?= $no_leida ? ' bg-light border-start border-4 border-primary' : '' ?>">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                        <div class="me-auto">
                            <div class="<?= $no_leida ? 'fw-semibold' : 'text-muted' ?>">
                                <?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?>
                            </div>
                            <div class="small text-muted mt-1">
                                <?php if ($tipo !== ''): ?>
                                    <span class="badge bg-secondary"><?= htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                                <?= htmlspecialchars($fecha, ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        </div>
                        <div>
                            <?php if ($no_leida): ?>
                                <span class="badge bg-primary">No leída</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Leída</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (($total_paginas ?? 1) > 1): ?>
        <nav aria-label="Paginación de notificaciones" class="mt-3">
            <ul class="pagination justify-content-center mb-0">
                <li class="page-item <?= $pagina <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?c=Notificacion&amp;a=listar&amp;p=<?= max(1, $pagina - 1) ?>">Anterior</a>
                </li>
                <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                    <li class="page-item <?= $i === $pagina ? 'active' : '' ?>">
                        <a class="page-link" href="?c=Notificacion&amp;a=listar&amp;p=<?= $i ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $pagina >= $total_paginas ? 'disabled' : '' ?>">
                    <a class="page-link" href="?c=Notificacion&amp;a=listar&amp;p=<?= min($total_paginas, $pagina + 1) ?>">Siguiente</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</main>
</body>
</html>
