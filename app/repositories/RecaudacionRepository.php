<?php
declare(strict_types=1);

/**
 * Repositorio de acceso a datos para la tabla recaudaciones.
 * Creado mínimamente en TASK-028 con listarActivas(); TASK-047/051 lo amplían.
 */
class RecaudacionRepository
{
    public function __construct(private PDO $pdo) {}

    /**
     * Lista las recaudaciones extraordinarias activas.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarActivas(): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT *
             FROM recaudaciones
             WHERE estado = 'activa'
             ORDER BY creado_en DESC, id DESC"
        );
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
