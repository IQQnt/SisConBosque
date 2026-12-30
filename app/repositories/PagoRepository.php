<?php
declare(strict_types=1);

/**
 * Repositorio de acceso a datos para la tabla pagos.
 * TASK-024: métodos base para subir, listar, confirmar/rechazar pagos.
 */
class PagoRepository
{
    public function __construct(private PDO $pdo) {}

    /**
     * Inserta un pago y retorna su ID generado.
     *
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO pagos (
                vivienda_id,
                recaudacion_id,
                creado_por,
                confirmado_por,
                recibido_por,
                tipo,
                concepto,
                periodo,
                monto_usd,
                tasa,
                monto_bs,
                fecha_pago,
                banco,
                referencia,
                metodo,
                estado,
                motivo_rechazo,
                comprobante_url,
                solvencia_codigo,
                clave_unica,
                confirmado_en,
                creado_en
            ) VALUES (
                :vivienda_id,
                :recaudacion_id,
                :creado_por,
                :confirmado_por,
                :recibido_por,
                :tipo,
                :concepto,
                :periodo,
                :monto_usd,
                :tasa,
                :monto_bs,
                :fecha_pago,
                :banco,
                :referencia,
                :metodo,
                :estado,
                :motivo_rechazo,
                :comprobante_url,
                :solvencia_codigo,
                :clave_unica,
                :confirmado_en,
                NOW()
            )'
        );

        $stmt->execute([
            ':vivienda_id' => (int) $datos['vivienda_id'],
            ':recaudacion_id' => isset($datos['recaudacion_id']) ? (int) $datos['recaudacion_id'] : null,
            ':creado_por' => (int) $datos['creado_por'],
            ':confirmado_por' => isset($datos['confirmado_por']) ? (int) $datos['confirmado_por'] : null,
            ':recibido_por' => isset($datos['recibido_por']) ? (int) $datos['recibido_por'] : null,
            ':tipo' => (string) $datos['tipo'],
            ':concepto' => (string) $datos['concepto'],
            ':periodo' => (string) $datos['periodo'],
            ':monto_usd' => (string) $datos['monto_usd'],
            ':tasa' => (string) $datos['tasa'],
            ':monto_bs' => (string) $datos['monto_bs'],
            ':fecha_pago' => (string) $datos['fecha_pago'],
            ':banco' => $datos['banco'] ?? null,
            ':referencia' => $datos['referencia'] ?? null,
            ':metodo' => (string) $datos['metodo'],
            ':estado' => (string) ($datos['estado'] ?? 'pendiente'),
            ':motivo_rechazo' => $datos['motivo_rechazo'] ?? null,
            ':comprobante_url' => $datos['comprobante_url'] ?? null,
            ':solvencia_codigo' => $datos['solvencia_codigo'] ?? null,
            ':clave_unica' => $datos['clave_unica'] ?? null,
            ':confirmado_en' => $datos['confirmado_en'] ?? null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Obtiene un pago por ID con datos relacionados para detalle/solvencia.
     *
     * @return array<string, mixed>|null
     */
    public function obtenerPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                p.*,
                v.codigo AS vivienda_codigo,
                prop.nombre AS propietario_nombre,
                prop.cedula AS propietario_cedula,
                creador.nombre AS creado_por_nombre,
                confirmador.nombre AS confirmado_por_nombre,
                receptor.nombre AS recibido_por_nombre
             FROM pagos p
             INNER JOIN viviendas v ON v.id = p.vivienda_id
             INNER JOIN usuarios prop ON prop.id = v.propietario_id
             INNER JOIN usuarios creador ON creador.id = p.creado_por
             LEFT JOIN usuarios confirmador ON confirmador.id = p.confirmado_por
             LEFT JOIN usuarios receptor ON receptor.id = p.recibido_por
             WHERE p.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch();

        return $fila === false ? null : $fila;
    }

    /**
     * Verifica si ya existe un pago ordinario aprobado para la vivienda y período.
     */
    public function existeAprobadoOrdinario(int $vivienda_id, string $periodo): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT 1
             FROM pagos
             WHERE vivienda_id = :vivienda_id
               AND periodo = :periodo
               AND tipo = 'ordinario'
               AND estado = 'aprobado'
             LIMIT 1"
        );
        $stmt->execute([
            ':vivienda_id' => $vivienda_id,
            ':periodo' => $periodo,
        ]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Lista pagos pendientes para la cola de la Junta (todos).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarPendientes(): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                p.*,
                v.codigo AS vivienda_codigo,
                prop.nombre AS propietario_nombre,
                creador.nombre AS creado_por_nombre,
                receptor.nombre AS recibido_por_nombre
             FROM pagos p
             INNER JOIN viviendas v ON v.id = p.vivienda_id
             INNER JOIN usuarios prop ON prop.id = v.propietario_id
             INNER JOIN usuarios creador ON creador.id = p.creado_por
             LEFT JOIN usuarios receptor ON receptor.id = p.recibido_por
             WHERE p.estado = 'pendiente'
             ORDER BY p.creado_en ASC, p.id ASC"
        );
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Lista pagos pendientes visibles para un miembro de Junta específico.
     * Incluye transferencias/pago móvil (todos) y efectivo recibido por ese usuario.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarPendientesPorRecibidoPor(int $usuario_id): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                p.*,
                v.codigo AS vivienda_codigo,
                prop.nombre AS propietario_nombre,
                creador.nombre AS creado_por_nombre,
                receptor.nombre AS recibido_por_nombre
             FROM pagos p
             INNER JOIN viviendas v ON v.id = p.vivienda_id
             INNER JOIN usuarios prop ON prop.id = v.propietario_id
             INNER JOIN usuarios creador ON creador.id = p.creado_por
             LEFT JOIN usuarios receptor ON receptor.id = p.recibido_por
             WHERE p.estado = 'pendiente'
               AND (p.metodo <> 'efectivo' OR p.recibido_por = :usuario_id)
             ORDER BY p.creado_en ASC, p.id ASC"
        );
        $stmt->execute([':usuario_id' => $usuario_id]);

        return $stmt->fetchAll();
    }

    /**
     * Lista pagos de una vivienda para un año (periodo YYYY-*).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarPorVivienda(int $vivienda_id, string $periodo_anio): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT *
             FROM pagos
             WHERE vivienda_id = :vivienda_id
               AND periodo LIKE :periodo_anio
             ORDER BY periodo ASC, creado_en ASC, id ASC"
        );
        $stmt->execute([
            ':vivienda_id' => $vivienda_id,
            ':periodo_anio' => $periodo_anio . '-%',
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Actualiza el estado de un pago pendiente de forma condicional.
     * Solo afecta filas con estado='pendiente'. Devuelve rowCount().
     *
     * Campos extra permitidos: confirmado_por, confirmado_en, motivo_rechazo,
     * solvencia_codigo, clave_unica.
     *
     * @param array<string, mixed> $extra
     */
    public function actualizarEstado(int $id, string $estado, array $extra = []): int
    {
        $permitidos = [
            'confirmado_por',
            'confirmado_en',
            'motivo_rechazo',
            'solvencia_codigo',
            'clave_unica',
        ];

        $set = ['estado = :estado'];
        $params = [
            ':estado' => $estado,
            ':id' => $id,
        ];

        foreach ($permitidos as $campo) {
            if (array_key_exists($campo, $extra)) {
                $set[] = $campo . ' = :' . $campo;
                $params[':' . $campo] = $extra[$campo];
            }
        }

        $sql = 'UPDATE pagos SET ' . implode(', ', $set)
            . " WHERE id = :id AND estado = 'pendiente'";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount();
    }

    /**
     * Cuenta pagos por estado.
     */
    public function contarPorEstado(string $estado): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM pagos WHERE estado = :estado');
        $stmt->execute([':estado' => $estado]);

        return (int) $stmt->fetchColumn();
    }
}
