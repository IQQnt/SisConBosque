<?php
declare(strict_types=1);

/**
 * Controlador público para la activación de cuentas mediante código de 8 hex chars.
 * TASK-067: index()
 * TASK-068: verificarCodigo()
 * TASK-069: crearPassword()
 */
class ActivacionController
{
    public function index(): void
    {
        $flash_error = flash_get('error');
        $flash_exito = flash_get('exito');

        require dirname(__DIR__) . '/views/auth/activar_cuenta.php';
    }
}
