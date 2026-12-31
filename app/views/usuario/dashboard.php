<?php
declare(strict_types=1);

$app_name = defined('APP_NAME') ? APP_NAME : 'ASOBOSQUE';
$nombre_seguro = htmlspecialchars((string) ($nombre ?? ''), ENT_QUOTES, 'UTF-8');
$vivienda_seleccionada_id = $vivienda_actual !== null ? (int) $vivienda_actual['id'] : 0;
$codigo_seleccionado = $vivienda_actual !== null ? htmlspecialchars((string) $vivienda_actual['codigo'], ENT_QUOTES, 'UTF-8') : '';
$tipo_seleccionado = $vivienda_actual !== null ? (string) ($vivienda_actual['tipo_acceso'] ?? '') : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Panel | <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="?c=Dashboard&amp;a=index"><?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></a>
        <div class="d-flex align-items-center text-white gap-3">
            <span class="badge bg-secondary">Usuario</span>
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
                Panel de usuario. Desde aquí podrás consultar tu estado de cuenta, subir comprobantes de pago, descargar solvencias y revisar el Debe-Haber mensual.
            </p>
        </div>
    </div>

    <?php if (empty($viviendas)): ?>
        <div class="alert alert-info" role="alert">
            No tienes viviendas asignadas. Contacta al administrador para solicitar acceso.
        </div>
    <?php else: ?>
        <?php if (count($viviendas) > 1): ?>
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white">
                    <strong>Selecciona una vivienda</strong>
                </div>
                <div class="card-body">
                    <form method="GET" action="?c=Dashboard&amp;a=index" class="row g-2 align-items-end">
                        <div class="col-sm-8 col-md-6">
                            <label for="vivienda_id" class="form-label mb-1">Vivienda</label>
                            <select name="vivienda_id" id="vivienda_id" class="form-select" required>
                                <?php foreach ($viviendas as $vivienda): ?>
                                    <?php
                                        $vid = (int) $vivienda['id'];
                                        $codigo = htmlspecialchars((string) $vivienda['codigo'], ENT_QUOTES, 'UTF-8');
                                        $tipo = (string) ($vivienda['tipo_acceso'] ?? '');
                                        $etiqueta_tipo = $tipo === 'titular' ? 'Titular' : ($tipo === 'inquilino' ? 'Inquilino' : $tipo);
                                    ?>
                                    <option value="<?= $vid ?>" <?= $vid === $vivienda_seleccionada_id ? 'selected' : '' ?>>
                                        <?= $codigo ?> (<?= htmlspecialchars($etiqueta_tipo, ENT_QUOTES, 'UTF-8') ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-primary">Seleccionar</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($vivienda_actual !== null): ?>
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h2 class="h5 mb-2">Vivienda <?= $codigo_seleccionado ?></h2>
                    <?php if ($tipo_seleccionado !== ''): ?>
                        <p class="text-muted small mb-3">
                            Acceso como:
                            <?php if ($tipo_seleccionado === 'titular'): ?>
                                <span class="badge bg-primary">Titular</span>
                            <?php elseif ($tipo_seleccionado === 'inquilino'): ?>
                                <span class="badge bg-info text-dark">Inquilino</span>
                            <?php else: ?>
                                <span class="badge bg-secondary"><?= htmlspecialchars($tipo_seleccionado, ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </p>
                    <?php endif; ?>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="?c=Solvencia&amp;a=estadoCuenta" class="btn btn-primary">
                            Estado de cuenta
                        </a>
                        <?php if ($puede_gestionar_accesos): ?>
                            <a href="?c=AccesoVivienda&amp;a=gestionar&amp;vivienda_id=<?= $vivienda_seleccionada_id ?>" class="btn btn-outline-primary btn-sm">
                                Gestionar accesos
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</main>
</body>
</html>
