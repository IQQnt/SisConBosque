<?php
declare(strict_types=1);

/**
 * Retorna una conexión PDO singleton configurada en UTC.
 * Las credenciales se leen desde getenv() (pobladas por env.php + config.php).
 */
function db_connect(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST');
    $port = getenv('DB_PORT');
    $name = getenv('DB_NAME');
    $username = getenv('DB_USER');
    $password = getenv('DB_PASS');

    $host = ($host !== false) ? $host : '';
    $port = ($port !== false) ? $port : '';
    $name = ($name !== false) ? $name : '';
    $username = ($username !== false) ? $username : '';
    $password = ($password !== false) ? $password : '';

    $dsn = "mysql:host={$host}";
    if ($port !== '') {
        $dsn .= ";port={$port}";
    }
    $dsn .= ";dbname={$name};charset=utf8mb4";

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, $username, $password, $options);
        $pdo->exec("SET time_zone = '+00:00'");
        return $pdo;
    } catch (PDOException $e) {
        error_log('[DB] Error de conexión PDO: ' . $e->getMessage());

        $debug_info = null;
        if (getenv('APP_ENV') === 'local') {
            $debug_info = [
                'class' => get_class($e),
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ];
        }

        if (function_exists('render_error')) {
            render_error(500, $debug_info);
        }

        http_response_code(500);
        exit('Error interno del servidor.');
    }
}
