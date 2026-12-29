<?php
declare(strict_types=1);

/**
 * Verifica que el usuario tenga un acceso activo (accesos_vivienda.activo = 1)
 * sobre la vivienda indicada. Si no lo tiene, responde con error 403.
 *
 * Autoriza estrictamente por accesos_vivienda (nunca por viviendas.propietario_id).
 *
 * @return array<string, mixed> Registro activo de accesos_vivienda.
 */
function requerirAccesoVivienda(int $usuario_id, int $vivienda_id): array
{
    $pdo = db_connect();
    $repo = new AccesoViviendaRepository($pdo);
    $acceso = $repo->obtenerActivo($usuario_id, $vivienda_id);

    if ($acceso === null) {
        render_error(403);
    }

    return $acceso;
}
