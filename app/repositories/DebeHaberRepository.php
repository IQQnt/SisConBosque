<?php
declare(strict_types=1);

/**
 * Repositorio de acceso a datos para la tabla debe_haber.
 * Creado mínimamente en TASK-027 con obtenerPorId(); TASK-043 lo completa.
 */
class DebeHaberRepository
{
    public function __construct(private PDO $pdo) {}

    /**
     * Obtiene un registro de Debe-Haber por su ID.
     *
     * @return array<string, mixed>|null
     */
    public function obtenerPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM debe_haber WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch();

        return $fila === false ? null : $fila;
    }
}
