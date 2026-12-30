<?php
declare(strict_types=1);

/**
 * Exige que el usuario en sesión tenga uno de los roles permitidos.
 * En caso contrario responde con error 403.
 *
 * @param string[] $roles_permitidos
 */
function requiereRol(array $roles_permitidos): void
{
    $rol = $_SESSION['rol'] ?? null;
    if (!is_string($rol) || !in_array($rol, $roles_permitidos, true)) {
        render_error(403);
    }
}
