<?php
declare(strict_types=1);

/**
 * Renderiza una vista de error HTTP y finaliza la ejecución.
 * El detalle $debug_info solo se pasa a la vista cuando APP_ENV === 'local'.
 *
 * @param array{class?: string, message?: string, file?: string, line?: int}|null $debug_info
 */
function render_error(int $code, ?array $debug_info = null): never
{
    $codigos_permitidos = [403, 404, 405, 500];
    if (!in_array($code, $codigos_permitidos, true)) {
        $code = 500;
    }

    if (!defined('APP_ENV') || APP_ENV !== 'local') {
        $debug_info = null;
    }

    http_response_code($code);
    require dirname(__DIR__) . "/views/errors/{$code}.php";
    exit;
}
