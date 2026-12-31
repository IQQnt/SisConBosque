<?php
declare(strict_types=1);

/**
 * Controlador de solvencias de pago.
 * TASK-034: ver() (vista imprimible de solvencia).
 * TASK-036: estadoCuenta() (datos de los 12 meses del año en curso).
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

    /**
     * Prepara el estado de cuenta de los 12 meses del año en curso.
     * Requiere sesión activa y acceso activo a la vivienda (cualquier rol).
     */
    public function estadoCuenta(): void
    {
        requerirSesion();

        $usuario_id = (int) $_SESSION['usuario_id'];
        $pdo = db_connect();
        $vivienda_repo = new ViviendaRepository($pdo);
        $pago_repo = new PagoRepository($pdo);

        $viviendas = $vivienda_repo->obtenerPorUsuario($usuario_id);
        $viviendas_por_id = [];
        foreach ($viviendas as $vivienda) {
            $viviendas_por_id[(int) $vivienda['id']] = $vivienda;
        }

        if (array_key_exists('vivienda_id', $_GET)) {
            $vivienda_id_raw = $_GET['vivienda_id'];
            if (!is_string($vivienda_id_raw) || !ctype_digit($vivienda_id_raw) || (int) $vivienda_id_raw <= 0) {
                render_error(404);
            }
            $vivienda_id = (int) $vivienda_id_raw;
            if (!isset($viviendas_por_id[$vivienda_id])) {
                render_error(403);
            }
        } else {
            $guardada = $_SESSION['vivienda_actual'] ?? null;
            if ((is_int($guardada) || (is_string($guardada) && ctype_digit($guardada)))
                && isset($viviendas_por_id[(int) $guardada])) {
                $vivienda_id = (int) $guardada;
            } elseif ($viviendas !== []) {
                $vivienda_id = (int) $viviendas[0]['id'];
            } else {
                render_error(403);
            }
        }

        $_SESSION['vivienda_actual'] = $vivienda_id;
        $vivienda_actual = $viviendas_por_id[$vivienda_id];

        $anio = (int) date('Y');
        $inicio_cobro = (new DateTime((string) $vivienda_actual['creado_en'], new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone('America/Caracas'))
            ->format('Y-m');

        $pagos = $pago_repo->listarPorVivienda($vivienda_id, (string) $anio);
        $pagos_por_periodo = [];
        foreach ($pagos as $pago) {
            $periodo_pago = (string) ($pago['periodo'] ?? '');
            $estado_pago = (string) ($pago['estado'] ?? '');
            if ($periodo_pago === '' || $estado_pago === 'rechazado') {
                continue;
            }
            // Precedencia por período: aprobado > pendiente.
            if (!isset($pagos_por_periodo[$periodo_pago]) || $estado_pago === 'aprobado') {
                $pagos_por_periodo[$periodo_pago] = $pago;
            }
        }

        $nombres_meses = [
            1 => 'Enero',
            2 => 'Febrero',
            3 => 'Marzo',
            4 => 'Abril',
            5 => 'Mayo',
            6 => 'Junio',
            7 => 'Julio',
            8 => 'Agosto',
            9 => 'Septiembre',
            10 => 'Octubre',
            11 => 'Noviembre',
            12 => 'Diciembre',
        ];

        $meses = [];
        for ($mes = 1; $mes <= 12; $mes++) {
            $periodo = sprintf('%04d-%02d', $anio, $mes);
            $pago_mes = $pagos_por_periodo[$periodo] ?? null;
            $estado = 'adeudado';
            $pago_id = null;
            $solvencia_codigo = null;

            if ($periodo < $inicio_cobro) {
                $estado = 'no aplica';
            } elseif ($pago_mes !== null) {
                $estado_pago = (string) ($pago_mes['estado'] ?? '');
                if ($estado_pago === 'aprobado') {
                    $estado = 'pagado';
                    $pago_id = (int) $pago_mes['id'];
                    $solvencia_codigo = $pago_mes['solvencia_codigo'] !== null
                        ? (string) $pago_mes['solvencia_codigo']
                        : null;
                } elseif ($estado_pago === 'pendiente') {
                    $estado = 'pendiente';
                    $pago_id = (int) $pago_mes['id'];
                }
            }

            $meses[] = [
                'mes' => $mes,
                'periodo' => $periodo,
                'nombre' => $nombres_meses[$mes],
                'estado' => $estado,
                'pago_id' => $pago_id,
                'solvencia_codigo' => $solvencia_codigo,
            ];
        }

        require dirname(__DIR__) . '/views/usuario/estado_cuenta.php';
    }
}
