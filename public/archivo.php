<?php
declare(strict_types=1);

/**
 * Proxy de descarga de uploads (TASK-027).
 * URL: ?tipo=pago|debe_haber&id=X
 *
 * Se sirve directamente (no pasa por index.php), por lo que realiza su propio
 * bootstrap de sesión, autoload, helpers y PDO. Sin lógica de acceso a datos:
 * todo se resuelve mediante repositorios.
 */

date_default_timezone_set('UTC');

$app_dir = dirname(__DIR__) . '/app';

require_once $app_dir . '/config/autoload.php';
require_once $app_dir . '/config/env.php';
require_once $app_dir . '/config/config.php';
require_once $app_dir . '/config/db.php';

ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.gc_maxlifetime', '7200');
ini_set('session.cookie_secure', APP_ENV === 'production' ? '1' : '0');

session_start();

require_once $app_dir . '/helpers/auth.php';
require_once $app_dir . '/helpers/error.php';

try {
    // Endpoint de archivos: sin sesión se responde 403 (nunca redirect a login).
    if (!isset($_SESSION['usuario_id'])) {
        render_error(403);
    }

    $pdo = db_connect();

    // DA-15: invalidar sesiones cuyo sesion_version no coincida con BD.
    $repo_sesion = new UsuarioRepository($pdo);
    $version_db = $repo_sesion->obtenerSesionVersion((int) $_SESSION['usuario_id']);
    $version_sesion = (int) ($_SESSION['sesion_version'] ?? 0);

    if ($version_db === null || $version_db !== $version_sesion) {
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
        render_error(403);
    }

    $usuario_id = (int) $_SESSION['usuario_id'];
    $rol = (string) ($_SESSION['rol'] ?? '');

    // Whitelist de tipo e id entero positivo.
    $tipo = $_GET['tipo'] ?? '';
    if (!is_string($tipo) || !in_array($tipo, ['pago', 'debe_haber'], true)) {
        render_error(404);
    }

    $id_raw = $_GET['id'] ?? '';
    if (!is_string($id_raw) || !ctype_digit($id_raw) || (int) $id_raw <= 0) {
        render_error(404);
    }
    $id = (int) $id_raw;

    $archivo = null;

    if ($tipo === 'pago') {
        $pago_repo = new PagoRepository($pdo);
        $pago = $pago_repo->obtenerPorId($id);
        if ($pago === null) {
            render_error(404);
        }

        // Autorización: junta/admin o acceso activo a la vivienda del pago.
        if (!in_array($rol, ['junta', 'admin'], true)) {
            $acceso_repo = new AccesoViviendaRepository($pdo);
            if ($acceso_repo->obtenerActivo($usuario_id, (int) $pago['vivienda_id']) === null) {
                render_error(403);
            }
        }

        $archivo = $pago['comprobante_url'] ?? null;
        $subcarpeta_esperada = 'comprobantes';
    } else {
        $dh_repo = new DebeHaberRepository($pdo);
        $dh = $dh_repo->obtenerPorId($id);
        if ($dh === null) {
            render_error(404);
        }

        $archivo = $dh['archivo_url'] ?? null;
        $subcarpeta_esperada = 'debe_haber';
    }

    if (!is_string($archivo) || $archivo === '') {
        // Ej. pagos en efectivo sin comprobante adjunto.
        render_error(404);
    }

    // Anti path-traversal: formato estricto + subcarpeta coherente con el tipo.
    if (!preg_match('#^(comprobantes|debe_haber)/[a-f0-9]{32}\.(jpg|jpeg|png|pdf)$#', $archivo)) {
        render_error(404);
    }
    if (!str_starts_with($archivo, $subcarpeta_esperada . '/')) {
        render_error(404);
    }

    $storage_path = defined('STORAGE_PATH') ? STORAGE_PATH : (dirname(__DIR__) . '/storage');
    $storage_real = realpath($storage_path);
    $ruta_full = $storage_real !== false ? realpath($storage_real . '/' . $archivo) : false;

    if ($storage_real === false || $ruta_full === false
        || !str_starts_with($ruta_full, $storage_real . DIRECTORY_SEPARATOR)
        || !file_exists($ruta_full) || !is_file($ruta_full) || !is_readable($ruta_full)) {
        render_error(404);
    }

    // Content-Type verificado con finfo sobre el archivo en disco (no confiar en extensión).
    $mime_por_extension = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'pdf' => 'application/pdf',
    ];
    $extension = strtolower(pathinfo($archivo, PATHINFO_EXTENSION));
    $esperado = $mime_por_extension[$extension] ?? null;

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_real = $finfo !== false ? finfo_file($finfo, $ruta_full) : false;
    if ($finfo !== false) {
        finfo_close($finfo);
    }

    if ($esperado === null || !is_string($mime_real) || $mime_real !== $esperado) {
        render_error(404);
    }

    header('Content-Type: ' . $mime_real);
    header('Content-Disposition: inline; filename="' . basename($archivo) . '"');
    header('Content-Length: ' . (string) filesize($ruta_full));
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');

    readfile($ruta_full);
    exit;
} catch (Throwable $e) {
    error_log(
        '[archivo.php] ' . get_class($e) . ': ' . $e->getMessage()
        . ' in ' . $e->getFile() . ':' . $e->getLine()
    );

    $debug = (defined('APP_ENV') && APP_ENV === 'local') ? [
        'clase' => get_class($e),
        'mensaje' => $e->getMessage(),
        'archivo' => $e->getFile(),
        'linea' => $e->getLine(),
    ] : null;

    render_error(500, $debug);
}
