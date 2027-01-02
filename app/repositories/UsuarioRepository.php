<?php
declare(strict_types=1);

/**
 * Repositorio de acceso a datos para la tabla usuarios.
 * Creado en TASK-007 con obtenerSesionVersion(); TASK-053 lo amplía con el CRUD completo.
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
    public function existeUsername(string $username, ?int $excluir_id = null): bool
    {
        return $this->existeCampoUnico('username', $username, $excluir_id);
    }

    /**
     * Indica si ya existe un usuario con la cédula indicada.
     */
    public function existeCedula(string $cedula, ?int $excluir_id = null): bool
    {
        return $this->existeCampoUnico('cedula', $cedula, $excluir_id);
    }

    /**
     * Indica si ya existe un usuario con el email indicado.
     */
    public function existeEmail(string $email, ?int $excluir_id = null): bool
    {
        return $this->existeCampoUnico('email', $email, $excluir_id);
    }

    private function existeCampoUnico(string $campo, string $valor, ?int $excluir_id = null): bool
    {
        $sql = "SELECT 1 FROM usuarios WHERE {$campo} = :valor";
        $params = [':valor' => $valor];

        if ($excluir_id !== null) {
            $sql .= ' AND id <> :excluir_id';
            $params[':excluir_id'] = $excluir_id;
        }

        $sql .= ' LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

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
     * Desactiva un usuario (nunca elimina el registro) e invalida sus sesiones.
     */
    public function desactivar(int $usuario_id): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE usuarios
             SET activo = 0,
                 sesion_version = sesion_version + 1
             WHERE id = :id'
        );
        $stmt->execute([':id' => $usuario_id]);
    }

    /**
     * Genera una contraseña temporal aleatoria, la guarda hasheada y
     * resetea intentos fallidos/bloqueo e invalida sesiones activas.
     * Longitud 12 chars, alfabeto sin caracteres ambiguos.
     * Retorna string en texto plano si el UPDATE fue exitoso; null si el id
     * no existe (contraseña NO se persistió). TASK-055/057 muestran la
     * contraseña UNA SOLA VEZ (patrón TASK-019/048) — no la guardan ni la loguean.
     */
    public function generarPasswordTemporal(int $usuario_id): ?string
    {
        $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
        $max = strlen($alfabeto) - 1;
        $password = '';
        for ($i = 0; $i < 12; $i++) {
            $password .= $alfabeto[random_int(0, $max)];
        }

        $stmt = $this->pdo->prepare(
            'UPDATE usuarios
             SET password_hash = :password_hash,
                 intentos_fallidos = 0,
                 bloqueado_hasta = NULL,
                 sesion_version = sesion_version + 1
             WHERE id = :id'
        );
        $stmt->execute([
            ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ':id' => $usuario_id,
        ]);

        if ($stmt->rowCount() > 0) {
            return $password;
        }

        return null;
    }

    /**
     * Partial update de perfil: nombre, cedula, email, telefono, username, rol.
     * NUNCA modifica password_hash ni activo (activo se cambia solo por
     * desactivar() o activarCuenta() — evita bypass de activación).
     * Key ausente en $datos mantiene el valor actual; key presente con null
     * → nullar (intencional). Campos fuera de la lista son ignorados.
     * true = usuario existía + UPDATE ejecutado (no-op OK); false = usuario no existe.
     *
     * @param array<string, mixed> $datos
     */
    public function actualizar(int $id, array $datos): bool
    {
        $existe = $this->obtenerPorId($id);
        if ($existe === null) {
            return false; // usuario no existe
        }

        $campos = ['nombre', 'cedula', 'email', 'telefono', 'username', 'rol'];
        $sets = [];
        $params = [':id' => $id];

        foreach ($campos as $c) {
            if (array_key_exists($c, $datos)) {
                $sets[] = $c . ' = :' . $c;
                $params[':' . $c] = $datos[$c];
            }
            // key ausente → no se incluye en SET (mantiene valor actual en BD)
        }

        // sesion_version se incrementa solo si rol es válido y difiere del actual
        if (array_key_exists('rol', $datos)
            && is_string($datos['rol'])
            && in_array($datos['rol'], ['admin', 'junta', 'usuario'], true)
            && $datos['rol'] !== $existe['rol']
        ) {
            $sets[] = 'sesion_version = sesion_version + 1';
        }

        if (empty($sets)) {
            return true; // no hay nada que actualizar → éxito no-op
        }

        $sql = 'UPDATE usuarios SET ' . implode(', ', $sets) . ' WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            if ($v === null) {
                $stmt->bindValue($k, null, PDO::PARAM_NULL);
            } elseif (is_int($v)) {
                $stmt->bindValue($k, $v, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($k, $v, PDO::PARAM_STR);
            }
        }
        $stmt->execute();

        return true; // UPDATE ejecutado (aunque rowCount=0 por no-op → éxito)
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

    /**
     * Lista usuarios con paginación opcional y filtro por rol opcional
     * (patrón TASK-014: LIMIT/OFFSET con clamp).
     * Filtro por rol: bind directo al SQL (repo defensivo — rol inválido → 0 filas).
     * El controller valida whitelist antes de llamar. listar() NO expone
     * password_hash ni codigo_activacion_hash.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listar(int $limit = 20, int $offset = 0, ?string $rol = null): array
    {
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);

        $where = '';
        if ($rol !== null) {
            $where = ' WHERE rol = :rol';
        }

        $stmt = $this->pdo->prepare(
            'SELECT id, username, nombre, cedula, email, telefono, rol, activo,
                    notificaciones_activas, creado_en
             FROM usuarios'
            . $where .
            ' ORDER BY id ASC
             LIMIT :limit OFFSET :offset'
        );
        if ($rol !== null) {
            $stmt->bindValue(':rol', $rol, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Cuenta usuarios, con filtro por rol opcional.
     * Filtro por rol: bind directo al SQL (repo defensivo — rol inválido → 0 filas).
     * El controller valida whitelist antes de llamar.
     */
    public function contar(?string $rol = null): int
    {
        $where = '';
        if ($rol !== null) {
            $where = ' WHERE rol = :rol';
        }

        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM usuarios' . $where);
        if ($rol !== null) {
            $stmt->bindValue(':rol', $rol, PDO::PARAM_STR);
        }
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }
}
