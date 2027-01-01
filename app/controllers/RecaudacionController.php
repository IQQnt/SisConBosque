<?php
declare(strict_types=1);

/**
 * Controlador de recaudaciones extraordinarias.
 * TASK-048: crear() (form + POST, Forma B, transacción e idempotencia por request_id).
 * TASK-049: listar(), cerrar() y vista de gestión para la Junta.
 * TASK-050: verActivas() y vista de recaudaciones activas para usuarios con acceso.
 */
class RecaudacionController
{
    /**
     * Listado de recaudaciones extraordinarias activas.
     * Autorizado por accesos_vivienda.activo=1 (cualquier rol); sin acceso → 403,
     * salvo usuario sin viviendas asignadas que ve un mensaje informativo.
     */
    public function verActivas(): void
    {
        requerirSesion();

        $usuario_id = (int) $_SESSION['usuario_id'];
        $rol = (string) ($_SESSION['rol'] ?? '');

        $pdo = db_connect();
        $vivienda_repo = new ViviendaRepository($pdo);
        $viviendas = $vivienda_repo->obtenerPorUsuario($usuario_id);

        if (empty($viviendas)) {
            if ($rol !== 'usuario') {
                render_error(403);
            }
            $recaudaciones = [];
        } else {
            $recaudacion_repo = new RecaudacionRepository($pdo);
            $recaudaciones = $recaudacion_repo->listarActivas();
        }

        $flash_error = flash_get('error');
        $flash_exito = flash_get('exito');

        require dirname(__DIR__) . '/views/usuario/recaudaciones.php';
    }

    /**
     * Listado de todas las recaudaciones (activas y cerradas) con acciones.
     * Solo rol junta.
     */
    public function listar(): void
    {
        requerirSesion();
        requiereRol(['junta']);

        $pdo = db_connect();
        $recaudacion_repo = new RecaudacionRepository($pdo);
        $recaudaciones = $recaudacion_repo->listarTodas();

        $flash_error = flash_get('error');
        $flash_exito = flash_get('exito');

        require dirname(__DIR__) . '/views/junta/recaudaciones/index.php';
    }

    /**
     * Cierra una recaudación activa. Idempotente si ya estaba cerrada.
     * Solo rol junta + CSRF (POST).
     */
    public function cerrar(): void
    {
        requerirSesion();
        requiereRol(['junta']);
        csrf_verify();

        $id_raw = $_POST['id'] ?? '';
        if (!is_string($id_raw) || !ctype_digit($id_raw) || (int) $id_raw <= 0) {
            render_error(404);
        }
        $id = (int) $id_raw;

        $pdo = db_connect();
        $recaudacion_repo = new RecaudacionRepository($pdo);

        $recaudacion = $recaudacion_repo->obtenerPorId($id);
        if ($recaudacion === null) {
            render_error(404);
        }

        try {
            $cerrada = $recaudacion_repo->cerrar($id);
        } catch (Throwable $e) {
            error_log('[RECAUDACION] Error al cerrar recaudación #' . $id . ': ' . $e->getMessage());
            flash_set('error', 'No se pudo cerrar la recaudación. Intenta de nuevo.');
            header('Location: ?c=Recaudacion&a=listar');
            exit;
        }

        if ($cerrada) {
            flash_set('exito', 'Recaudación cerrada.');
        } else {
            flash_set('exito', 'La recaudación ya estaba cerrada.');
        }

        header('Location: ?c=Recaudacion&a=listar');
        exit;
    }

    /**
     * Formulario y procesamiento de creación de una recaudación extraordinaria.
     * Solo rol junta.
     */
    public function crear(): void
    {
        requerirSesion();
        requiereRol(['junta']);

        $pdo = db_connect();
        $usuario_id = (int) $_SESSION['usuario_id'];

        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->procesarCreacion($pdo, $usuario_id);
            return;
        }

        $errores = flash_get('errores', []);
        if (!is_array($errores)) {
            $errores = [];
        }
        $flash_error = flash_get('error');
        $flash_exito = flash_get('exito');

        require dirname(__DIR__) . '/views/junta/recaudaciones/form.php';
    }

    private function procesarCreacion(PDO $pdo, int $usuario_id): void
    {
        csrf_verify();

        $campo = static function (string $nombre): string {
            $valor = $_POST[$nombre] ?? '';
            return is_scalar($valor) ? trim((string) $valor) : '';
        };

        $titulo = $campo('titulo');
        $descripcion = $campo('descripcion');
        $monto_usd_raw = $campo('monto_usd');
        $fecha_limite = $campo('fecha_limite');
        $request_id = $campo('_request_id');

        if ($request_id === '' || strlen($request_id) > 36) {
            flash_set('error', 'No se pudo procesar la solicitud. Intenta de nuevo.');
            header('Location: ?c=Recaudacion&a=crear');
            exit;
        }

        $errores = [];

        if ($titulo === '') {
            $errores['titulo'] = 'El título es obligatorio.';
        } elseif (strlen($titulo) > 150) {
            $errores['titulo'] = 'El título no puede exceder 150 caracteres.';
        }

        $monto_usd = 0.0;
        if ($monto_usd_raw === '') {
            $errores['monto_usd'] = 'El monto en USD es obligatorio.';
        } elseif (!is_numeric($monto_usd_raw)) {
            $errores['monto_usd'] = 'El monto en USD debe ser un número.';
        } elseif ((float) $monto_usd_raw <= 0) {
            $errores['monto_usd'] = 'El monto en USD debe ser mayor que 0.';
        } elseif ((float) $monto_usd_raw > 99999999.99) {
            $errores['monto_usd'] = 'El monto en USD excede el máximo permitido.';
        } else {
            $monto_usd = round((float) $monto_usd_raw, 2);
            if ($monto_usd <= 0) {
                $errores['monto_usd'] = 'El monto en USD debe ser mayor que 0.';
            }
        }

        if ($fecha_limite === '') {
            $errores['fecha_limite'] = 'La fecha límite es obligatoria.';
        } else {
            $fecha_dt = DateTimeImmutable::createFromFormat('Y-m-d', $fecha_limite);
            if ($fecha_dt === false || $fecha_dt->format('Y-m-d') !== $fecha_limite) {
                $errores['fecha_limite'] = 'La fecha límite no es válida.';
            } else {
                // fecha_limite es DATE sin timezone: comparar contra la fecha local de Caracas.
                $hoy = (new DateTimeImmutable('now', new DateTimeZone('America/Caracas')))->format('Y-m-d');
                if ($fecha_limite <= $hoy) {
                    $errores['fecha_limite'] = 'La fecha límite debe ser una fecha futura.';
                }
            }
        }

        if ($errores !== []) {
            flash_set('errores', $errores);
            old_set($_POST);
            header('Location: ?c=Recaudacion&a=crear');
            exit;
        }

        $recaudacion_repo = new RecaudacionRepository($pdo);
        $notificacion_repo = new NotificacionRepository($pdo);
        $acceso_repo = new AccesoViviendaRepository($pdo);

        try {
            $pdo->beginTransaction();

            $recaudacion_repo->crear([
                'titulo' => $titulo,
                'descripcion' => $descripcion !== '' ? $descripcion : null,
                'monto_usd' => $monto_usd,
                'fecha_limite' => $fecha_limite,
                'estado' => 'activa',
                'creado_por' => $usuario_id,
                'creado_en' => date('Y-m-d H:i:s'),
                'request_id' => $request_id,
            ]);

            $usuarios_con_acceso = $acceso_repo->listarUsuariosConAccesoActivo();
            $mensaje = 'Nueva recaudación extraordinaria: ' . $titulo
                . '. Monto USD ' . number_format($monto_usd, 2, '.', '')
                . ', límite ' . $fecha_limite . '.';
            $notificacion_repo->crearParaUsuarios($usuarios_con_acceso, 'recaudacion_nueva', $mensaje);

            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $codigo_sql = (string) $e->getCode();
            $info = $e->errorInfo ?? null;
            $codigo_mysql = is_array($info) ? (int) ($info[1] ?? 0) : 0;

            // UNIQUE (23000 / 1062): operación idempotente ya ejecutada → redirect a éxito.
            if ($codigo_sql === '23000' || $codigo_mysql === 1062) {
                flash_set('exito', 'La recaudación ya fue procesada.');
                header('Location: ?c=Recaudacion&a=listar');
                exit;
            }

            error_log('[RECAUDACION] Error al crear recaudación: ' . $e->getMessage());
            flash_set('error', 'No se pudo crear la recaudación. Intenta de nuevo.');
            header('Location: ?c=Recaudacion&a=crear');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('[RECAUDACION] Error inesperado al crear recaudación: ' . $e->getMessage());
            flash_set('error', 'No se pudo crear la recaudación. Intenta de nuevo.');
            header('Location: ?c=Recaudacion&a=crear');
            exit;
        }

        old_clear();
        flash_set('exito', 'Recaudación extraordinaria creada correctamente.');
        header('Location: ?c=Recaudacion&a=listar');
        exit;
    }
}
