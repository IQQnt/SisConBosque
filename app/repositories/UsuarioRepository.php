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

    /**
     * Busca un usuario por email, cedula o username para autenticación.
     * Retorna la fila únicamente si existe una sola coincidencia exacta.
     *
     * @return array<string, mixed>|null
     */
    public function obtenerParaLogin(string $identifier): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM usuarios
             WHERE email = :email OR cedula = :cedula OR username = :username
             LIMIT 2'
        );
        $stmt->execute([
            ':email' => $identifier,
            ':cedula' => $identifier,
            ':username' => $identifier,
        ]);

        $filas = $stmt->fetchAll();
        if (count($filas) !== 1) {
            return null;
        }

        return $filas[0];
    }

    /**
     * Obtiene un usuario por su ID.
     *
     * @return array<string, mixed>|null
     */
    public function obtenerPorId(int $usuario_id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM usuarios WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $usuario_id]);
        $fila = $stmt->fetch();

        if ($fila === false) {
            return null;
        }

        return $fila;
    }

    /**
     * Busca un usuario por cédula o email para el flujo de activación.
     * Retorna la fila únicamente si existe una única coincidencia exacta.
     *
     * @return array<string, mixed>|null
     */
    public function obtenerPorCedulaOEmail(string $identifier): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM usuarios
             WHERE cedula = :cedula OR email = :email
             LIMIT 2'
        );
        $stmt->execute([
            ':cedula' => $identifier,
            ':email' => $identifier,
        ]);

        $filas = $stmt->fetchAll();
        if (count($filas) !== 1) {
            return null;
        }

        return $filas[0];
    }

    /**
     * Activa una cuenta pendiente estableciendo su contraseña y limpiando el código.
     * Retorna true solo si la fila estaba pendiente y fue actualizada (previene races).
     */
    public function activarCuenta(int $usuario_id, string $password_hash): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE usuarios
             SET password_hash = :password_hash,
                 codigo_activacion_hash = NULL,
                 activo = 1
             WHERE id = :id
               AND activo = 0
               AND codigo_activacion_hash IS NOT NULL'
        );
        $stmt->execute([
            ':password_hash' => $password_hash,
            ':id' => $usuario_id,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Indica si ya existe un usuario con el username indicado.
     */
    public function existeUsername(string $username): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM usuarios WHERE username = :username LIMIT 1');
        $stmt->execute([':username' => $username]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Registra un intento fallido de login.
     * Si $bloquear es true, reinicia intentos_fallidos y bloquea la cuenta por 15 min (UTC).
     */
    public function registrarIntentoFallido(int $usuario_id, int $intentos_fallidos, bool $bloquear): void
    {
        if ($bloquear) {
            $stmt = $this->pdo->prepare(
                'UPDATE usuarios
                 SET intentos_fallidos = 0,
                     bloqueado_hasta = DATE_ADD(NOW(), INTERVAL 15 MINUTE)
                 WHERE id = :id'
            );
            $stmt->execute([':id' => $usuario_id]);
            return;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE usuarios
             SET intentos_fallidos = :intentos
             WHERE id = :id'
        );
        $stmt->execute([
            ':intentos' => $intentos_fallidos,
            ':id' => $usuario_id,
        ]);
    }

    /**
     * Resetea el contador de intentos fallidos y levanta el bloqueo temporal.
     */
    public function resetearIntentosLogin(int $usuario_id): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE usuarios
             SET intentos_fallidos = 0,
                 bloqueado_hasta = NULL
             WHERE id = :id'
        );
        $stmt->execute([':id' => $usuario_id]);
    }

    /**
     * Desactiva un usuario (nunca elimina el registro).
     */
    public function desactivar(int $usuario_id): void
    {
        $stmt = $this->pdo->prepare('UPDATE usuarios SET activo = 0 WHERE id = :id');
        $stmt->execute([':id' => $usuario_id]);
    }

    /**
     * Lista usuarios básicos para selects de asignación de propietario.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarParaSelect(): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nombre, cedula, email
             FROM usuarios
             ORDER BY nombre ASC, email ASC'
        );
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Lista usuarios activos de un rol determinado (mínimo para TASK-028; TASK-053 lo completa).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarPorRol(string $rol): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, username, nombre, cedula, email
             FROM usuarios
             WHERE rol = :rol
               AND activo = 1
             ORDER BY nombre ASC, email ASC'
        );
        $stmt->execute([':rol' => $rol]);

        return $stmt->fetchAll();
    }
}
