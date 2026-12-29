<?php
declare(strict_types=1);

/**
 * Repositorio de acceso a datos para la tabla accesos_vivienda.
 * Creado en TASK-015 con solo crear(); TASK-017 lo expande.
 */
class AccesoViviendaRepository
{
    public function __construct(private PDO $pdo) {}

    /**
     * Inserta un registro de acceso (titular o inquilino) y retorna su ID generado.
     *
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO accesos_vivienda (
                usuario_id,
                vivienda_id,
                tipo,
                activo,
                creado_por,
                creado_en,
                request_id
            ) VALUES (
                :usuario_id,
                :vivienda_id,
                :tipo,
                :activo,
                :creado_por,
                NOW(),
                :request_id
            )'
        );
        $stmt->execute([
            ':usuario_id' => (int) $datos['usuario_id'],
            ':vivienda_id' => (int) $datos['vivienda_id'],
            ':tipo' => (string) $datos['tipo'],
            ':activo' => (int) ($datos['activo'] ?? 1),
            ':creado_por' => (int) $datos['creado_por'],
            ':request_id' => $datos['request_id'] ?? null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }
}
