<?php
declare(strict_types=1);

/**
 * Repositorio de acceso a datos para la tabla notificaciones.
 * TASK-028: crear() mínimo; TASK-029: métodos base completos.
 */
class NotificacionRepository
{
    public function __construct(private PDO $pdo) {}

    /**
     * Inserta una notificación para un usuario y retorna su ID.
     */
    public function crear(int $usuario_id, string $tipo, string $mensaje): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO notificaciones (usuario_id, tipo, mensaje, leida, creado_en)
             VALUES (:usuario_id, :tipo, :mensaje, 0, NOW())'
        );
        $stmt->execute([
            ':usuario_id' => $usuario_id,
            ':tipo' => $tipo,
            ':mensaje' => $mensaje,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Inserta la misma notificación para varios usuarios.
     * Retorna la cantidad de notificaciones creadas.
     *
     * @param array<int, int|string> $usuario_ids
     */
    public function crearParaUsuarios(array $usuario_ids, string $tipo, string $mensaje): int
    {
        if (empty($usuario_ids)) {
            return 0;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO notificaciones (usuario_id, tipo, mensaje, leida, creado_en)
             VALUES (:usuario_id, :tipo, :mensaje, 0, NOW())'
        );

        $creadas = 0;
        foreach ($usuario_ids as $usuario_id) {
            $id = (int) $usuario_id;
            if ($id <= 0) {
                continue;
            }
            $stmt->execute([
                ':usuario_id' => $id,
                ':tipo' => $tipo,
                ':mensaje' => $mensaje,
            ]);
            $creadas++;
        }

        return $creadas;
    }

    /**
     * Lista las notificaciones de un usuario, más recientes primero.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarPorUsuario(int $usuario_id): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT *
             FROM notificaciones
             WHERE usuario_id = :usuario_id
             ORDER BY creado_en DESC, id DESC'
        );
        $stmt->execute([':usuario_id' => $usuario_id]);

        return $stmt->fetchAll();
    }

    /**
     * Cuenta las notificaciones no leídas de un usuario.
     */
    public function contarNoLeidas(int $usuario_id): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM notificaciones
             WHERE usuario_id = :usuario_id
               AND leida = 0'
        );
        $stmt->execute([':usuario_id' => $usuario_id]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Marca una notificación como leída solo si pertenece al usuario indicado.
     * Retorna true si se actualizó una fila.
     */
    public function marcarLeida(int $id, int $usuario_id): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE notificaciones
             SET leida = 1
             WHERE id = :id
               AND usuario_id = :usuario_id
               AND leida = 0'
        );
        $stmt->execute([
            ':id' => $id,
            ':usuario_id' => $usuario_id,
        ]);

        return $stmt->rowCount() > 0;
    }
}
