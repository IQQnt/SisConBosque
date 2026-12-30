<?php
declare(strict_types=1);

// Timezone global UTC antes de iniciar la sesión.
date_default_timezone_set('UTC');

$app_dir = dirname(__DIR__) . '/app';

require_once $app_dir . '/config/autoload.php';
require_once $app_dir . '/config/env.php';
require_once $app_dir . '/config/config.php';
require_once $app_dir . '/config/db.php';

// Configuración de sesión (antes de session_start()).
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.gc_maxlifetime', '7200');
ini_set('session.cookie_secure', APP_ENV === 'production' ? '1' : '0');

session_start();

// Cargar helpers (no son clases; se incluyen explícitamente con require_once).
$helpers = glob($app_dir . '/helpers/*.php');
if ($helpers !== false) {
    foreach ($helpers as $helper) {
        require_once $helper;
    }
}

$responder_error = static function (int $code, ?array $debug_info = null): never {
    if (function_exists('render_error')) {
        render_error($code, $debug_info);
    }

    http_response_code($code);
    exit("Error {$code}");
};

try {
    $routes = require $app_dir . '/config/routes.php';

    $controlador = $_GET['c'] ?? 'Auth';
    $accion = $_GET['a'] ?? 'login';

    if (!is_string($controlador) || $controlador === '') {
        $controlador = 'Auth';
    }
    if (!is_string($accion) || $accion === '') {
        $accion = 'login';
    }

    // Validar controlador y acción contra whitelist.
    if (!isset($routes[$controlador][$accion])) {
        $responder_error(404);
    }

    // Validar método HTTP permitido para la acción.
    $metodo = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if (!in_array($metodo, $routes[$controlador][$accion], true)) {
        $responder_error(405);
    }

    $clase = $controlador . 'Controller';
    if (!class_exists($clase) || !method_exists($clase, $accion)) {
        $responder_error(404);
    }

    $instancia = new $clase();
    $instancia->$accion();
} catch (Throwable $e) {
    error_log(
        '[INDEX] Excepción no manejada: ' . $e->getMessage()
        . ' en ' . $e->getFile() . ':' . $e->getLine()
        . PHP_EOL . $e->getTraceAsString()
    );

    $debug_info = null;
    if (APP_ENV === 'local') {
        $debug_info = [
            'class' => get_class($e),
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ];
    }

    $responder_error(500, $debug_info);
}
