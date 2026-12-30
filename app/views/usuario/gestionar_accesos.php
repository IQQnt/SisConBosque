<?php
declare(strict_types=1);

$app_name = defined('APP_NAME') ? APP_NAME : 'ASOBOSQUE';
$nombre_usuario = htmlspecialchars((string) ($_SESSION['nombre'] ?? ''), ENT_QUOTES, 'UTF-8');
$codigo_vivienda = htmlspecialchars((string) ($vivienda['codigo'] ?? ''), ENT_QUOTES, 'UTF-8');
$vivienda_id = (int) ($vivienda['id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionar accesos | <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="?c=Dashboard&amp;a=index"><?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></a>
        <div class="d-flex align-items-center text-white gap-3">
            <a href="?c=Dashboard&amp;a=index" class="btn btn-outline-light btn-sm">Dashboard</a>
            <span class="badge bg-secondary"><?= htmlspecialchars((string) ($_SESSION['rol'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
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
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h4 mb-0">Accesos de vivienda <?= $codigo_vivienda ?></h1>
            <span class="text-muted small">Gestiona los usuarios con acceso a esta vivienda.</span>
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

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white">
            <strong>Crear acceso de inquilino</strong>
        </div>
        <div class="card-body">
            <p class="text-muted small mb-3">
                Se generará un usuario y contraseña aleatorios. Las credenciales se mostrarán una sola vez.
            </p>
            <form method="POST" action="?c=AccesoVivienda&amp;a=crearInquilino"
                  onsubmit="this.querySelector('button[type=submit]').disabled=true; return true;">
                <?= csrf_field() ?>
                <?= request_id::field() ?>
                <input type="hidden" name="vivienda_id" value="<?= $vivienda_id ?>">
                <button type="submit" class="btn btn-primary">Crear acceso de inquilino</button>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white">
            <strong>Accesos actuales</strong>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Usuario</th>
                        <th>Nombre</th>
                        <th>Cédula</th>
                        <th>Tipo</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($accesos)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No hay accesos registrados para esta vivienda.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($accesos as $acceso): ?>
                            <?php
                                $acceso_id = (int) ($acceso['id'] ?? 0);
                                $username = (string) ($acceso['username'] ?? '');
                                $nombre = (string) ($acceso['nombre'] ?? '');
                                $cedula = (string) ($acceso['cedula'] ?? '');
                                $etiqueta = $username !== '' ? $username : ($cedula !== '' ? $cedula : ('ID ' . (int) ($acceso['usuario_id'] ?? 0)));
                                $tipo = (string) ($acceso['tipo'] ?? '');
                                $activo = (int) ($acceso['activo'] ?? 0) === 1;
                                $puede_revocar = $activo && $tipo === 'inquilino';
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($nombre !== '' ? $nombre : '—', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($cedula !== '' ? $cedula : '—', ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <?php if ($tipo === 'titular'): ?>
                                        <span class="badge bg-primary">Titular</span>
                                    <?php elseif ($tipo === 'inquilino'): ?>
                                        <span class="badge bg-info text-dark">Inquilino</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><?= htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($activo): ?>
                                        <span class="badge bg-success">Activo</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Revocado</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <?php if ($puede_revocar): ?>
                                        <form method="POST" action="?c=AccesoVivienda&amp;a=revocar" class="m-0"
                                              onsubmit="if (!confirm('¿Revocar este acceso de inquilino? El usuario perderá el acceso inmediatamente.')) { return false; } this.querySelector('button[type=submit]').disabled=true; return true;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= $acceso_id ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Revocar</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php if (is_array($credenciales) && isset($credenciales['username'], $credenciales['password'])): ?>
    <?php
        $cred_user = htmlspecialchars((string) $credenciales['username'], ENT_QUOTES, 'UTF-8');
        $cred_pass = htmlspecialchars((string) $credenciales['password'], ENT_QUOTES, 'UTF-8');
        $cred_viv = htmlspecialchars((string) ($credenciales['vivienda'] ?? $codigo_vivienda), ENT_QUOTES, 'UTF-8');
    ?>
    <div class="modal fade" id="modalCredenciales" tabindex="-1" aria-labelledby="modalCredencialesLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalCredencialesLabel">Credenciales del inquilino</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning" role="alert">
                        Estas credenciales <strong>no se volverán a mostrar</strong>. Cópialas y entrégalas al inquilino ahora.
                    </div>
                    <p class="mb-2"><strong>Vivienda:</strong> <?= $cred_viv ?></p>
                    <div class="mb-3">
                        <label for="credUsername" class="form-label">Usuario</label>
                        <input type="text" class="form-control" id="credUsername" value="<?= $cred_user ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label for="credPassword" class="form-label">Contraseña</label>
                        <input type="text" class="form-control" id="credPassword" value="<?= $cred_pass ?>" readonly>
                    </div>
                    <button type="button" class="btn btn-outline-primary btn-sm" id="btnCopiarCredenciales">Copiar credenciales</button>
                    <span id="copiarEstado" class="small text-success ms-2" aria-live="polite"></span>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (is_array($credenciales) && isset($credenciales['username'], $credenciales['password'])): ?>
<script>
(function () {
    var modalEl = document.getElementById('modalCredenciales');
    if (modalEl && window.bootstrap) {
        var modal = new bootstrap.Modal(modalEl);
        modal.show();
    }

    var btn = document.getElementById('btnCopiarCredenciales');
    var estado = document.getElementById('copiarEstado');
    if (btn) {
        btn.addEventListener('click', function () {
            var u = document.getElementById('credUsername').value;
            var p = document.getElementById('credPassword').value;
            var texto = 'Usuario: ' + u + '\nContraseña: ' + p;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(texto).then(function () {
                    if (estado) { estado.textContent = 'Copiado.'; }
                }, function () {
                    if (estado) { estado.textContent = 'No se pudo copiar automáticamente.'; }
                });
            } else {
                var ta = document.createElement('textarea');
                ta.value = texto;
                document.body.appendChild(ta);
                ta.select();
                try {
                    document.execCommand('copy');
                    if (estado) { estado.textContent = 'Copiado.'; }
                } catch (e) {
                    if (estado) { estado.textContent = 'No se pudo copiar automáticamente.'; }
                }
                document.body.removeChild(ta);
            }
        });
    }
})();
</script>
<?php endif; ?>
</body>
</html>
