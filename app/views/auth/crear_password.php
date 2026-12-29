<?php
declare(strict_types=1);

$app_name = defined('APP_NAME') ? APP_NAME : 'ASOBOSQUE';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear contraseña | <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 p-md-5">
                    <h1 class="h4 text-center mb-2">Crear contraseña</h1>
                    <p class="text-muted text-center small mb-4">
                        Define la contraseña con la que ingresarás al sistema a partir de ahora.
                    </p>

                    <?php if (!empty($flash_exito)): ?>
                        <div class="alert alert-success" role="alert">
                            <?= htmlspecialchars((string) $flash_exito, ENT_QUOTES, 'UTF-8') ?>
                            <a href="?c=Auth&amp;a=login" class="alert-link">Ingresa aquí →</a>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($flash_error)): ?>
                        <div class="alert alert-danger" role="alert">
                            <?= htmlspecialchars((string) $flash_error, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <?php if (empty($flash_exito)): ?>
                        <form method="POST" action="?c=Activacion&amp;a=crearPassword">
                            <?= csrf_field() ?>

                            <div class="mb-3">
                                <label for="password" class="form-label">Contraseña</label>
                                <input
                                    type="password"
                                    class="form-control"
                                    id="password"
                                    name="password"
                                    minlength="8"
                                    autocomplete="new-password"
                                    required
                                    autofocus
                                >
                                <div class="form-text">Mínimo 8 caracteres.</div>
                            </div>

                            <div class="mb-4">
                                <label for="confirmar_password" class="form-label">Confirmar contraseña</label>
                                <input
                                    type="password"
                                    class="form-control"
                                    id="confirmar_password"
                                    name="confirmar_password"
                                    minlength="8"
                                    autocomplete="new-password"
                                    required
                                >
                            </div>

                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-primary">Activar cuenta</button>
                            </div>
                        </form>
                    <?php endif; ?>

                    <div class="text-center small">
                        <a href="?c=Auth&amp;a=login" class="text-decoration-none">
                            ¿Ya activaste tu cuenta? Inicia sesión
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
</body>
</html>
