<?php
declare(strict_types=1);

/**
 * Repositorio de acceso a datos para la tabla accesos_vivienda.
 * Creado en TASK-015 con crear(); ampliado en TASK-017.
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

    /**
     * Obtiene el acceso activo de un usuario a una vivienda, o null si no existe.
     *
     * @return array<string, mixed>|null
     */
    public function obtenerActivo(int $usuario_id, int $vivienda_id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM accesos_vivienda
             WHERE usuario_id = :usuario_id
               AND vivienda_id = :vivienda_id
               AND activo = 1
             LIMIT 1'
        );
        $stmt->execute([
            ':usuario_id' => $usuario_id,
            ':vivienda_id' => $vivienda_id,
        ]);
        $fila = $stmt->fetch();

        return $fila === false ? null : $fila;
    }

    /**
     * Lista todos los accesos asociados a una vivienda junto con datos básicos del usuario.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarPorVivienda(int $vivienda_id): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT av.*, u.username, u.nombre, u.cedula, u.email, u.rol
             FROM accesos_vivienda av
             INNER JOIN usuarios u ON u.id = av.usuario_id
             WHERE av.vivienda_id = :vivienda_id
             ORDER BY av.activo DESC, av.tipo ASC, av.creado_en ASC'
        );
        $stmt->execute([':vivienda_id' => $vivienda_id]);

        return $stmt->fetchAll();
    }

    /**
     * Obtiene un registro de acceso por su ID.
     *
     * @return array<string, mixed>|null
     */
    public function obtenerPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM accesos_vivienda WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch();

        return $fila === false ? null : $fila;
    }

    /**
     * Lista los IDs de usuarios con al menos un acceso activo a vivienda.
     * Usado para notificar eventos a los usuarios con acceso vigente.
     *
     * @return array<int, int>
     */
    public function listarUsuariosConAccesoActivo(): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT DISTINCT usuario_id
             FROM accesos_vivienda
             WHERE activo = 1
             ORDER BY usuario_id ASC'
        );
        $stmt->execute();

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Revoca (desactiva) un acceso de vivienda sin eliminar el registro.
     * Retorna true si se actualizó una fila activa.
     */
    public function revocar(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE accesos_vivienda
             SET activo = 0,
                 revocado_en = NOW()
             WHERE id = :id
               AND activo = 1'
        );
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
