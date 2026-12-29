<?php
declare(strict_types=1);

$app_name = defined('APP_NAME') ? APP_NAME : 'ASOBOSQUE';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión | <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 p-md-5">
                    <h1 class="h4 text-center mb-2">Iniciar sesión</h1>
                    <p class="text-muted text-center small mb-4">
                        <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <?php if (!empty($flash_error)): ?>
                        <div class="alert alert-danger" role="alert">
                            <?= htmlspecialchars((string) $flash_error, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($flash_exito)): ?>
                        <div class="alert alert-success" role="alert">
                            <?= htmlspecialchars((string) $flash_exito, ENT_QUOTES, 'UTF-8') ?>
                            <?php if (str_contains((string) $flash_exito, 'Cuenta activada')): ?>
                                <a href="?c=Auth&amp;a=login" class="alert-link">Ingresa aquí →</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="?c=Auth&amp;a=login">
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="identifier" class="form-label">Correo, cédula o usuario</label>
                            <input type="text" class="form-control" id="identifier" name="identifier" maxlength="100" required autofocus>
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label">Contraseña</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>

                        <div class="d-grid mb-3">
                            <button type="submit" class="btn btn-primary">Ingresar</button>
                        </div>
                    </form>

                    <div class="text-center small">
                        <a href="?c=Activacion&amp;a=index" class="text-decoration-none">
                            ¿Primera vez? Activa tu cuenta con tu código
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
</body>
</html>
