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

    public function crearPassword(): void
    {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->procesarCrearPassword();
            return;
        }

        $usuario_id = $_SESSION['activacion_usuario_id'] ?? null;
        if (!is_int($usuario_id) && !is_string($usuario_id)) {
            unset($_SESSION['activacion_usuario_id']);
            flash_set('error', 'La cuenta no está pendiente de activación. Ingresa tu código nuevamente.');
            header('Location: ?c=Activacion&a=index');
            exit;
        }

        $pdo = db_connect();
        $usuario_repo = new UsuarioRepository($pdo);
        $usuario = $usuario_repo->obtenerPorId((int) $usuario_id);

        // Revalidar que la cuenta siga pendiente de activación.
        if (
            $usuario === null
            || (int) $usuario['activo'] !== 0
            || $usuario['codigo_activacion_hash'] === null
        ) {
            unset($_SESSION['activacion_usuario_id']);
            flash_set('error', 'La cuenta no está pendiente de activación. Ingresa tu código nuevamente.');
            header('Location: ?c=Activacion&a=index');
            exit;
        }

        $flash_error = flash_get('error');

        require dirname(__DIR__) . '/views/auth/crear_password.php';
    }

    private function procesarCrearPassword(): void
    {
        csrf_verify();

        $usuario_id = $_SESSION['activacion_usuario_id'] ?? null;
        if (!is_int($usuario_id) && !is_string($usuario_id)) {
            unset($_SESSION['activacion_usuario_id']);
            flash_set('error', 'La cuenta no está pendiente de activación. Ingresa tu código nuevamente.');
            header('Location: ?c=Activacion&a=index');
            exit;
        }
        $usuario_id = (int) $usuario_id;

        $pdo = db_connect();
        $usuario_repo = new UsuarioRepository($pdo);
        $usuario = $usuario_repo->obtenerPorId($usuario_id);

        // Revalidar que la cuenta siga pendiente antes de procesar el formulario.
        if (
            $usuario === null
            || (int) $usuario['activo'] !== 0
            || $usuario['codigo_activacion_hash'] === null
        ) {
            unset($_SESSION['activacion_usuario_id']);
            flash_set('error', 'La cuenta no está pendiente de activación. Ingresa tu código nuevamente.');
            header('Location: ?c=Activacion&a=index');
            exit;
        }

        $password = (string) ($_POST['password'] ?? '');
        $confirmar = (string) ($_POST['confirmar_password'] ?? '');

        // Forma A: mensaje de error y redirect al formulario, conservando la sesión de activación.
        if (strlen($password) < 8) {
            flash_set('error', 'La contraseña debe tener al menos 8 caracteres.');
            header('Location: ?c=Activacion&a=crearPassword');
            exit;
        }

        if ($password !== $confirmar) {
            flash_set('error', 'Las contraseñas no coinciden.');
            header('Location: ?c=Activacion&a=crearPassword');
            exit;
        }

        $activada = $usuario_repo->activarCuenta(
            $usuario_id,
            password_hash($password, PASSWORD_DEFAULT)
        );

        unset($_SESSION['activacion_usuario_id']);

        if (!$activada) {
            // Race: otro proceso activó la cuenta o ya no está pendiente.
            flash_set('error', 'La cuenta ya no está pendiente de activación. Ingresa tu código nuevamente.');
            header('Location: ?c=Activacion&a=index');
            exit;
        }

        flash_set('exito', '¡Cuenta activada!');
        header('Location: ?c=Auth&a=login');
        exit;
    }
}
