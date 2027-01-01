<?php
declare(strict_types=1);

$app_name = defined('APP_NAME') ? APP_NAME : 'ASOBOSQUE';
$errores = isset($errores) && is_array($errores) ? $errores : [];
$periodo_valor = old_get('periodo', '');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subir Debe-Haber | <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php
require dirname(__DIR__) . '/layouts/navbar.php';
?>

<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h1 class="h4 mb-0">Subir Debe-Haber</h1>
                            <span class="text-muted small">Publica el documento mensual de rendición de cuentas.</span>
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

                    <form method="POST" action="?c=DebeHaber&amp;a=subir" enctype="multipart/form-data" novalidate>
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="periodo" class="form-label">Período</label>
                            <input
                                type="month"
                                class="form-control<?= isset($errores['periodo']) ? ' is-invalid' : '' ?>"
                                id="periodo"
                                name="periodo"
                                maxlength="7"
                                value="<?= htmlspecialchars($periodo_valor, ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >
                            <?php if (isset($errores['periodo'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars((string) $errores['periodo'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                            <div class="form-text">Formato AAAA-MM. Si el período ya existe, el documento y el archivo se sobrescribirán.</div>
                        </div>

                        <div class="mb-3">
                            <label for="archivo" class="form-label">Documento</label>
                            <input
                                type="file"
                                class="form-control<?= isset($errores['archivo']) ? ' is-invalid' : '' ?>"
                                id="archivo"
                                name="archivo"
                                accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                                required
                            >
                            <?php if (isset($errores['archivo'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars((string) $errores['archivo'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                            <div class="form-text">JPG, PNG o PDF, máximo 5 MB.</div>
                        </div>

                        <div class="d-grid gap-2 d-sm-flex justify-content-sm-end">
                            <a href="?c=Dashboard&amp;a=index" class="btn btn-outline-secondary">Cancelar</a>
                            <button type="submit" class="btn btn-primary">Publicar Debe-Haber</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>
</body>
</html>