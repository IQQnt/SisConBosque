<?php
declare(strict_types=1);

/**
 * Preserva los valores enviados en un formulario para repoblar la vista (Forma B).
 *
 * @param array<string, mixed> $array
 */
function old_set(array $array): void
{
    $_SESSION['old'] = $array;
}

/**
 * Obtiene un valor previo preservado del formulario.
 */
function old_get(string $key, string $default = ''): string
{
    if (!isset($_SESSION['old'][$key]) || !is_scalar($_SESSION['old'][$key])) {
        return $default;
    }

    return (string) $_SESSION['old'][$key];
}

/**
 * Limpia los valores previos del formulario guardados en sesión.
 */
function old_clear(): void
{
    unset($_SESSION['old']);
}
