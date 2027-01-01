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

    /**
     * Obtiene el registro de Debe-Haber correspondiente a un período (YYYY-MM).
     *
     * @return array<string, mixed>|null
     */
    public function obtenerPorPeriodo(string $periodo): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM debe_haber WHERE periodo = :periodo LIMIT 1');
        $stmt->execute([':periodo' => $periodo]);
        $fila = $stmt->fetch();

        return $fila === false ? null : $fila;
    }

    /**
     * Lista todos los registros de Debe-Haber, más recientes primero.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarTodos(): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT *
             FROM debe_haber
             ORDER BY periodo DESC, id DESC'
        );
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Inserta o actualiza el Debe-Haber de un período (upsert atómico).
     * `debe_haber.periodo` es UNIQUE; una re-subida del mismo período
     * sobrescribe archivo_url, tipo, subido_por y subido_en.
     *
     * @param array<string, mixed> $datos
     */
    public function upsert(array $datos): void
    {
        $subido_en = (string) ($datos['subido_en'] ?? date('Y-m-d H:i:s'));

        $stmt = $this->pdo->prepare(
            'INSERT INTO debe_haber (periodo, archivo_url, tipo, subido_por, subido_en)
             VALUES (:periodo, :archivo_url, :tipo, :subido_por, :subido_en)
             ON DUPLICATE KEY UPDATE
                archivo_url = VALUES(archivo_url),
                tipo = VALUES(tipo),
                subido_por = VALUES(subido_por),
                subido_en = VALUES(subido_en)'
        );
        $stmt->execute([
            ':periodo' => (string) $datos['periodo'],
            ':archivo_url' => (string) $datos['archivo_url'],
            ':tipo' => (string) $datos['tipo'],
            ':subido_por' => (int) $datos['subido_por'],
            ':subido_en' => $subido_en,
        ]);
    }
}