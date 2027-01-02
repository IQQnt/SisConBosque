<?php
declare(strict_types=1);

$app_name = defined('APP_NAME') ? APP_NAME : 'ASOBOSQUE';
$rol_query = $rol_filtro !== null ? '&amp;rol=' . urlencode($rol_filtro) : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios | <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php
require dirname(__DIR__, 2) . '/layouts/navbar.php';
?>

<main class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h4 mb-0">Usuarios</h1>
            <span class="text-muted small">Total registrados: <?= (int) $total ?></span>
        </div>
        <a href="?c=Usuario&amp;a=crear" class="btn btn-primary btn-sm">Crear usuario</a>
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

    <form method="GET" action="" class="row g-2 align-items-end mb-3">
        <input type="hidden" name="c" value="Usuario">
        <input type="hidden" name="a" value="listar">
        <div class="col-auto">
            <label for="filtro-rol" class="form-label small text-muted mb-1">Filtrar por rol</label>
            <select id="filtro-rol" name="rol" class="form-select form-select-sm">
                <option value="" <?= $rol_filtro === null ? 'selected' : '' ?>>Todos</option>
                <option value="admin" <?= $rol_filtro === 'admin' ? 'selected' : '' ?>>Administrador</option>
                <option value="junta" <?= $rol_filtro === 'junta' ? 'selected' : '' ?>>Junta Directiva</option>
                <option value="usuario" <?= $rol_filtro === 'usuario' ? 'selected' : '' ?>>Usuario</option>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-outline-secondary btn-sm">Filtrar</button>
            <?php if ($rol_filtro !== null): ?>
                <a href="?c=Usuario&amp;a=listar" class="btn btn-link btn-sm text-decoration-none">Limpiar</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nombre</th>
                        <th>Usuario</th>
                        <th>Cédula</th>
                        <th>Email</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Creado en</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($usuarios)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            No hay usuarios registrados.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($usuarios as $usuario): ?>
                        <?php
                        $rol_u = (string) ($usuario['rol'] ?? '');
                        $rol_etiqueta = match ($rol_u) {
                            'admin' => 'Administrador',
                            'junta' => 'Junta Directiva',
                            'usuario' => 'Usuario',
                            default => $rol_u,
                        };
                        $rol_clase = match ($rol_u) {
                            'admin' => 'bg-primary',
                            'junta' => 'bg-info text-dark',
                            'usuario' => 'bg-secondary',
                            default => 'bg-secondary',
                        };
                        ?>
                        <tr>
                            <td class="fw-semibold">
                                <?= htmlspecialchars((string) ($usuario['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <?php $username_u = (string) ($usuario['username'] ?? ''); ?>
                                <?= $username_u !== '' ? htmlspecialchars($username_u, ENT_QUOTES, 'UTF-8') : '<span class="text-muted">-</span>' ?>
                            </td>
                            <td>
                                <?php $cedula_u = (string) ($usuario['cedula'] ?? ''); ?>
                                <?= $cedula_u !== '' ? htmlspecialchars($cedula_u, ENT_QUOTES, 'UTF-8') : '<span class="text-muted">-</span>' ?>
                            </td>
                            <td>
                                <?php $email_u = (string) ($usuario['email'] ?? ''); ?>
                                <?= $email_u !== '' ? htmlspecialchars($email_u, ENT_QUOTES, 'UTF-8') : '<span class="text-muted">-</span>' ?>
                            </td>
                            <td>
                                <span class="badge <?= htmlspecialchars($rol_clase, ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($rol_etiqueta, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td>
                                <?php if ((int) ($usuario['activo'] ?? 0) === 1): ?>
                                    <span class="badge bg-success">Activo</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= htmlspecialchars(format_fecha_corta((string) ($usuario['creado_en'] ?? '')), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="text-end">
                                <a href="?c=Usuario&amp;a=editar&amp;id=<?= (int) $usuario['id'] ?>" class="btn btn-outline-primary btn-sm">
                                    Editar
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($total_paginas > 1): ?>
        <nav aria-label="Paginación de usuarios" class="mt-3">
            <ul class="pagination justify-content-center mb-0">
                <li class="page-item <?= $pagina <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?c=Usuario&amp;a=listar<?= $rol_query ?>&amp;p=<?= max(1, $pagina - 1) ?>">Anterior</a>
                </li>
                <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                    <li class="page-item <?= $i === $pagina ? 'active' : '' ?>">
                        <a class="page-link" href="?c=Usuario&amp;a=listar<?= $rol_query ?>&amp;p=<?= $i ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $pagina >= $total_paginas ? 'disabled' : '' ?>">
                    <a class="page-link" href="?c=Usuario&amp;a=listar<?= $rol_query ?>&amp;p=<?= min($total_paginas, $pagina + 1) ?>">Siguiente</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</main>

<?php if (is_array($credenciales ?? null) && isset($credenciales['identificador'], $credenciales['password'])): ?>
    <?php
        $cred_identificador = htmlspecialchars((string) $credenciales['identificador'], ENT_QUOTES, 'UTF-8');
        $cred_password = htmlspecialchars((string) $credenciales['password'], ENT_QUOTES, 'UTF-8');
        $cred_nombre = htmlspecialchars((string) ($credenciales['nombre'] ?? $credenciales['identificador']), ENT_QUOTES, 'UTF-8');
    ?>
    <div class="modal fade" id="modalCredencialesUsuario" tabindex="-1" aria-labelledby="modalCredencialesUsuarioLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalCredencialesUsuarioLabel">Credenciales del usuario</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning" role="alert">
                        Esta contraseña <strong>no se volverá a mostrar</strong>. Cópiala y entrégala al usuario ahora.
                    </div>
                    <p class="mb-2"><strong>Usuario:</strong> <?= $cred_nombre ?></p>
                    <div class="mb-3">
                        <label for="credIdentificador" class="form-label">Identificador de acceso</label>
                        <input type="text" class="form-control" id="credIdentificador" value="<?= $cred_identificador ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label for="credPasswordUsuario" class="form-label">Contraseña</label>
                        <input type="text" class="form-control" id="credPasswordUsuario" value="<?= $cred_password ?>" readonly>
                    </div>
                    <button type="button" class="btn btn-outline-primary btn-sm" id="btnCopiarCredencialesUsuario">Copiar credenciales</button>
                    <span id="copiarEstadoUsuario" class="small text-success ms-2" aria-live="polite"></span>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (is_array($credenciales ?? null) && isset($credenciales['identificador'], $credenciales['password'])): ?>
<script>
(function () {
    var modalEl = document.getElementById('modalCredencialesUsuario');
    if (modalEl && window.bootstrap) {
        var modal = new bootstrap.Modal(modalEl);
        modal.show();
    }

    var btn = document.getElementById('btnCopiarCredencialesUsuario');
    var estado = document.getElementById('copiarEstadoUsuario');
    if (btn) {
        btn.addEventListener('click', function () {
            var u = document.getElementById('credIdentificador').value;
            var p = document.getElementById('credPasswordUsuario').value;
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
