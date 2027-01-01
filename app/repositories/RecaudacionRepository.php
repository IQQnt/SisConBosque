<?php
declare(strict_types=1);

/**
 * Repositorio de acceso a datos para la tabla recaudaciones.
 * Creado mínimamente en TASK-028 con listarActivas(); TASK-047 lo completa.
 */
class RecaudacionRepository
{
    public function __construct(private PDO $pdo) {}

    /**
     * Crea una recaudación extraordinaria y retorna su ID generado.
     *
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        $descripcion = $datos['descripcion'] ?? null;
        if ($descripcion === '') {
            $descripcion = null;
        }

        $request_id = $datos['request_id'] ?? null;
        if ($request_id === '') {
            $request_id = null;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO recaudaciones (
                titulo,
                descripcion,
                monto_usd,
                fecha_limite,
                estado,
                creado_por,
                creado_en,
                request_id
            ) VALUES (
                :titulo,
                :descripcion,
                :monto_usd,
                :fecha_limite,
                :estado,
                :creado_por,
                :creado_en,
                :request_id
            )'
        );

        $stmt->execute([
            ':titulo' => (string) $datos['titulo'],
            ':descripcion' => $descripcion,
            ':monto_usd' => number_format((float) $datos['monto_usd'], 2, '.', ''),
            ':fecha_limite' => (string) $datos['fecha_limite'],
            ':estado' => (string) ($datos['estado'] ?? 'activa'),
            ':creado_por' => (int) $datos['creado_por'],
            ':creado_en' => (string) ($datos['creado_en'] ?? date('Y-m-d H:i:s')),
            ':request_id' => $request_id,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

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

    /**
     * Lista todas las recaudaciones (activas y cerradas), más recientes primero.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarTodas(): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT *
             FROM recaudaciones
             ORDER BY creado_en DESC, id DESC'
        );
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Obtiene una recaudación por su ID.
     *
     * @return array<string, mixed>|null
     */
    public function obtenerPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM recaudaciones WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch();

        return $fila === false ? null : $fila;
    }

    /**
     * Cierra una recaudación activa. Retorna true solo si se actualizó una fila.
     */
    public function cerrar(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE recaudaciones
             SET estado = 'cerrada'
             WHERE id = :id
               AND estado = 'activa'"
        );
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }
}