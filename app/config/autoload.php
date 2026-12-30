<?php
declare(strict_types=1);

/**
 * Autoloader PSR-like por sufijo de clase.
 * - *Controller  -> /app/controllers/{Clase}.php
 * - *Repository  -> /app/repositories/{Clase}.php
 * - Resto        -> /app/models/{Clase}.php
 *
 * Los helpers se cargan explícitamente con require_once.
 */
spl_autoload_register(static function (string $clase): void {
    if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $clase) !== 1) {
        return;
    }

    $base_dir = dirname(__DIR__);

    if (str_ends_with($clase, 'Controller')) {
        $archivo = $base_dir . '/controllers/' . $clase . '.php';
    } elseif (str_ends_with($clase, 'Repository')) {
        $archivo = $base_dir . '/repositories/' . $clase . '.php';
    } else {
        $archivo = $base_dir . '/models/' . $clase . '.php';
    }

    if (is_file($archivo)) {
        require_once $archivo;
    }
});
