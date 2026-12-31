<?php
declare(strict_types=1);

if (!isset($_SESSION['usuario_id'])) {
    return;
}

$nav_app_name = defined('APP_NAME') ? APP_NAME : 'ASOBOSQUE';
$nav_usuario_id = (int) $_SESSION['usuario_id'];
$nav_rol = (string) ($_SESSION['rol'] ?? '');
$nav_nombre = (string) ($_SESSION['nombre'] ?? '');
$nav_extra_links = is_array($nav_extra_links ?? null) ? $nav_extra_links : [];

$nav_notificaciones_activas = false;
$nav_no_leidas = 0;

try {
    $nav_pdo = db_connect();
    $nav_usuario = (new UsuarioRepository($nav_pdo))->obtenerPorId($nav_usuario_id);
    $nav_notificaciones_activas = $nav_usuario !== null
        && (int) ($nav_usuario['notificaciones_activas'] ?? 1) === 1;

    if ($nav_notificaciones_activas) {
        $nav_no_leidas = (new NotificacionRepository($nav_pdo))->contarNoLeidas($nav_usuario_id);
    }
} catch (Throwable $e) {
    error_log('[NAVBAR] No se pudieron cargar las notificaciones: ' . $e->getMessage());
}

$nav_rol_etiqueta = match ($nav_rol) {
    'admin' => 'Administrador',
    'junta' => 'Junta Directiva',
    'usuario' => 'Usuario',
    default => $nav_rol,
};
$nav_rol_clase = match ($nav_rol) {
    'admin' => 'bg-primary',
    'junta' => 'bg-success',
    'usuario' => 'bg-secondary',
    default => 'bg-secondary',
};
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="?c=Dashboard&amp;a=index"><?= htmlspecialchars($nav_app_name, ENT_QUOTES, 'UTF-8') ?></a>
        <div class="d-flex align-items-center flex-wrap text-white gap-2">
            <a href="?c=Dashboard&amp;a=index" class="btn btn-outline-light btn-sm">Dashboard</a>
            <?php foreach ($nav_extra_links as $nav_link): ?>
                <?php if (is_array($nav_link) && isset($nav_link['href'], $nav_link['label'])): ?>
                    <a href="<?= htmlspecialchars((string) $nav_link['href'], ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-light btn-sm">
                        <?= htmlspecialchars((string) $nav_link['label'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if ($nav_notificaciones_activas): ?>
                <a href="?c=Notificacion&amp;a=listar" class="btn btn-outline-light btn-sm d-inline-flex align-items-center gap-1">
                    Notificaciones
                    <span class="badge rounded-pill bg-danger"><?= (int) $nav_no_leidas ?></span>
                </a>
            <?php endif; ?>
            <span class="badge <?= htmlspecialchars($nav_rol_clase, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($nav_rol_etiqueta, ENT_QUOTES, 'UTF-8') ?></span>
            <?php if ($nav_nombre !== ''): ?>
                <span class="small"><?= htmlspecialchars($nav_nombre, ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
            <form method="POST" action="?c=Auth&amp;a=logout" class="m-0">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-light btn-sm">Cerrar sesión</button>
            </form>
        </div>
    </div>
</nav>
