<?php
declare(strict_types=1);

$app_name = defined('APP_NAME') ? APP_NAME : 'ASOBOSQUE';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activar cuenta | <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 p-md-5">
                    <h1 class="h4 text-center mb-2">Activar cuenta</h1>
                    <p class="text-muted text-center small mb-4">
                        Ingresa tu cédula o correo electrónico junto con el código de activación entregado por la Junta Directiva.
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

                    <form method="POST" action="?c=Activacion&amp;a=verificarCodigo">
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="identificador" class="form-label">Cédula o correo electrónico</label>
                            <input
                                type="text"
                                class="form-control"
                                id="identificador"
                                name="identificador"
                                maxlength="100"
                                required
                                autofocus
                            >
                        </div>

                        <div class="mb-4">
                            <label for="codigo" class="form-label">Código de activación</label>
                            <input
                                type="text"
                                class="form-control text-uppercase"
                                id="codigo"
                                name="codigo"
                                minlength="8"
                                maxlength="8"
                                placeholder="Ej: A1B2C3D4"
                                autocomplete="off"
                                required
                            >
                            <div class="form-text">8 caracteres hexadecimales en mayúsculas.</div>
                        </div>

                        <div class="d-grid mb-3">
                            <button type="submit" class="btn btn-primary">Verificar código</button>
                        </div>
                    </form>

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
