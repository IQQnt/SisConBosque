<?php
declare(strict_types=1);

/**
 * Controlador de notificaciones del usuario en sesión.
 * TASK-039: listar() (historial paginado).
 */
class NotificacionController
{
    /**
     * Lista las notificaciones del usuario en sesión, más recientes primero.
     */
    public function listar(): void
    {
        requerirSesion();

        $usuario_id = (int) $_SESSION['usuario_id'];
        $por_pagina = 20;

        $pagina = isset($_GET['p']) && is_string($_GET['p']) && ctype_digit($_GET['p'])
            ? (int) $_GET['p']
            : 1;
        $pagina = max(1, $pagina);

        $pdo = db_connect();
        $notificacion_repo = new NotificacionRepository($pdo);

        $total = $notificacion_repo->contarPorUsuario($usuario_id);
        $total_paginas = max(1, (int) ceil($total / $por_pagina));
        if ($pagina > $total_paginas) {
            $pagina = $total_paginas;
        }

        $offset = ($pagina - 1) * $por_pagina;
        $notificaciones = $notificacion_repo->listarPorUsuarioPaginado($usuario_id, $por_pagina, $offset);

        $flash_error = flash_get('error');
        $flash_exito = flash_get('exito');

        require dirname(__DIR__) . '/views/notificaciones/index.php';
    }
}
