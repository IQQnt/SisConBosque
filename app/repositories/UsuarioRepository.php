<?php
declare(strict_types=1);

/**
 * Repositorio de acceso a datos para la tabla usuarios.
 * Creado en TASK-007 con solo obtenerSesionVersion(); TASK-053 lo amplía con el CRUD completo.
 */
class UsuarioRepository
{
    /**
     * Retorna la sesion_version actual del usuario o null si no existe.
     */
    public static function obtenerSesionVersion(int $usuario_id): ?int
    {
        $pdo = db_connect();
        $stmt = $pdo->prepare('SELECT sesion_version FROM usuarios WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $usuario_id]);
        $fila = $stmt->fetch();

        if ($fila === false) {
            return null;
        }

        return (int) $fila['sesion_version'];
    }
}
