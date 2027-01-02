<?php
declare(strict_types=1);

/**
 * Verifica que exista una sesión activa y que sesion_version coincida con la BD.
 * - Si no hay sesión: en GET guarda REQUEST_URI para redirigir tras login;
 *   en POST no la guarda. Muestra flash y redirige a login.
 * - Si sesion_version no coincide (p.ej. reset de contraseña): destruye la sesión,
 *   abre una limpia para el flash y redirige a login.
 */
function requerirSesion(): void
{
    if (!isset($_SESSION['usuario_id'])) {
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && isset($_SERVER['REQUEST_URI'])) {
            $_SESSION['redirect_after_login'] = (string) $_SERVER['REQUEST_URI'];
        }

        _auth_set_flash_error('Tu sesión expiró. Inicia sesión de nuevo.');
        header('Location: ?c=Auth&a=login');
        exit;
    }

    $usuario_id = (int) $_SESSION['usuario_id'];
    $pdo = db_connect();
    $repo = new UsuarioRepository($pdo);
    $version_bd = $repo->obtenerSesionVersion($usuario_id);
    $version_sesion = (int) ($_SESSION['sesion_version'] ?? 0);

    if ($version_bd === null || $version_bd !== $version_sesion) {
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

        session_start();
        session_regenerate_id(true);
        _auth_set_flash_error('Tu sesión expiró por un cambio en tu cuenta. Inicia sesión de nuevo.');
        header('Location: ?c=Auth&a=login');
        exit;
    }
}

/**
 * Guarda un mensaje de error en flash (compatible antes y después de TASK-008).
 */
function _auth_set_flash_error(string $mensaje): void
{
    if (function_exists('flash_set')) {
        flash_set('error', $mensaje);
        return;
    }

    $_SESSION['flash']['error'] = $mensaje;
}
