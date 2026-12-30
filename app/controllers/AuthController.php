<?php
declare(strict_types=1);

/**
 * Controlador de autenticación (login y logout).
 */
class AuthController
{
    public function login(): void
    {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->procesarLogin();
            return;
        }

        if (isset($_SESSION['usuario_id'])) {
            header('Location: ?c=Dashboard&a=index');
            exit;
        }

        $flash_error = flash_get('error');
        $flash_exito = flash_get('exito');

        require dirname(__DIR__) . '/views/auth/login.php';
    }

    public function logout(): void
    {
        csrf_verify();

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();

        header('Location: ?c=Auth&a=login');
        exit;
    }

    private function procesarLogin(): void
    {
        csrf_verify();

        $identifier = trim((string) ($_POST['identifier'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        // Validación Forma A: mensaje genérico + redirect al form vacío.
        if ($identifier === '' || $password === '') {
            flash_set('error', 'Credenciales inválidas');
            header('Location: ?c=Auth&a=login');
            exit;
        }

        $pdo = db_connect();
        $usuario_repo = new UsuarioRepository($pdo);
        $usuario = $usuario_repo->obtenerParaLogin($identifier);

        if ($usuario === null) {
            flash_set('error', 'Credenciales inválidas');
            header('Location: ?c=Auth&a=login');
            exit;
        }

        // 1. Verificar bloqueo temporal antes de ejecutar password_verify().
        if (!empty($usuario['bloqueado_hasta'])) {
            $ahora = new DateTimeImmutable('now', new DateTimeZone('UTC'));
            $bloqueado_hasta = new DateTimeImmutable((string) $usuario['bloqueado_hasta'], new DateTimeZone('UTC'));
            if ($bloqueado_hasta > $ahora) {
                $segundos = $bloqueado_hasta->getTimestamp() - $ahora->getTimestamp();
                $minutos = max(1, (int) ceil($segundos / 60));
                flash_set('error', "Cuenta bloqueada temporalmente. Intenta de nuevo en {$minutos} minutos.");
                header('Location: ?c=Auth&a=login');
                exit;
            }
        }

        // 2. Pendiente de activación (no cuenta como intento fallido).
        if (
            $usuario['password_hash'] === null
            || ((int) $usuario['activo'] === 0 && $usuario['codigo_activacion_hash'] !== null)
        ) {
            flash_set('error', 'Cuenta pendiente de activación. Revisa tu código de activación.');
            header('Location: ?c=Auth&a=login');
            exit;
        }

        // 3. Cuenta desactivada sin código de activación (no cuenta como intento fallido).
        if ((int) $usuario['activo'] === 0) {
            flash_set('error', 'Cuenta desactivada. Contacta al administrador.');
            header('Location: ?c=Auth&a=login');
            exit;
        }

        // 4. Verificar contraseña.
        if (!password_verify($password, (string) $usuario['password_hash'])) {
            $intentos = (int) $usuario['intentos_fallidos'] + 1;
            $bloquear = $intentos >= 5;
            $usuario_repo->registrarIntentoFallido((int) $usuario['id'], $intentos, $bloquear);

            flash_set('error', 'Credenciales inválidas');
            header('Location: ?c=Auth&a=login');
            exit;
        }

        // Login exitoso: resetear lockout, regenerar sesión y token CSRF.
        $usuario_repo->resetearIntentosLogin((int) $usuario['id']);
        session_regenerate_id(true);
        csrf_regenerate();

        $_SESSION['usuario_id'] = (int) $usuario['id'];
        $_SESSION['rol'] = (string) $usuario['rol'];
        $_SESSION['nombre'] = (string) ($usuario['nombre'] ?? $usuario['username'] ?? '');
        $_SESSION['sesion_version'] = (int) $usuario['sesion_version'];

        $destino = '?c=Dashboard&a=index';
        if (isset($_SESSION['redirect_after_login']) && is_string($_SESSION['redirect_after_login'])) {
            $redirect = $_SESSION['redirect_after_login'];
            unset($_SESSION['redirect_after_login']);
            if (preg_match('/^(\/|\?)/', $redirect) === 1 && !str_starts_with($redirect, '//')) {
                $destino = $redirect;
            }
        }

        header('Location: ' . $destino);
        exit;
    }
}
