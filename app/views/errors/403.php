<?php
declare(strict_types=1);

$hay_sesion = isset($_SESSION['usuario_id']);
$app_name = defined('APP_NAME') ? APP_NAME : 'ASOBOSQUE';
$nombre_usuario = (string) ($_SESSION['nombre'] ?? '');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 — Acceso denegado | <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php if ($hay_sesion): ?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="?c=Dashboard&amp;a=index"><?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></a>
        <div class="d-flex align-items-center text-white">
            <?php if ($nombre_usuario !== ''): ?>
                <span class="me-3 small"><?= htmlspecialchars($nombre_usuario, ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
            <a href="?c=Dashboard&amp;a=index" class="btn btn-outline-light btn-sm">Mi dashboard</a>
        </div>
    </div>
</nav>
<?php endif; ?>

<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 p-md-5 text-center">
                    <div class="display-4 fw-bold text-danger mb-2">403</div>
                    <h1 class="h4 mb-3">Acceso denegado</h1>
                    <p class="text-muted mb-4">
                        No tienes permisos para acceder a este recurso o realizar esta acción.
                    </p>
                    <?php if ($hay_sesion): ?>
                        <a href="?c=Dashboard&amp;a=index" class="btn btn-primary">Volver a mi dashboard</a>
                    <?php else: ?>
                        <a href="?c=Auth&amp;a=login" class="btn btn-primary">Ir al login</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>
</body>
</html>
