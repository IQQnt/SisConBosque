<?php
declare(strict_types=1);

$app_name = defined('APP_NAME') ? APP_NAME : 'ASOBOSQUE';
$periodos = is_array($periodos ?? null) ? $periodos : [];
$periodo_seleccionado = $periodo_seleccionado ?? null;
$debe_haber = is_array($debe_haber ?? null) ? $debe_haber : null;

$documento_id = $debe_haber !== null ? (int) ($debe_haber['id'] ?? 0) : 0;
$documento_tipo = $debe_haber !== null ? (string) ($debe_haber['tipo'] ?? '') : '';
$documento_url = $documento_id > 0
    ? 'archivo.php?tipo=debe_haber&id=' . $documento_id
    : '';
$documento_url_escapada = htmlspecialchars($documento_url, ENT_QUOTES, 'UTF-8');
$documento_periodo = $debe_haber !== null ? (string) ($debe_haber['periodo'] ?? '') : '';
$publicado_en = $debe_haber !== null
    ? format_fecha((string) ($debe_haber['subido_en'] ?? ''))
    : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transparencia — Debe-Haber | <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php
require dirname(__DIR__) . '/layouts/navbar.php';
?>

<main class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h4 mb-1">Transparencia — Debe-Haber</h1>
            <p class="text-muted small mb-0">Documento mensual de rendición de cuentas de la Junta Directiva.</p>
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

    <?php if (empty($periodos)): ?>
        <div class="alert alert-info" role="alert">
            Aún no hay documentos de Debe-Haber publicados.
        </div>
    <?php else: ?>
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <form method="GET" action="" class="row g-2 align-items-end">
                    <input type="hidden" name="c" value="DebeHaber">
                    <input type="hidden" name="a" value="ver">
                    <div class="col-sm-8 col-md-5">
                        <label for="periodo" class="form-label mb-1">Período</label>
                        <select name="periodo" id="periodo" class="form-select" required>
                            <?php foreach ($periodos as $fila): ?>
                                <?php $p = (string) ($fila['periodo'] ?? ''); ?>
                                <option value="<?= htmlspecialchars($p, ENT_QUOTES, 'UTF-8') ?>" <?= $p === $periodo_seleccionado ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-primary">Ver período</button>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($periodo_seleccionado !== null && $debe_haber === null): ?>
            <div class="alert alert-info" role="alert">
                No hay Debe-Haber publicado para el período
                <strong><?= htmlspecialchars((string) $periodo_seleccionado, ENT_QUOTES, 'UTF-8') ?></strong>.
            </div>
        <?php elseif ($debe_haber !== null): ?>
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <strong>Período <?= htmlspecialchars($documento_periodo, ENT_QUOTES, 'UTF-8') ?></strong>
                        <?php if ($publicado_en !== ''): ?>
                            <span class="text-muted small ms-2">Publicado: <?= htmlspecialchars($publicado_en, ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>
                    <a href="<?= $documento_url_escapada ?>" class="btn btn-outline-primary btn-sm" download>
                        Descargar documento
                    </a>
                </div>
                <div class="card-body">
                    <?php if ($documento_tipo === 'imagen'): ?>
                        <img
                            src="<?= $documento_url_escapada ?>"
                            class="img-fluid rounded border mx-auto d-block"
                            alt="Debe-Haber del período <?= htmlspecialchars($documento_periodo, ENT_QUOTES, 'UTF-8') ?>"
                        >
                    <?php elseif ($documento_tipo === 'pdf'): ?>
                        <iframe
                            src="<?= $documento_url_escapada ?>"
                            class="w-100 rounded border"
                            height="800"
                            title="Debe-Haber del período <?= htmlspecialchars($documento_periodo, ENT_QUOTES, 'UTF-8') ?>"
                        ></iframe>
                    <?php else: ?>
                        <div class="alert alert-warning mb-0" role="alert">
                            El documento de este período no tiene un formato reconocible.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</main>
</body>
</html>