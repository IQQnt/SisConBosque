<?php
declare(strict_types=1);

$app_name = defined('APP_NAME') ? APP_NAME : 'ASOBOSQUE';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración inicial | <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 p-md-5">
                    <h1 class="h4 text-center mb-2">Configuración inicial</h1>
                    <p class="text-muted text-center small mb-4">
                        Crea la cuenta del primer administrador para inicializar <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?>.
                    </p>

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

                    <form method="POST" action="?c=Setup&amp;a=crear">
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="nombre" class="form-label">Nombre completo</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" maxlength="100" required>
                        </div>

                        <div class="mb-3">
                            <label for="cedula" class="form-label">Cédula</label>
                            <input type="text" class="form-control" id="cedula" name="cedula" maxlength="20" required>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Correo electrónico</label>
                            <input type="email" class="form-control" id="email" name="email" maxlength="100" required>
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label">Contraseña</label>
                            <input type="password" class="form-control" id="password" name="password" minlength="8" required>
                            <div class="form-text">Mínimo 8 caracteres.</div>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Crear administrador inicial</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
</body>
</html>
