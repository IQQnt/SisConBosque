<?php
declare(strict_types=1);

$app_name = defined('APP_NAME') ? APP_NAME : 'ASOBOSQUE';
$nombre_usuario = htmlspecialchars((string) ($_SESSION['nombre'] ?? ''), ENT_QUOTES, 'UTF-8');
$es_edicion = is_array($vivienda ?? null);

$codigo_valor = old_get('codigo', $es_edicion ? (string) ($vivienda['codigo'] ?? '') : '');
$propietario_valor = old_get(
    'propietario_id',
    $es_edicion ? (string) ($vivienda['propietario_id'] ?? '') : ''
);
$tiene_old = isset($_SESSION['old']) && is_array($_SESSION['old']);
$activa_valor = $tiene_old
    ? (isset($_SESSION['old']['activa']) ? 1 : 0)
    : ($es_edicion ? (int) ($vivienda['activa'] ?? 1) : 1);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars((string) $titulo, ENT_QUOTES, 'UTF-8') ?> | <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="?c=Dashboard&amp;a=index"><?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></a>
        <div class="d-flex align-items-center text-white gap-3">
            <a href="?c=Vivienda&amp;a=listar" class="btn btn-outline-light btn-sm">Viviendas</a>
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
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h1 class="h4 mb-0"><?= htmlspecialchars((string) $titulo, ENT_QUOTES, 'UTF-8') ?></h1>
                        <a href="?c=Vivienda&amp;a=listar" class="btn btn-outline-secondary btn-sm">Volver</a>
                    </div>

                    <?php if (!empty($flash_error)): ?>
                        <div class="alert alert-danger" role="alert">
                            <?= htmlspecialchars((string) $flash_error, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($errores)): ?>
                        <div class="alert alert-danger" role="alert">
                            Corrige <?= count($errores) ?> campo<?= count($errores) === 1 ? '' : 's' ?> antes de continuar.
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?= htmlspecialchars((string) $accion_url, ENT_QUOTES, 'UTF-8') ?>" novalidate>
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="codigo" class="form-label">Código de vivienda</label>
                            <input
                                type="text"
                                class="form-control<?= isset($errores['codigo']) ? ' is-invalid' : '' ?>"
                                id="codigo"
                                name="codigo"
                                maxlength="20"
                                value="<?= htmlspecialchars($codigo_valor, ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >
                            <?php if (isset($errores['codigo'])): ?>
                                <div class="invalid-feedback">
                                    <?= htmlspecialchars((string) $errores['codigo'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                            <div class="form-text">Ejemplo: R1, R2, A-10.</div>
                        </div>

                        <div class="mb-3">
                            <label for="propietario_id" class="form-label">Propietario (titular)</label>
                            <select
                                class="form-select<?= isset($errores['propietario_id']) ? ' is-invalid' : '' ?>"
                                id="propietario_id"
                                name="propietario_id"
                                required
                            >
                                <option value="">Selecciona un usuario...</option>
                                <?php foreach ($propietarios as $usuario): ?>
                                    <?php
                                    $uid = (string) $usuario['id'];
                                    $etiqueta = trim((string) ($usuario['nombre'] ?? ''));
                                    if (!empty($usuario['cedula'])) {
                                        $etiqueta .= ' — ' . (string) $usuario['cedula'];
                                    }
                                    if ($etiqueta === '') {
                                        $etiqueta = (string) ($usuario['email'] ?? 'Usuario #' . $uid);
                                    }
                                    ?>
                                    <option value="<?= htmlspecialchars($uid, ENT_QUOTES, 'UTF-8') ?>" <?= $propietario_valor === $uid ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errores['propietario_id'])): ?>
                                <div class="invalid-feedback">
                                    <?= htmlspecialchars((string) $errores['propietario_id'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="form-check form-switch mb-4">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                role="switch"
                                id="activa"
                                name="activa"
                                value="1"
                                <?= $activa_valor === 1 ? 'checked' : '' ?>
                            >
                            <label class="form-check-label" for="activa">Vivienda activa</label>
                        </div>

                        <div class="d-grid gap-2 d-sm-flex justify-content-sm-end">
                            <a href="?c=Vivienda&amp;a=listar" class="btn btn-outline-secondary">Cancelar</a>
                            <button type="submit" class="btn btn-primary">
                                <?= htmlspecialchars((string) $boton_texto, ENT_QUOTES, 'UTF-8') ?>
                            </button>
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
