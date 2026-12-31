<?php
declare(strict_types=1);

/**
 * Controlador de solvencias de pago.
 * TASK-034: ver() (vista imprimible de solvencia).
 */
class SolvenciaController
{
    /**
     * Muestra la solvencia de un pago aprobado.
     * Autorizado por acceso activo a la vivienda del pago, o rol junta/admin.
     */
    public function ver(): void
    {
        requerirSesion();

        $id_raw = $_GET['pago_id'] ?? '';
        if (!is_string($id_raw) || !ctype_digit($id_raw) || (int) $id_raw <= 0) {
            render_error(404);
        }
        $id = (int) $id_raw;

        $pdo = db_connect();
        $pago_repo = new PagoRepository($pdo);
        $pago = $pago_repo->obtenerPorId($id);
        if ($pago === null) {
            render_error(404);
        }

        $usuario_id = (int) $_SESSION['usuario_id'];
        $rol = (string) ($_SESSION['rol'] ?? '');
        $vivienda_id = (int) $pago['vivienda_id'];

        if (!in_array($rol, ['junta', 'admin'], true)) {
            requerirAccesoVivienda($usuario_id, $vivienda_id);
        }

        if ((string) ($pago['estado'] ?? '') !== 'aprobado'
            || trim((string) ($pago['solvencia_codigo'] ?? '')) === '') {
            render_error(404);
        }

        require dirname(__DIR__) . '/views/solvencias/solvencia.php';
    }
}
