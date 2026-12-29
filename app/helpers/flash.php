<?php
declare(strict_types=1);

/**
 * Guarda un mensaje flash en sesión.
 * Admite strings (ej. 'error', 'exito') o arrays (ej. 'errores' en Forma B).
 */
function flash_set(string $key, mixed $value): void
{
    $_SESSION['flash'][$key] = $value;
}

/**
 * Obtiene y elimina un mensaje flash de sesión.
 */
function flash_get(string $key, mixed $default = null): mixed
{
    if (!isset($_SESSION['flash']) || !array_key_exists($key, $_SESSION['flash'])) {
        return $default;
    }

    $value = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);

    return $value;
}
