<?php
declare(strict_types=1);

$app_name = defined('APP_NAME') ? APP_NAME : 'ASOBOSQUE';
$cuota_valor = old_get('cuota_ordinaria_usd', number_format((float) $cuota_actual, 2, '.', ''));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración | <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php
require dirname(__DIR__, 2) . '/layouts/navbar.php';
?>

<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h1 class="h4 mb-0">Configuración</h1>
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

                    <form method="POST"
                          action="?c=Configuracion&amp;a=actualizar"
                          onsubmit="this.querySelector('button[type=submit]').disabled=true; return true;"
                          novalidate>
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="cuota_ordinaria_usd" class="form-label">Cuota ordinaria mensual (USD)</label>
                            <input
                                type="number"
                                step="0.01"
                                min="0.01"
                                class="form-control<?= isset($errores['cuota_ordinaria_usd']) ? ' is-invalid' : '' ?>"
                                id="cuota_ordinaria_usd"
                                name="cuota_ordinaria_usd"
                                value="<?= htmlspecialchars($cuota_valor, ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >
                            <?php if (isset($errores['cuota_ordinaria_usd'])): ?>
                                <div class="invalid-feedback">
                                    <?= htmlspecialchars((string) $errores['cuota_ordinaria_usd'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                            <div class="form-text">
                                Monto mensual vigente aplicado a las nuevas subidas de comprobante de cuota ordinaria.
                            </div>
                        </div>

                        <?php if (!empty($actualizado_en)): ?>
                            <p class="text-muted small mb-4">
                                Última actualización: <?= htmlspecialchars(format_fecha((string) $actualizado_en), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        <?php endif; ?>

                        <div class="d-grid gap-2 d-sm-flex justify-content-sm-end">
                            <button type="submit" class="btn btn-primary">Guardar cambios</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
</body>
</html>
