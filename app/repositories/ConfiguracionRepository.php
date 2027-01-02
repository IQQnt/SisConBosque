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

    /**
     * Obtiene la fila única de configuración (id=1), o null si no existe.
     * Método mínimo para TASK-028; TASK-058 lo amplía.
     *
     * @return array<string, mixed>|null
     */
    public function obtener(): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM configuracion WHERE id = 1 LIMIT 1');
        $stmt->execute();
        $fila = $stmt->fetch();

        return $fila === false ? null : $fila;
    }

    /**
     * Actualiza la cuota ordinaria mensual en la fila única de configuración (id=1).
     */
    public function actualizar(float $valor, int $usuario_id): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE configuracion
             SET cuota_ordinaria_usd = :valor,
                 actualizado_por = :uid,
                 actualizado_en = NOW()
             WHERE id = 1'
        );

        $stmt->execute([
            ':valor' => round($valor, 2),
            ':uid' => $usuario_id,
        ]);
    }
}
