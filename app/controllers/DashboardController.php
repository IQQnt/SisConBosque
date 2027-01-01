<?php
declare(strict_types=1);

/**
 * Controlador de panel principal según el rol del usuario en sesión.
 * TASK-022: selector de viviendas para rol usuario.
 * TASK-046: detecta accesos activos para el link "Mi vivienda" en admin/junta.
 */
class DashboardController
{
    public function index(): void
    {
        requerirSesion();
        requiereRol(['admin', 'junta', 'usuario']);

        $rol = (string) ($_SESSION['rol'] ?? '');
        $nombre = (string) ($_SESSION['nombre'] ?? '');
        $flash_error = flash_get('error');
        $flash_exito = flash_get('exito');

        $viviendas = [];
        $vivienda_actual = null;
        $puede_gestionar_accesos = false;
        $tiene_vivienda_propia = false;

        $vivienda_repo = new ViviendaRepository(db_connect());

        if ($rol === 'usuario') {
            $viviendas = $vivienda_repo->obtenerPorUsuario((int) $_SESSION['usuario_id']);

            $por_id = [];
            foreach ($viviendas as $vivienda) {
                $por_id[(int) $vivienda['id']] = $vivienda;
            }

            if (isset($_GET['vivienda_id'])) {
                $raw = $_GET['vivienda_id'];
                if (!is_string($raw) || !ctype_digit($raw) || (int) $raw <= 0) {
                    render_error(404);
                }
                $solicitada = (int) $raw;
                if (!isset($por_id[$solicitada])) {
                    render_error(403);
                }
                $elegida = $por_id[$solicitada];
            } else {
                // 1. Resolver vivienda desde sesión (si es válida)
                $guardada = $_SESSION['vivienda_actual'] ?? null;
                $elegida = null;
                if ((is_int($guardada) || (is_string($guardada) && ctype_digit($guardada)))
                    && isset($por_id[(int) $guardada])) {
                    $elegida = $por_id[(int) $guardada];
                } else {
                    // sesión vacía o apunta a vivienda sin acceso activo → limpiar
                    unset($_SESSION['vivienda_actual']);
                }

                // 2. Fallback por cantidad (independiente del paso 1)
                if ($elegida === null && count($viviendas) === 1) {
                    $elegida = $viviendas[0];
                    $_SESSION['vivienda_actual'] = (int) $elegida['id'];
                }
                // Si >1 vivienda y $elegida === null → mostrar selector sin selección
                // Si 0 viviendas → mensaje "sin viviendas"
            }

            if ($elegida !== null) {
                $vivienda_actual = $elegida;
                $_SESSION['vivienda_actual'] = (int) $elegida['id'];
                $puede_gestionar_accesos = (string) ($elegida['tipo_acceso'] ?? '') === 'titular';
            } else {
                unset($_SESSION['vivienda_actual']);
            }
        } else {
            // Admin/junta: solo importa si tiene algún acceso activo a vivienda.
            $viviendas = $vivienda_repo->obtenerPorUsuario((int) $_SESSION['usuario_id']);
        }

        $tiene_vivienda_propia = !empty($viviendas);

        $vista = match ($rol) {
            'admin' => dirname(__DIR__) . '/views/admin/dashboard.php',
            'junta' => dirname(__DIR__) . '/views/junta/dashboard.php',
            'usuario' => dirname(__DIR__) . '/views/usuario/dashboard.php',
            default => null,
        };

        if ($vista === null) {
            render_error(403);
        }

        require $vista;
    }
}
