<?php
declare(strict_types=1);

$app_name = defined('APP_NAME') ? APP_NAME : 'ASOBOSQUE';
$errores = isset($errores) && is_array($errores) ? $errores : [];

$titulo_valor = old_get('titulo', '');
$descripcion_valor = old_get('descripcion', '');
$monto_usd_valor = old_get('monto_usd', '');
$fecha_limite_valor = old_get('fecha_limite', '');
$request_id_valor = old_get('_request_id', '');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva recaudación | <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php
require dirname(__DIR__, 2) . '/layouts/navbar.php';
?>

<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h1 class="h4 mb-0">Nueva recaudación extraordinaria</h1>
                            <span class="text-muted small">Publica una recaudación y notifica a los usuarios con acceso activo.</span>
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

                    <?php if (!empty($errores)): ?>
                        <div class="alert alert-danger" role="alert">
                            Corrige <?= count($errores) ?> campo<?= count($errores) === 1 ? '' : 's' ?> antes de continuar.
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="?c=Recaudacion&amp;a=crear" novalidate
                          onsubmit="this.querySelector('button[type=submit]').disabled=true; return true;">
                        <?= csrf_field() ?>
                        <?= request_id::field($request_id_valor) ?>

                        <div class="mb-3">
                            <label for="titulo" class="form-label">Título</label>
                            <input
                                type="text"
                                class="form-control<?= isset($errores['titulo']) ? ' is-invalid' : '' ?>"
                                id="titulo"
                                name="titulo"
                                maxlength="150"
                                value="<?= htmlspecialchars($titulo_valor, ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >
                            <?php if (isset($errores['titulo'])): ?>
                                <div class="invalid-feedback">
                                    <?= htmlspecialchars((string) $errores['titulo'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                            <div class="form-text">Máximo 150 caracteres.</div>
                        </div>

                        <div class="mb-3">
                            <label for="descripcion" class="form-label">Descripción</label>
                            <textarea
                                class="form-control<?= isset($errores['descripcion']) ? ' is-invalid' : '' ?>"
                                id="descripcion"
                                name="descripcion"
                                rows="4"
                            ><?= htmlspecialchars($descripcion_valor, ENT_QUOTES, 'UTF-8') ?></textarea>
                            <?php if (isset($errores['descripcion'])): ?>
                                <div class="invalid-feedback">
                                    <?= htmlspecialchars((string) $errores['descripcion'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                            <div class="form-text">Opcional. Detalla el motivo de la recaudación.</div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label for="monto_usd" class="form-label">Monto por vivienda (USD)</label>
                                <input
                                    type="number"
                                    class="form-control<?= isset($errores['monto_usd']) ? ' is-invalid' : '' ?>"
                                    id="monto_usd"
                                    name="monto_usd"
                                    min="0.01"
                                    step="0.01"
                                    value="<?= htmlspecialchars($monto_usd_valor, ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                                <?php if (isset($errores['monto_usd'])): ?>
                                    <div class="invalid-feedback">
                                        <?= htmlspecialchars((string) $errores['monto_usd'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-sm-6">
                                <label for="fecha_limite" class="form-label">Fecha límite</label>
                                <input
                                    type="date"
                                    class="form-control<?= isset($errores['fecha_limite']) ? ' is-invalid' : '' ?>"
                                    id="fecha_limite"
                                    name="fecha_limite"
                                    value="<?= htmlspecialchars($fecha_limite_valor, ENT_QUOTES, 'UTF-8') ?>"
                                    required
                                >
                                <?php if (isset($errores['fecha_limite'])): ?>
                                    <div class="invalid-feedback">
                                        <?= htmlspecialchars((string) $errores['fecha_limite'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                                <div class="form-text">Debe ser una fecha futura.</div>
                            </div>
                        </div>

                        <div class="d-grid gap-2 d-sm-flex justify-content-sm-end">
                            <a href="?c=Dashboard&amp;a=index" class="btn btn-outline-secondary">Cancelar</a>
                            <button type="submit" class="btn btn-primary">Crear recaudación</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
</body>
</html>
<?php old_clear(); ?>
