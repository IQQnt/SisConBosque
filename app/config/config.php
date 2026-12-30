<?php
declare(strict_types=1);

require_once __DIR__ . '/env.php';

$env_raw = getenv('APP_ENV');
$app_env = ($env_raw === 'local') ? 'local' : 'production';

if (!defined('APP_ENV')) {
    define('APP_ENV', $app_env);
}

if (!defined('APP_NAME')) {
    define('APP_NAME', 'ASOBOSQUE — Urbanización El Bosque');
}

if (!defined('BASE_URL')) {
    $base_url = getenv('BASE_URL');
    define('BASE_URL', ($base_url !== false) ? rtrim($base_url, '/') : '');
}

if (!defined('STORAGE_PATH')) {
    define('STORAGE_PATH', dirname(__DIR__, 2) . '/storage');
}

// Solo como fallback mientras no se lea desde ConfiguracionRepository.
if (!defined('CUOTA_ORDINARIA_USD')) {
    define('CUOTA_ORDINARIA_USD', 8.00);
}

error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_PATH . '/logs/error.log');
ini_set('display_errors', APP_ENV === 'local' ? '1' : '0');
