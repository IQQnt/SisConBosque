<?php
declare(strict_types=1);

/**
 * Repositorio de acceso a datos para la tabla configuracion (fila única id=1).
 * Creado en TASK-009 con solo crear(); TASK-058 lo amplía.
 */
class ConfiguracionRepository
{
    public function __construct(private PDO $pdo) {}

    /**
     * Inserta la fila inicial de configuración del sistema.
     *
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO configuracion (id, cuota_ordinaria_usd, actualizado_por, actualizado_en)
             VALUES (:id, :cuota_ordinaria_usd, :actualizado_por, NOW())'
        );

        $stmt->execute([
            ':id' => (int) ($datos['id'] ?? 1),
            ':cuota_ordinaria_usd' => (float) ($datos['cuota_ordinaria_usd'] ?? 8.00),
            ':actualizado_por' => (int) $datos['actualizado_por'],
        ]);
    }
}
