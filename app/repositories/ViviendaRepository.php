<?php
declare(strict_types=1);

/**
 * Repositorio de acceso a datos para la tabla viviendas.
 * Sigue patrón DI estándar con PDO inyectado y consultas preparadas.
 */
class ViviendaRepository
{
    public function __construct(private PDO $pdo) {}

    /**
     * Lista viviendas paginadas junto con datos básicos del propietario.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listar(int $limit = 20, int $offset = 0): array
    {
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);

        $stmt = $this->pdo->prepare(
            'SELECT v.*, u.nombre AS propietario_nombre, u.cedula AS propietario_cedula
             FROM viviendas v
             INNER JOIN usuarios u ON u.id = v.propietario_id
             ORDER BY v.codigo ASC
             LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Cuenta el total de viviendas registradas (soporte de paginación).
     */
    public function contar(): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM viviendas');
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * Obtiene una vivienda por su ID o null si no existe.
     *
     * @return array<string, mixed>|null
     */
    public function obtenerPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT v.*, u.nombre AS propietario_nombre, u.cedula AS propietario_cedula
             FROM viviendas v
             INNER JOIN usuarios u ON u.id = v.propietario_id
             WHERE v.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch();

        return $fila === false ? null : $fila;
    }

    /**
     * Verifica si ya existe una vivienda con el código indicado.
     * Permite excluir un ID al editar.
     */
    public function existeCodigo(string $codigo, ?int $excluir_id = null): bool
    {
        if ($excluir_id !== null) {
            $stmt = $this->pdo->prepare(
                'SELECT 1 FROM viviendas WHERE codigo = :codigo AND id <> :id LIMIT 1'
            );
            $stmt->execute([
                ':codigo' => $codigo,
                ':id' => $excluir_id,
            ]);
            return $stmt->fetchColumn() !== false;
        }

        $stmt = $this->pdo->prepare('SELECT 1 FROM viviendas WHERE codigo = :codigo LIMIT 1');
        $stmt->execute([':codigo' => $codigo]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Inserta una nueva vivienda y retorna su ID generado.
     *
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO viviendas (codigo, propietario_id, activa, creado_en)
             VALUES (:codigo, :propietario_id, :activa, NOW())'
        );
        $stmt->execute([
            ':codigo' => $datos['codigo'],
            ':propietario_id' => (int) $datos['propietario_id'],
            ':activa' => (int) ($datos['activa'] ?? 1),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Actualiza código, propietario y estado de una vivienda.
     *
     * @param array<string, mixed> $datos
     */
    public function actualizar(int $id, array $datos): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE viviendas
             SET codigo = :codigo,
                 propietario_id = :propietario_id,
                 activa = :activa,
                 actualizado_en = NOW()
             WHERE id = :id'
        );
        $stmt->execute([
            ':codigo' => $datos['codigo'],
            ':propietario_id' => (int) $datos['propietario_id'],
            ':activa' => (int) ($datos['activa'] ?? 1),
            ':id' => $id,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Lista las viviendas a las que un usuario tiene acceso activo.
     * Autoriza estrictamente por accesos_vivienda.activo = 1 (nunca por propietario_id).
     *
     * @return array<int, array<string, mixed>>
     */
    public function obtenerPorUsuario(int $usuario_id): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT v.*, av.tipo AS tipo_acceso
             FROM viviendas v
             INNER JOIN accesos_vivienda av ON av.vivienda_id = v.id
             WHERE av.usuario_id = :usuario_id
               AND av.activo = 1
             ORDER BY v.codigo ASC'
        );
        $stmt->execute([':usuario_id' => $usuario_id]);

        return $stmt->fetchAll();
    }
}
