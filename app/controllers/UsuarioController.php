<?php
declare(strict_types=1);

/**
 * Controlador de gestión de usuarios (rol admin).
 */
class UsuarioController
{
    private const ROLES_VALIDOS = ['admin', 'junta', 'usuario'];

    public function listar(): void
    {
        requerirSesion();
        requiereRol(['admin']);

        $por_pagina = 20;
        $pagina = isset($_GET['p']) && is_numeric($_GET['p']) ? (int) $_GET['p'] : 1;
        $pagina = max(1, $pagina);

        $rol_raw = trim((string) ($_GET['rol'] ?? ''));
        $rol_filtro = in_array($rol_raw, self::ROLES_VALIDOS, true) ? $rol_raw : null;

        $pdo = db_connect();
        $usuario_repo = new UsuarioRepository($pdo);

        $total = $usuario_repo->contar($rol_filtro);
        $total_paginas = max(1, (int) ceil($total / $por_pagina));
        if ($pagina > $total_paginas) {
            $pagina = $total_paginas;
        }

        $offset = ($pagina - 1) * $por_pagina;
        $usuarios = $usuario_repo->listar($por_pagina, $offset, $rol_filtro);

        $flash_error = flash_get('error');
        $flash_exito = flash_get('exito');

        require dirname(__DIR__) . '/views/admin/usuarios/index.php';
    }
}
