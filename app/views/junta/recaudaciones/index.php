<?php
declare(strict_types=1);

$app_name = defined('APP_NAME') ? APP_NAME : 'ASOBOSQUE';
$recaudaciones = is_array($recaudaciones ?? null) ? $recaudaciones : [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recaudaciones extraordinarias | <?= htmlspecialchars($app_name, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php
$nav_extra_links = [
    ['href' => '?c=Recaudacion&a=crear', 'label' => 'Nueva recaudación'],
];
require dirname(__DIR__, 2) . '/layouts/navbar.php';
?>

<main class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h4 mb-0">Recaudaciones extraordinarias</h1>
            <span class="text-muted small">Gestiona las recaudaciones activas y cerradas.</span>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="?c=Recaudacion&amp;a=crear" class="btn btn-primary btn-sm">Nueva recaudación</a>
            <a href="?c=Dashboard&amp;a=index" class="btn btn-outline-secondary btn-sm">Volver</a>
        </div>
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

    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Título</th>
                        <th>Descripción</th>
                        <th class="text-end">Monto USD</th>
                        <th>Fecha límite</th>
                        <th>Estado</th>
                        <th>Creada en</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($recaudaciones)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            No hay recaudaciones extraordinarias registradas.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recaudaciones as $recaudacion): ?>
                        <?php
                        $recaudacion_id = (int) ($recaudacion['id'] ?? 0);
                        $titulo = (string) ($recaudacion['titulo'] ?? '');
                        $descripcion = trim((string) ($recaudacion['descripcion'] ?? ''));
                        $estado = (string) ($recaudacion['estado'] ?? '');
                        $es_activa = $estado === 'activa';
                        // fecha_limite es DATE sin timezone: se formatea en UTC para no desplazar el día.
                        $fecha_limite = format_fecha_corta((string) ($recaudacion['fecha_limite'] ?? ''), 'UTC');
                        $creado_en = format_fecha((string) ($recaudacion['creado_en'] ?? ''));
                        ?>
                        <tr>
                            <td class="fw-semibold">
                                <?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td>
                                <?php if ($descripcion !== ''): ?>
                                    <?= htmlspecialchars($descripcion, ENT_QUOTES, 'UTF-8') ?>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                $<?= htmlspecialchars(number_format((float) ($recaudacion['monto_usd'] ?? 0), 2, '.', ','), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td><?= htmlspecialchars($fecha_limite, ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ($es_activa): ?>
                                    <span class="badge bg-success">Activa</span>
                                <?php elseif ($estado === 'cerrada'): ?>
                                    <span class="badge bg-secondary">Cerrada</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary"><?= htmlspecialchars($estado, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($creado_en, ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end">
                                <?php if ($es_activa): ?>
                                    <form method="POST" action="?c=Recaudacion&amp;a=cerrar" class="m-0"
                                          onsubmit="if (!confirm('¿Cerrar esta recaudación? Los usuarios ya no podrán vincular nuevos pagos extraordinarios a ella.')) { return false; } this.querySelector('button[type=submit]').disabled=true; return true;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= $recaudacion_id ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Cerrar</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small">Sin acciones</span>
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
</body>
</html>
