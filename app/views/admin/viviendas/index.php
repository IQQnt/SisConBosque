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
    <title>Viviendas | <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="?c=Dashboard&amp;a=index"><?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></a>
        <div class="d-flex align-items-center text-white gap-3">
            <a href="?c=Dashboard&amp;a=index" class="btn btn-outline-light btn-sm">Dashboard</a>
            <span class="badge bg-primary">Administrador</span>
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
            <h1 class="h4 mb-0">Viviendas</h1>
            <span class="text-muted small">Total registradas: <?= (int) $total ?></span>
        </div>
        <a href="?c=Vivienda&amp;a=crear" class="btn btn-primary btn-sm">Nueva vivienda</a>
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
                        <th>Código</th>
                        <th>Propietario</th>
                        <th>Cédula</th>
                        <th>Estado</th>
                        <th>Creado en</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($viviendas)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            No hay viviendas registradas.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($viviendas as $vivienda): ?>
                        <tr>
                            <td class="fw-semibold">
                                <?= htmlspecialchars((string) ($vivienda['codigo'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <?= htmlspecialchars((string) ($vivienda['propietario_nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <?= htmlspecialchars((string) ($vivienda['propietario_cedula'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <?php if ((int) ($vivienda['activa'] ?? 0) === 1): ?>
                                    <span class="badge bg-success">Activa</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactiva</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= htmlspecialchars(format_fecha_corta((string) ($vivienda['creado_en'] ?? '')), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="text-end">
                                <a href="?c=Vivienda&amp;a=editar&amp;id=<?= (int) $vivienda['id'] ?>" class="btn btn-outline-primary btn-sm">
                                    Editar
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($total_paginas > 1): ?>
        <nav aria-label="Paginación de viviendas" class="mt-3">
            <ul class="pagination justify-content-center mb-0">
                <li class="page-item <?= $pagina <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?c=Vivienda&amp;a=listar&amp;p=<?= max(1, $pagina - 1) ?>">Anterior</a>
                </li>
                <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                    <li class="page-item <?= $i === $pagina ? 'active' : '' ?>">
                        <a class="page-link" href="?c=Vivienda&amp;a=listar&amp;p=<?= $i ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $pagina >= $total_paginas ? 'disabled' : '' ?>">
                    <a class="page-link" href="?c=Vivienda&amp;a=listar&amp;p=<?= min($total_paginas, $pagina + 1) ?>">Siguiente</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</main>
</body>
</html>
