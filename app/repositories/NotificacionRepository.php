<?php
declare(strict_types=1);

/**
 * Repositorio de acceso a datos para la tabla notificaciones.
 * Creado mínimamente en TASK-028 con crear(); TASK-029 lo completa.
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
}
