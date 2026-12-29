<?php
declare(strict_types=1);

/**
 * Controlador de gestión de viviendas (rol admin).
 */
class ViviendaController
{
    public function listar(): void
    {
        requerirSesion();
        requiereRol(['admin']);

        $por_pagina = 20;
        $pagina = isset($_GET['p']) && is_numeric($_GET['p']) ? (int) $_GET['p'] : 1;
        $pagina = max(1, $pagina);

        $pdo = db_connect();
        $vivienda_repo = new ViviendaRepository($pdo);

        $total = $vivienda_repo->contar();
        $total_paginas = max(1, (int) ceil($total / $por_pagina));
        if ($pagina > $total_paginas) {
            $pagina = $total_paginas;
        }

        $offset = ($pagina - 1) * $por_pagina;
        $viviendas = $vivienda_repo->listar($por_pagina, $offset);

        $flash_error = flash_get('error');
        $flash_exito = flash_get('exito');

        require dirname(__DIR__) . '/views/admin/viviendas/index.php';
    }
}
