<?php
declare(strict_types=1);

/**
 * Controlador de panel principal según el rol del usuario en sesión.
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
