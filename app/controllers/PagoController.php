<?php
declare(strict_types=1);

/**
 * Controlador de pagos.
 * TASK-028: subirComprobante() (form + POST, Forma B).
 * TASK-030: confirmar() (transacción + UPDATE condicional).
 * TASK-031: rechazar() (transacción + UPDATE condicional).
 * TASK-032: listarPendientes() (cola de pagos pendientes para la Junta).
 * TASK-033: verDetalle() (detalle de pago para la Junta).
 * TASK-051: GET de subirComprobante integra tipo/recaudacion_id para precargar recaudación.
 * Mini-fix TASK-051: fecha_pago no futura, periodo server-side para extraordinarios y monto fijo.
 */
class PagoController
{
    /**
     * Formulario y procesamiento de subida de comprobante de pago.
     * Cualquier rol con acceso activo (accesos_vivienda.activo=1) sobre la vivienda.
     */
    public function subirComprobante(): void
    {
        requerirSesion();
        requiereRol(['admin', 'junta', 'usuario']);

        $pdo = db_connect();
        $usuario_id = (int) $_SESSION['usuario_id'];

        $vivienda_repo = new ViviendaRepository($pdo);
        $config_repo = new ConfiguracionRepository($pdo);
        $recaudacion_repo = new RecaudacionRepository($pdo);
        $usuario_repo = new UsuarioRepository($pdo);

        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->procesarSubida(
                $pdo,
                $usuario_id,
                $vivienda_repo,
                $recaudacion_repo,
                $usuario_repo
            );
            return;
        }

        $viviendas = $vivienda_repo->obtenerPorUsuario($usuario_id);
        $recaudaciones_activas = $recaudacion_repo->listarActivas();
        $miembros_junta = $usuario_repo->listarPorRol('junta');

        $config = $config_repo->obtener();
        $cuota_ordinaria = $config !== null
            ? (float) $config['cuota_ordinaria_usd']
            : (float) CUOTA_ORDINARIA_USD;

        $tasa_sugerida = obtenerTasaOficial();

        // TASK-051: precarga desde query params (tipo whitelist + recaudación activa).
        $tipo_get = 'ordinario';
        $tipo_raw = $_GET['tipo'] ?? '';
        if (is_string($tipo_raw) && in_array($tipo_raw, ['ordinario', 'extraordinario'], true)) {
            $tipo_get = $tipo_raw;
        }

        $recaudacion_id_get = '';
        $monto_recaudacion_get = '';
        $concepto_recaudacion_get = '';

        if ($tipo_get === 'extraordinario' && isset($_GET['recaudacion_id'])) {
            $rid_raw = $_GET['recaudacion_id'];
            if (is_string($rid_raw) && ctype_digit($rid_raw) && (int) $rid_raw > 0) {
                $rid = (int) $rid_raw;
                foreach ($recaudaciones_activas as $recaudacion) {
                    if ((int) ($recaudacion['id'] ?? 0) === $rid) {
                        $recaudacion_id_get = (string) $rid;
                        $monto_recaudacion_get = number_format((float) ($recaudacion['monto_usd'] ?? 0), 2, '.', '');
                        $concepto_recaudacion_get = (string) ($recaudacion['titulo'] ?? '');
                        break;
                    }
                }
            }
        }

        $errores = flash_get('errores', []);
        if (!is_array($errores)) {
            $errores = [];
        }
        $flash_error = flash_get('error');
        $flash_exito = flash_get('exito');

        require dirname(__DIR__) . '/views/usuario/subir_comprobante.php';
    }

    private function procesarSubida(
        PDO $pdo,
        int $usuario_id,
        ViviendaRepository $vivienda_repo,
        RecaudacionRepository $recaudacion_repo,
        UsuarioRepository $usuario_repo
    ): void {
        csrf_verify();

        $campo = static function (string $nombre): string {
            $valor = $_POST[$nombre] ?? '';
            return is_scalar($valor) ? trim((string) $valor) : '';
        };

        $vivienda_id_raw = $campo('vivienda_id');
        if (!ctype_digit($vivienda_id_raw) || (int) $vivienda_id_raw <= 0) {
            flash_set('errores', ['vivienda_id' => 'Selecciona una vivienda válida.']);
            old_set($_POST);
            header('Location: ?c=Pago&a=subirComprobante');
            exit;
        }

        $vivienda_id = (int) $vivienda_id_raw;

        // Autorización estricta por accesos_vivienda.activo=1 (403 si no tiene acceso).
        requerirAccesoVivienda($usuario_id, $vivienda_id);

        $vivienda = $vivienda_repo->obtenerPorId($vivienda_id);
        if ($vivienda === null) {
            render_error(404);
        }
        $vivienda_codigo = (string) $vivienda['codigo'];

        $recaudaciones_activas = $recaudacion_repo->listarActivas();
        $recaudaciones_por_id = [];
        foreach ($recaudaciones_activas as $recaudacion) {
            $recaudaciones_por_id[(int) $recaudacion['id']] = $recaudacion;
        }

        $miembros_junta = $usuario_repo->listarPorRol('junta');
        $junta_por_id = [];
        foreach ($miembros_junta as $miembro) {
            $junta_por_id[(int) $miembro['id']] = $miembro;
        }

        $tipo = $campo('tipo');
        $periodo = $campo('periodo');
        $monto_usd_raw = $campo('monto_usd');
        $tasa_raw = $campo('tasa');
        $fecha_pago = $campo('fecha_pago');
        $metodo = $campo('metodo');
        $referencia = $campo('referencia');
        $banco = $campo('banco');
        $recaudacion_id_raw = $campo('recaudacion_id');
        $recibido_por_raw = $campo('recibido_por');

        $errores = [];

        if (!in_array($tipo, ['ordinario', 'extraordinario'], true)) {
            $errores['tipo'] = 'Selecciona un tipo de pago válido.';
        }

        if ($tipo === 'extraordinario') {
            // Extras: el período se calcula en servidor (mes actual UTC); se ignora el form.
            $periodo = date('Y-m');
        } elseif ($periodo === '') {
            $errores['periodo'] = 'El período es obligatorio (formato AAAA-MM).';
        } elseif (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periodo)) {
            $errores['periodo'] = 'El período debe tener formato AAAA-MM.';
        }

        $monto_usd = 0.0;
        if ($monto_usd_raw === '') {
            $errores['monto_usd'] = 'El monto en USD es obligatorio.';
        } elseif (!is_numeric($monto_usd_raw) || (float) $monto_usd_raw <= 0) {
            $errores['monto_usd'] = 'El monto en USD debe ser mayor que 0.';
        } elseif ((float) $monto_usd_raw > 99999999.99) {
            $errores['monto_usd'] = 'El monto en USD excede el máximo permitido.';
        } else {
            $monto_usd = round((float) $monto_usd_raw, 2);
        }

        $tasa = 0.0;
        if ($tasa_raw === '') {
            $errores['tasa'] = 'La tasa de cambio es obligatoria.';
        } elseif (!is_numeric($tasa_raw) || (float) $tasa_raw <= 0) {
            $errores['tasa'] = 'La tasa de cambio debe ser mayor que 0.';
        } elseif ((float) $tasa_raw > 99999999.99) {
            $errores['tasa'] = 'La tasa de cambio excede el máximo permitido.';
        } else {
            $tasa = round((float) $tasa_raw, 2);
        }

        $monto_bs = ($monto_usd > 0 && $tasa > 0) ? round($monto_usd * $tasa, 2) : 0.0;
        if ($monto_bs > 9999999999.99) {
            $errores['tasa'] = 'El monto en Bs calculado excede el máximo permitido.';
        }

        if ($fecha_pago === '') {
            $errores['fecha_pago'] = 'La fecha de pago es obligatoria.';
        } else {
            $fecha_dt = DateTimeImmutable::createFromFormat('Y-m-d', $fecha_pago);
            if ($fecha_dt === false || $fecha_dt->format('Y-m-d') !== $fecha_pago) {
                $errores['fecha_pago'] = 'La fecha de pago no es válida.';
            } elseif ($fecha_pago > date('Y-m-d')) {
                $errores['fecha_pago'] = 'La fecha del pago no puede ser futura.';
            }
        }

        if (!in_array($metodo, ['transferencia', 'pago_movil', 'efectivo'], true)) {
            $errores['metodo'] = 'Selecciona un método de pago válido.';
        }

        $es_efectivo = ($metodo === 'efectivo');

        if (!$es_efectivo) {
            if ($referencia === '') {
                $errores['referencia'] = 'La referencia es obligatoria (últimos 4 dígitos).';
            } elseif (!preg_match('/^\d{4}$/', $referencia)) {
                $errores['referencia'] = 'La referencia debe ser exactamente 4 dígitos.';
            }

            $bancos = require __DIR__ . '/../config/bancos.php';
            if ($banco === '') {
                $errores['banco'] = 'El banco es obligatorio.';
            } elseif (!isset($bancos[$banco])) {
                $errores['banco'] = 'Selecciona un banco válido.';
            }
        }

        $recibido_por = null;
        if ($es_efectivo) {
            if (!ctype_digit($recibido_por_raw) || (int) $recibido_por_raw <= 0) {
                $errores['recibido_por'] = 'Selecciona quién recibió el pago en efectivo.';
            } elseif (!isset($junta_por_id[(int) $recibido_por_raw])) {
                $errores['recibido_por'] = 'El usuario que recibió el pago no es válido.';
            } else {
                $recibido_por = (int) $recibido_por_raw;
            }
        }

        $recaudacion_id = null;
        if ($tipo === 'extraordinario' && $recaudacion_id_raw !== '') {
            if (!ctype_digit($recaudacion_id_raw) || !isset($recaudaciones_por_id[(int) $recaudacion_id_raw])) {
                $errores['recaudacion_id'] = 'Selecciona una recaudación activa válida.';
            } else {
                $recaudacion_id = (int) $recaudacion_id_raw;
            }
        }

        // Monto fijo: ordinario = cuota vigente; extraordinario con recaudación = su monto.
        if ($tipo === 'ordinario' && !isset($errores['monto_usd'])) {
            $config = (new ConfiguracionRepository($pdo))->obtener();
            $cuota = $config !== null
                ? (float) $config['cuota_ordinaria_usd']
                : (float) CUOTA_ORDINARIA_USD;

            if (abs($monto_usd - $cuota) >= 0.01) {
                $errores['monto_usd'] = 'El monto debe coincidir con la cuota ordinaria ('
                    . number_format($cuota, 2) . ' USD).';
            }
        } elseif (
            $tipo === 'extraordinario'
            && $recaudacion_id !== null
            && !isset($errores['monto_usd'])
        ) {
            $monto_recaudacion = (float) $recaudaciones_por_id[$recaudacion_id]['monto_usd'];

            if (abs($monto_usd - $monto_recaudacion) >= 0.01) {
                $errores['monto_usd'] = 'El monto debe coincidir con la recaudación ('
                    . number_format($monto_recaudacion, 2) . ' USD).';
            }
        }

        // Concepto derivado en servidor (ordinario: cuota; extraordinario: recaudación o genérico).
        if ($tipo === 'ordinario') {
            $concepto = $periodo !== '' ? ('Cuota ordinaria ' . $periodo) : 'Cuota ordinaria';
        } elseif ($recaudacion_id !== null) {
            $concepto = (string) $recaudaciones_por_id[$recaudacion_id]['titulo'];
        } else {
            $concepto = $periodo !== '' ? ('Recaudación extraordinaria ' . $periodo) : 'Recaudación extraordinaria';
        }
        $concepto = substr($concepto, 0, 255);

        // Comprobante: obligatorio para transferencia/pago móvil; opcional para efectivo.
        $archivo_subido = isset($_FILES['comprobante'])
            && is_array($_FILES['comprobante'])
            && (int) ($_FILES['comprobante']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        if (!$es_efectivo && !$archivo_subido) {
            $errores['comprobante'] = 'Debes adjuntar el comprobante (JPG, PNG o PDF, máximo 5 MB).';
        }

        // Ordinario: no permitir si ya existe pago aprobado para (vivienda, período).
        if (
            $tipo === 'ordinario'
            && $periodo !== ''
            && !isset($errores['periodo'])
            && (new PagoRepository($pdo))->existeAprobadoOrdinario($vivienda_id, $periodo)
        ) {
            $errores['periodo'] = 'Ya existe un pago aprobado para esta vivienda y período.';
        }

        $comprobante_url = null;
        if ($errores === [] && $archivo_subido) {
            $resultado_upload = validarYGuardar($_FILES['comprobante'], 'comprobantes');
            if (!$resultado_upload['ok']) {
                $errores['comprobante'] = (string) ($resultado_upload['error'] ?? 'No se pudo guardar el comprobante.');
            } else {
                $comprobante_url = (string) $resultado_upload['ruta'];
            }
        }

        if ($errores !== []) {
            if ($comprobante_url !== null) {
                $this->eliminarArchivoSubido($comprobante_url);
            }
            flash_set('errores', $errores);
            old_set($_POST);
            header('Location: ?c=Pago&a=subirComprobante');
            exit;
        }

        $clave_unica = $tipo === 'ordinario' ? ('O-' . $vivienda_id . '-' . $periodo) : null;

        $datos = [
            'vivienda_id' => $vivienda_id,
            'recaudacion_id' => $recaudacion_id,
            'creado_por' => $usuario_id,
            'recibido_por' => $recibido_por,
            'tipo' => $tipo,
            'concepto' => $concepto,
            'periodo' => $periodo,
            'monto_usd' => number_format($monto_usd, 2, '.', ''),
            'tasa' => number_format($tasa, 2, '.', ''),
            'monto_bs' => number_format($monto_bs, 2, '.', ''),
            'fecha_pago' => $fecha_pago,
            'banco' => $es_efectivo ? null : $banco,
            'referencia' => $es_efectivo ? null : $referencia,
            'metodo' => $metodo,
            'estado' => 'pendiente',
            'comprobante_url' => $comprobante_url,
            'clave_unica' => $clave_unica,
        ];

        $pago_repo = new PagoRepository($pdo);
        $notificacion_repo = new NotificacionRepository($pdo);

        try {
            $pdo->beginTransaction();

            $pago_repo->crear($datos);

            $mensaje = 'Pago pendiente de validación para vivienda ' . $vivienda_codigo . ' (' . $periodo . ').';

            if ($es_efectivo && $recibido_por !== null) {
                $notificacion_repo->crear($recibido_por, 'pago_efectivo_asignado', $mensaje);
            } else {
                foreach ($miembros_junta as $miembro) {
                    $notificacion_repo->crear((int) $miembro['id'], 'pago_pendiente', $mensaje);
                }
            }

            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->eliminarArchivoSubido($comprobante_url);

            $codigo_sql = (string) $e->getCode();
            $info = $e->errorInfo ?? null;
            $codigo_mysql = is_array($info) ? (int) ($info[1] ?? 0) : 0;

            if ($codigo_sql === '23000' || $codigo_mysql === 1062) {
                flash_set('errores', ['periodo' => 'Ya tienes un pago pendiente o aprobado para este período.']);
                old_set($_POST);
                header('Location: ?c=Pago&a=subirComprobante');
                exit;
            }

            error_log('[PAGO] Error al subir comprobante: ' . $e->getMessage());
            flash_set('error', 'No se pudo registrar el pago. Intenta de nuevo.');
            header('Location: ?c=Pago&a=subirComprobante');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->eliminarArchivoSubido($comprobante_url);

            error_log('[PAGO] Error inesperado al subir comprobante: ' . $e->getMessage());
            flash_set('error', 'No se pudo registrar el pago. Intenta de nuevo.');
            header('Location: ?c=Pago&a=subirComprobante');
            exit;
        }

        old_clear();
        flash_set('exito', 'Comprobante subido correctamente. El pago queda pendiente de validación.');
        header('Location: ?c=Dashboard&a=index');
        exit;
    }

    /**
     * Detalle de un pago pendiente para la Junta Directiva.
     * Misma regla de visibilidad que la cola: efectivo solo si recibido_por = sesión.
     */
    public function verDetalle(): void
    {
        requerirSesion();
        requiereRol(['junta']);

        $id_raw = $_GET['pago_id'] ?? '';
        if (!is_string($id_raw) || !ctype_digit($id_raw) || (int) $id_raw <= 0) {
            render_error(404);
        }
        $id = (int) $id_raw;

        $pdo = db_connect();
        $pago_repo = new PagoRepository($pdo);
        $pago = $pago_repo->obtenerPorId($id);
        if ($pago === null) {
            render_error(404);
        }

        $usuario_id = (int) $_SESSION['usuario_id'];
        if ((string) ($pago['metodo'] ?? '') === 'efectivo') {
            $recibido_por = $pago['recibido_por'] !== null ? (int) $pago['recibido_por'] : 0;
            if ($recibido_por !== $usuario_id) {
                render_error(403);
            }
        }

        $errores = flash_get('errores', []);
        if (!is_array($errores)) {
            $errores = [];
        }
        $flash_error = flash_get('error');
        $flash_exito = flash_get('exito');

        require dirname(__DIR__) . '/views/junta/pago_detalle.php';
    }

    /**
     * Cola de pagos pendientes para la Junta Directiva.
     * Cada miembro ve todos los no-efectivo y solo los efectivo recibidos por él.
     */
    public function listarPendientes(): void
    {
        requerirSesion();
        requiereRol(['junta']);

        $pdo = db_connect();
        $pago_repo = new PagoRepository($pdo);
        $pagos = $pago_repo->listarPendientesPorRecibidoPor((int) $_SESSION['usuario_id']);

        $flash_error = flash_get('error');
        $flash_exito = flash_get('exito');

        require dirname(__DIR__) . '/views/junta/pagos_pendientes.php';
    }

    /**
     * Confirma un pago pendiente. Solo rol junta.
     * UPDATE condicional + notificación al usuario que subió, en transacción.
     */
    public function confirmar(): void
    {
        requerirSesion();
        requiereRol(['junta']);
        csrf_verify();

        $usuario_id = (int) $_SESSION['usuario_id'];

        $id_raw = $_POST['pago_id'] ?? $_POST['id'] ?? '';
        if (!is_string($id_raw) || !ctype_digit($id_raw) || (int) $id_raw <= 0) {
            render_error(404);
        }
        $id = (int) $id_raw;

        $pdo = db_connect();
        $pago_repo = new PagoRepository($pdo);
        $notificacion_repo = new NotificacionRepository($pdo);

        $pago = $pago_repo->obtenerPorId($id);
        if ($pago === null) {
            render_error(404);
        }

        // Pago en efectivo: solo quien lo recibió puede confirmarlo.
        if ((string) $pago['metodo'] === 'efectivo') {
            $recibido_por = $pago['recibido_por'] !== null ? (int) $pago['recibido_por'] : 0;
            if ($recibido_por !== $usuario_id) {
                render_error(403);
            }
        }

        $solvencia_codigo = 'EB-' . date('Y') . '-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
        $confirmado_en = date('Y-m-d H:i:s');

        try {
            $pdo->beginTransaction();

            $actualizados = $pago_repo->actualizarEstado($id, 'aprobado', [
                'confirmado_por' => $usuario_id,
                'confirmado_en' => $confirmado_en,
                'solvencia_codigo' => $solvencia_codigo,
            ]);

            if ($actualizados === 0) {
                $pdo->rollBack();
                flash_set('error', 'Este pago ya fue procesado por otro miembro de la Junta');
                header('Location: ?c=Pago&a=listarPendientes');
                exit;
            }

            $vivienda_codigo = (string) ($pago['vivienda_codigo'] ?? '');
            $periodo = (string) ($pago['periodo'] ?? '');
            $mensaje = 'Tu pago de la vivienda ' . $vivienda_codigo . ' (' . $periodo
                . ') fue confirmado. Solvencia: ' . $solvencia_codigo . '.';
            $notificacion_repo->crear((int) $pago['creado_por'], 'pago_confirmado', $mensaje);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('[PAGO] Error al confirmar pago #' . $id . ': ' . $e->getMessage());
            flash_set('error', 'No se pudo confirmar el pago. Intenta de nuevo.');
            header('Location: ?c=Pago&a=listarPendientes');
            exit;
        }

        flash_set('exito', 'Pago confirmado correctamente. Se generó la solvencia ' . $solvencia_codigo . '.');
        header('Location: ?c=Pago&a=listarPendientes');
        exit;
    }

    /**
     * Rechaza un pago pendiente con motivo obligatorio. Solo rol junta.
     * UPDATE condicional + notificación al usuario que subió, en transacción.
     */
    public function rechazar(): void
    {
        requerirSesion();
        requiereRol(['junta']);
        csrf_verify();

        $id_raw = $_POST['pago_id'] ?? $_POST['id'] ?? '';
        if (!is_string($id_raw) || !ctype_digit($id_raw) || (int) $id_raw <= 0) {
            render_error(404);
        }
        $id = (int) $id_raw;

        $pdo = db_connect();
        $pago_repo = new PagoRepository($pdo);
        $notificacion_repo = new NotificacionRepository($pdo);

        $pago = $pago_repo->obtenerPorId($id);
        if ($pago === null) {
            render_error(404);
        }

        // Misma regla de visibilidad que la cola: efectivo solo para recibido_por.
        if ((string) ($pago['metodo'] ?? '') === 'efectivo') {
            $recibido_por = $pago['recibido_por'] !== null ? (int) $pago['recibido_por'] : 0;
            if ($recibido_por !== (int) $_SESSION['usuario_id']) {
                render_error(403);
            }
        }

        $motivo_raw = $_POST['motivo_rechazo'] ?? '';
        $motivo_rechazo = is_string($motivo_raw) ? trim($motivo_raw) : '';

        if ($motivo_rechazo === '') {
            flash_set('errores', ['motivo_rechazo' => 'El motivo de rechazo es obligatorio.']);
            old_set(['motivo_rechazo' => is_string($motivo_raw) ? $motivo_raw : '']);
            header('Location: ?c=Pago&a=verDetalle&pago_id=' . $id);
            exit;
        }

        if (mb_strlen($motivo_rechazo, 'UTF-8') > 255) {
            flash_set('errores', ['motivo_rechazo' => 'El motivo de rechazo no puede exceder 255 caracteres.']);
            old_set(['motivo_rechazo' => is_string($motivo_raw) ? $motivo_raw : '']);
            header('Location: ?c=Pago&a=verDetalle&pago_id=' . $id);
            exit;
        }

        try {
            $pdo->beginTransaction();

            $actualizados = $pago_repo->actualizarEstado($id, 'rechazado', [
                'motivo_rechazo' => $motivo_rechazo,
                'clave_unica' => null,
            ]);

            if ($actualizados === 0) {
                $pdo->rollBack();
                flash_set('error', 'Este pago ya fue procesado');
                header('Location: ?c=Pago&a=listarPendientes');
                exit;
            }

            $vivienda_codigo = (string) ($pago['vivienda_codigo'] ?? '');
            $periodo = (string) ($pago['periodo'] ?? '');
            $motivo_notificacion = mb_substr($motivo_rechazo, 0, 140, 'UTF-8');
            $mensaje = 'Tu pago de la vivienda ' . $vivienda_codigo . ' (' . $periodo
                . ') fue rechazado. Motivo: ' . $motivo_notificacion;
            $notificacion_repo->crear((int) $pago['creado_por'], 'pago_rechazado', $mensaje);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('[PAGO] Error al rechazar pago #' . $id . ': ' . $e->getMessage());
            flash_set('error', 'No se pudo rechazar el pago. Intenta de nuevo.');
            header('Location: ?c=Pago&a=listarPendientes');
            exit;
        }

        flash_set('exito', 'Pago rechazado correctamente.');
        header('Location: ?c=Pago&a=listarPendientes');
        exit;
    }

    private function eliminarArchivoSubido(?string $ruta_relativa): void
    {
        if ($ruta_relativa === null || $ruta_relativa === '') {
            return;
        }

        if (!preg_match('#^(comprobantes|debe_haber)/[a-f0-9]{32}\.(jpg|jpeg|png|pdf)$#', $ruta_relativa)) {
            return;
        }

        $storage = defined('STORAGE_PATH') ? STORAGE_PATH : (dirname(__DIR__, 2) . '/storage');
        $ruta = $storage . '/' . $ruta_relativa;

        if (is_file($ruta)) {
            @unlink($ruta);
        }
    }
}
