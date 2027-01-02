<?php
declare(strict_types=1);

$app_name = defined('APP_NAME') ? APP_NAME : 'ASOBOSQUE';
$es_edicion = is_array($usuario ?? null);

$rol_valor = old_get('rol', $es_edicion ? (string) ($usuario['rol'] ?? 'usuario') : 'usuario');
$nombre_valor = old_get('nombre', $es_edicion ? (string) ($usuario['nombre'] ?? '') : '');
$username_valor = old_get('username', $es_edicion ? (string) ($usuario['username'] ?? '') : '');
$cedula_valor = old_get('cedula', $es_edicion ? (string) ($usuario['cedula'] ?? '') : '');
$email_valor = old_get('email', $es_edicion ? (string) ($usuario['email'] ?? '') : '');
$telefono_valor = old_get('telefono', $es_edicion ? (string) ($usuario['telefono'] ?? '') : '');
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
<?php
$nav_extra_links = [
    ['href' => '?c=Usuario&a=listar', 'label' => 'Usuarios'],
];
require dirname(__DIR__, 2) . '/layouts/navbar.php';
?>

<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h1 class="h4 mb-0"><?= htmlspecialchars((string) $titulo, ENT_QUOTES, 'UTF-8') ?></h1>
                        <a href="?c=Usuario&amp;a=listar" class="btn btn-outline-secondary btn-sm">Volver</a>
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

                    <form method="POST"
                          action="<?= htmlspecialchars((string) $accion_url, ENT_QUOTES, 'UTF-8') ?>"
                          onsubmit="this.querySelector('button[type=submit]').disabled=true; return true;"
                          novalidate>
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="rol" class="form-label">Rol</label>
                            <select
                                class="form-select<?= isset($errores['rol']) ? ' is-invalid' : '' ?>"
                                id="rol"
                                name="rol"
                                required
                            >
                                <option value="usuario" <?= $rol_valor === 'usuario' ? 'selected' : '' ?>>Usuario</option>
                                <option value="junta" <?= $rol_valor === 'junta' ? 'selected' : '' ?>>Junta Directiva</option>
                                <option value="admin" <?= $rol_valor === 'admin' ? 'selected' : '' ?>>Administrador</option>
                            </select>
                            <?php if (isset($errores['rol'])): ?>
                                <div class="invalid-feedback">
                                    <?= htmlspecialchars((string) $errores['rol'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="nombre" class="form-label">Nombre completo</label>
                            <input
                                type="text"
                                class="form-control<?= isset($errores['nombre']) ? ' is-invalid' : '' ?>"
                                id="nombre"
                                name="nombre"
                                maxlength="100"
                                value="<?= htmlspecialchars($nombre_valor, ENT_QUOTES, 'UTF-8') ?>"
                            >
                            <?php if (isset($errores['nombre'])): ?>
                                <div class="invalid-feedback">
                                    <?= htmlspecialchars((string) $errores['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="alert alert-light border small text-muted py-2 mb-3">
                            Ingresa al menos uno de los siguientes identificadores: <strong>usuario</strong>, <strong>cédula</strong> o <strong>correo electrónico</strong>.
                        </div>

                        <div class="mb-3">
                            <label for="username" class="form-label">Usuario (opcional)</label>
                            <input
                                type="text"
                                class="form-control<?= isset($errores['username']) ? ' is-invalid' : '' ?>"
                                id="username"
                                name="username"
                                maxlength="50"
                                value="<?= htmlspecialchars($username_valor, ENT_QUOTES, 'UTF-8') ?>"
                                autocomplete="off"
                            >
                            <?php if (isset($errores['username'])): ?>
                                <div class="invalid-feedback">
                                    <?= htmlspecialchars((string) $errores['username'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="cedula" class="form-label">Cédula</label>
                            <input
                                type="text"
                                class="form-control<?= isset($errores['cedula']) ? ' is-invalid' : '' ?>"
                                id="cedula"
                                name="cedula"
                                maxlength="20"
                                value="<?= htmlspecialchars($cedula_valor, ENT_QUOTES, 'UTF-8') ?>"
                            >
                            <?php if (isset($errores['cedula'])): ?>
                                <div class="invalid-feedback">
                                    <?= htmlspecialchars((string) $errores['cedula'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Correo electrónico</label>
                            <input
                                type="email"
                                class="form-control<?= isset($errores['email']) ? ' is-invalid' : '' ?>"
                                id="email"
                                name="email"
                                maxlength="100"
                                value="<?= htmlspecialchars($email_valor, ENT_QUOTES, 'UTF-8') ?>"
                            >
                            <?php if (isset($errores['email'])): ?>
                                <div class="invalid-feedback">
                                    <?= htmlspecialchars((string) $errores['email'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="telefono" class="form-label">Teléfono</label>
                            <input
                                type="text"
                                class="form-control<?= isset($errores['telefono']) ? ' is-invalid' : '' ?>"
                                id="telefono"
                                name="telefono"
                                maxlength="20"
                                value="<?= htmlspecialchars($telefono_valor, ENT_QUOTES, 'UTF-8') ?>"
                            >
                            <?php if (isset($errores['telefono'])): ?>
                                <div class="invalid-feedback">
                                    <?= htmlspecialchars((string) $errores['telefono'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if (!$es_edicion): ?>
                            <div class="mb-4">
                                <label for="password" class="form-label">Contraseña (opcional)</label>
                                <input
                                    type="password"
                                    class="form-control<?= isset($errores['password']) ? ' is-invalid' : '' ?>"
                                    id="password"
                                    name="password"
                                    minlength="8"
                                    autocomplete="new-password"
                                >
                                <?php if (isset($errores['password'])): ?>
                                    <div class="invalid-feedback">
                                        <?= htmlspecialchars((string) $errores['password'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                                <div class="form-text">
                                    Si la dejas vacía, se generará una contraseña temporal aleatoria y se mostrará una sola vez.
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="d-grid gap-2 d-sm-flex justify-content-sm-end">
                            <a href="?c=Usuario&amp;a=listar" class="btn btn-outline-secondary">Cancelar</a>
                            <button type="submit" class="btn btn-primary">
                                <?= htmlspecialchars((string) $boton_texto, ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        </div>
                    </form>

                    <?php if ($es_edicion): ?>
                        <?php
                        $esta_activo = (int) ($usuario['activo'] ?? 0) === 1;
                        $es_mismo_usuario = (int) ($usuario['id'] ?? 0) === (int) ($_SESSION['usuario_id'] ?? 0);
                        ?>
                        <hr class="my-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <span class="text-muted small me-2">Estado actual:</span>
                                <?php if ($esta_activo): ?>
                                    <span class="badge bg-success">Activo</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactivo</span>
                                <?php endif; ?>
                            </div>

                            <div class="d-flex flex-wrap gap-2">
                                <?php if (!$es_mismo_usuario): ?>
                                    <form method="POST"
                                          action="?c=Usuario&amp;a=resetPassword"
                                          class="m-0"
                                          onsubmit="if (!confirm('¿Generar una nueva contraseña temporal? La contraseña actual dejará de funcionar y se cerrarán las sesiones activas del usuario.')) { return false; } this.querySelector('button[type=submit]').disabled=true; return true;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $usuario['id'] ?>">
                                        <button type="submit" class="btn btn-outline-warning btn-sm">Resetear contraseña</button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($esta_activo && !$es_mismo_usuario): ?>
                                    <form method="POST"
                                          action="?c=Usuario&amp;a=desactivar"
                                          class="m-0"
                                          onsubmit="if (!confirm('¿Desactivar este usuario? Su sesión activa se cerrará inmediatamente.')) { return false; } this.querySelector('button[type=submit]').disabled=true; return true;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $usuario['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Desactivar usuario</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>
</body>
</html>
