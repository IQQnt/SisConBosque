<?php
declare(strict_types=1);

/**
 * Carga variables desde un archivo .env hacia getenv() y $_ENV.
 * Ignora líneas vacías, comentarios (#) y no sobrescribe variables ya definidas.
 */
function load_env(string $path): void
{
    if (!is_file($path) || !is_readable($path)) {
        return;
    }

    $lineas = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lineas === false) {
        return;
    }

    foreach ($lineas as $linea) {
        $linea = trim($linea);
        if ($linea === '' || str_starts_with($linea, '#')) {
            continue;
        }

        $pos = strpos($linea, '=');
        if ($pos === false) {
            continue;
        }

        $clave = trim(substr($linea, 0, $pos));
        $valor = trim(substr($linea, $pos + 1));

        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $clave) !== 1) {
            continue;
        }

        $len = strlen($valor);
        if ($len >= 2) {
            $primero = $valor[0];
            $ultimo = $valor[$len - 1];
            if (($primero === '"' && $ultimo === '"') || ($primero === "'" && $ultimo === "'")) {
                $valor = substr($valor, 1, -1);
            }
        }

        if (getenv($clave) === false && !array_key_exists($clave, $_ENV)) {
            putenv($clave . '=' . $valor);
            $_ENV[$clave] = $valor;
        }
    }
}

load_env(__DIR__ . '/.env');
