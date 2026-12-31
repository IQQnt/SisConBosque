<?php
declare(strict_types=1);

$app_name = defined('APP_NAME') ? APP_NAME : 'ASOBOSQUE';
$nombre_usuario = htmlspecialchars((string) ($_SESSION['nombre'] ?? ''), ENT_QUOTES, 'UTF-8');
$rol_usuario = (string) ($_SESSION['rol'] ?? '');

$vivienda_seleccionada_id = (int) ($vivienda_actual['id'] ?? 0);
$codigo_vivienda = (string) ($vivienda_actual['codigo'] ?? '');
$inicio_cobro = (string) ($inicio_cobro ?? '');
$inicio_cobro_fecha = $inicio_cobro !== '' ? $inicio_cobro . '-01' : '';
$inicio_cobro_legible = format_fecha_corta($inicio_cobro_fecha, 'UTC');
$meses = is_array($meses ?? null) ? $meses : [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estado de cuenta | <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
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
            <h1 class="h4 mb-1">Estado de cuenta</h1>
            <p class="text-muted small mb-0">
                Vivienda <strong><?= htmlspecialchars($codigo_vivienda, ENT_QUOTES, 'UTF-8') ?></strong>
                · Año <?= (int) ($anio ?? 0) ?>
                <?php if ($inicio_cobro_legible !== ''): ?>
                    · Inicio de cobro: <?= htmlspecialchars($inicio_cobro_legible, ENT_QUOTES, 'UTF-8') ?>
                <?php endif; ?>
            </p>
        </div>
        <span class="badge bg-secondary">12 meses</span>
    </div>

    <?php if (count($viviendas ?? []) > 1): ?>
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <form method="GET" action="" class="row g-2 align-items-end">
                    <input type="hidden" name="c" value="Solvencia">
                    <input type="hidden" name="a" value="estadoCuenta">
                    <div class="col-sm-8 col-md-6">
                        <label for="vivienda_id" class="form-label mb-1">Selecciona una vivienda</label>
                        <select name="vivienda_id" id="vivienda_id" class="form-select" required>
                            <?php foreach ($viviendas as $vivienda): ?>
                                <?php
                                $vid = (int) ($vivienda['id'] ?? 0);
                                $v_codigo = (string) ($vivienda['codigo'] ?? '');
                                $tipo_acceso = (string) ($vivienda['tipo_acceso'] ?? '');
                                $etiqueta_tipo = $tipo_acceso === 'titular'
                                    ? 'Titular'
                                    : ($tipo_acceso === 'inquilino' ? 'Inquilino' : $tipo_acceso);
                                ?>
                                <option value="<?= $vid ?>" <?= $vid === $vivienda_seleccionada_id ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($v_codigo, ENT_QUOTES, 'UTF-8') ?><?= $etiqueta_tipo !== '' ? ' (' . htmlspecialchars($etiqueta_tipo, ENT_QUOTES, 'UTF-8') . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-outline-primary">Seleccionar</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-3">
        <?php foreach ($meses as $mes): ?>
            <?php
            $estado = (string) ($mes['estado'] ?? 'adeudado');
            $nombre_mes = (string) ($mes['nombre'] ?? '');
            $periodo_mes = (string) ($mes['periodo'] ?? '');
            $pago_id = $mes['pago_id'] ?? null;

            $badge_clase = match ($estado) {
                'pagado' => 'bg-success',
                'pendiente' => 'bg-warning text-dark',
                'adeudado' => 'bg-danger',
                'no aplica' => 'bg-secondary',
                default => 'bg-secondary',
            };
            ?>
            <div class="col">
                <article class="card shadow-sm border-0 h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                            <div>
                                <h2 class="h6 mb-0"><?= htmlspecialchars($nombre_mes, ENT_QUOTES, 'UTF-8') ?></h2>
                                <div class="small text-muted"><?= htmlspecialchars($periodo_mes, ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                            <span class="badge <?= htmlspecialchars($badge_clase, ENT_QUOTES, 'UTF-8') ?> text-uppercase">
                                <?= htmlspecialchars($estado, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>

                        <?php if ($estado === 'pagado' && $pago_id !== null): ?>
                            <a
                                href="?c=Solvencia&amp;a=ver&amp;pago_id=<?= (int) $pago_id ?>"
                                class="btn btn-outline-success btn-sm mt-auto align-self-start"
                            >
                                Ver solvencia
                            </a>
                        <?php endif; ?>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
</main>
</body>
</html>
