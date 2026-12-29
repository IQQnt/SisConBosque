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

    public function verificarCodigo(): void
    {
        csrf_verify();

        $identificador = trim((string) ($_POST['identificador'] ?? ''));
        $codigo = strtoupper(trim((string) ($_POST['codigo'] ?? '')));

        // Forma A: ante cualquier fallo volver al formulario vacío con mensaje.
        if ($identificador === '' || $codigo === '') {
            flash_set('error', 'Credenciales de activación inválidas');
            header('Location: ?c=Activacion&a=index');
            exit;
        }

        $pdo = db_connect();
        $usuario_repo = new UsuarioRepository($pdo);
        $usuario = $usuario_repo->obtenerPorCedulaOEmail($identificador);

        if ($usuario === null) {
            flash_set('error', 'Credenciales de activación inválidas');
            header('Location: ?c=Activacion&a=index');
            exit;
        }

        // Usuario ya activo.
        if ((int) $usuario['activo'] === 1) {
            flash_set('error', 'Esta cuenta ya está activada. Ingresa aquí →');
            header('Location: ?c=Activacion&a=index');
            exit;
        }

        // Usuario desactivado por el administrador (sin código de activación).
        if ($usuario['codigo_activacion_hash'] === null) {
            flash_set('error', 'Cuenta desactivada. Contacta al administrador.');
            header('Location: ?c=Activacion&a=index');
            exit;
        }

        // Validar formato (8 hex chars) y comparar el hash en tiempo constante.
        $hash_guardado = (string) $usuario['codigo_activacion_hash'];
        $codigo_valido = preg_match('/^[0-9A-F]{8}$/', $codigo) === 1;
        $hash_calculado = hash('sha256', $codigo);

        if (!$codigo_valido || !hash_equals($hash_guardado, $hash_calculado)) {
            flash_set('error', 'Credenciales de activación inválidas');
            header('Location: ?c=Activacion&a=index');
            exit;
        }

        $_SESSION['activacion_usuario_id'] = (int) $usuario['id'];
        header('Location: ?c=Activacion&a=crearPassword');
        exit;
    }
}
