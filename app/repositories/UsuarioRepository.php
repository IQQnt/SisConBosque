<?php
declare(strict_types=1);

/**
 * Repositorio de acceso a datos para la tabla usuarios.
 * Creado en TASK-007 con solo obtenerSesionVersion(); TASK-053 lo amplía con el CRUD completo.
 */
class UsuarioRepository
{
    public function __construct(private PDO $pdo) {}

    /**
     * Retorna la sesion_version actual del usuario o null si no existe.
     */
    public function obtenerSesionVersion(int $usuario_id): ?int
    {
        $stmt = $this->pdo->prepare('SELECT sesion_version FROM usuarios WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $usuario_id]);
        $fila = $stmt->fetch();

        if ($fila === false) {
            return null;
        }

        return (int) $fila['sesion_version'];
    }

    /**
     * Indica si ya existe al menos un usuario con rol 'admin'.
     */
    public function existeAdmin(): bool
    {
        $stmt = $this->pdo->prepare("SELECT 1 FROM usuarios WHERE rol = 'admin' LIMIT 1");
        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Crea un usuario y retorna su ID generado.
     * Acepta campos nullable para soportar tanto admin como carga masiva/inquilinos.
     *
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO usuarios (
                username,
                password_hash,
                codigo_activacion_hash,
                rol,
                activo,
                notificaciones_activas,
                nombre,
                cedula,
                email,
                telefono,
                creado_en
            ) VALUES (
                :username,
                :password_hash,
                :codigo_activacion_hash,
                :rol,
                :activo,
                :notificaciones_activas,
                :nombre,
                :cedula,
                :email,
                :telefono,
                NOW()
            )'
        );

        $stmt->execute([
            ':username' => $datos['username'] ?? null,
            ':password_hash' => $datos['password_hash'] ?? null,
            ':codigo_activacion_hash' => $datos['codigo_activacion_hash'] ?? null,
            ':rol' => $datos['rol'],
            ':activo' => (int) ($datos['activo'] ?? 0),
            ':notificaciones_activas' => (int) ($datos['notificaciones_activas'] ?? 1),
            ':nombre' => $datos['nombre'] ?? null,
            ':cedula' => $datos['cedula'] ?? null,
            ':email' => $datos['email'] ?? null,
            ':telefono' => $datos['telefono'] ?? null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }
}
