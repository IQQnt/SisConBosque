<?php
declare(strict_types=1);

/**
 * Retorna el token CSRF actual de la sesión, creándolo si no existe.
 */
function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Regenera el token CSRF en sesión (usar tras login exitoso).
 */
function csrf_regenerate(): string
{
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    return $_SESSION['csrf_token'];
}

/**
 * Retorna el campo hidden HTML con el token CSRF actual.
 */
function csrf_field(): string
{
    $token = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');

    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

/**
 * Verifica el token CSRF en peticiones POST.
 * En caso de fallo registra en log y responde 403.
 */
function csrf_verify(): void
{
    $esperado = $_SESSION['csrf_token'] ?? '';
    $recibido = $_POST['csrf_token'] ?? '';

    if (
        !is_string($esperado)
        || !is_string($recibido)
        || $esperado === ''
        || $recibido === ''
        || !hash_equals($esperado, $recibido)
    ) {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? 'desconocida');
        error_log('[CSRF] Token inválido o ausente en ' . $uri);
        render_error(403);
    }
}
