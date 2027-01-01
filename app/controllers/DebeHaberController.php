<?php
declare(strict_types=1);

/**
 * Controlador del Debe-Haber mensual (transparencia).
 * TASK-044: subir() (form + POST, Forma B, upsert atómico).
 * TASK-045: ver() (consulta del documento por período para cualquier rol).
 */
class DebeHaberController
{
    /**
     * Formulario y procesamiento de subida de Debe-Haber.
     * Solo rol junta.
     */
    public function subir(): void
    {
        requerirSesion();
        requiereRol(['junta']);

        $pdo = db_connect();
        $debe_haber_repo = new DebeHaberRepository($pdo);
        $usuario_id = (int) $_SESSION['usuario_id'];

        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->procesarSubida($pdo, $debe_haber_repo, $usuario_id);
            return;
        }

        $errores = flash_get('errores', []);
        if (!is_array($errores)) {
            $errores = [];
        }
        $flash_error = flash_get('error');
        $flash_exito = flash_get('exito');

        require dirname(__DIR__) . '/views/junta/subir_debe_haber.php';
    }

    /**
     * Vista de transparencia: documento Debe-Haber del período seleccionado.
     * Disponible para todos los usuarios autenticados.
     */
    public function ver(): void
    {
        requerirSesion();

        $pdo = db_connect();
        $debe_haber_repo = new DebeHaberRepository($pdo);

        $periodos = $debe_haber_repo->listarTodos();

        $periodo_seleccionado = null;
        if (isset($_GET['periodo']) && $_GET['periodo'] !== '') {
            $periodo_raw = $_GET['periodo'];
            if (!is_string($periodo_raw)
                || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periodo_raw)
            ) {
                render_error(404);
            }
            $periodo_seleccionado = $periodo_raw;
        } elseif (!empty($periodos)) {
            $periodo_seleccionado = (string) $periodos[0]['periodo'];
        }

        $debe_haber = null;
        if ($periodo_seleccionado !== null) {
            $debe_haber = $debe_haber_repo->obtenerPorPeriodo($periodo_seleccionado);
        }

        $flash_error = flash_get('error');
        $flash_exito = flash_get('exito');

        require dirname(__DIR__) . '/views/usuario/transparencia.php';
    }

    private function procesarSubida(
        PDO $pdo,
        DebeHaberRepository $debe_haber_repo,
        int $usuario_id
    ): void {
        csrf_verify();

        $periodo_raw = $_POST['periodo'] ?? '';
        $periodo = is_string($periodo_raw) ? trim($periodo_raw) : '';

        $errores = [];

        if ($periodo === '') {
            $errores['periodo'] = 'El período es obligatorio (formato AAAA-MM).';
        } elseif (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periodo)) {
            $errores['periodo'] = 'El período debe tener formato AAAA-MM.';
        }

        // Archivo: validación y guardado con upload.php (subcarpeta debe_haber).
        $archivo_presente = isset($_FILES['archivo'])
            && is_array($_FILES['archivo'])
            && (int) ($_FILES['archivo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        $ruta_guardada = null;
        $tipo = null;

        if (!$archivo_presente) {
            $errores['archivo'] = 'Debes adjuntar el documento del Debe-Haber (JPG, PNG o PDF, máximo 5 MB).';
        } elseif ($errores === []) {
            $resultado = validarYGuardar($_FILES['archivo'], 'debe_haber');
            if (!$resultado['ok']) {
                $errores['archivo'] = (string) ($resultado['error'] ?? 'No se pudo guardar el archivo.');
            } else {
                $ruta_guardada = (string) $resultado['ruta'];
                $tipo = $this->determinarTipoPorMime($ruta_guardada);
                if ($tipo === null) {
                    $this->eliminarArchivo($ruta_guardada);
                    $ruta_guardada = null;
                    $errores['archivo'] = 'No se pudo determinar el formato real del archivo.';
                }
            }
        }

        if ($errores !== []) {
            if ($ruta_guardada !== null) {
                $this->eliminarArchivo($ruta_guardada);
            }
            old_set(['periodo' => $periodo]);
            flash_set('errores', $errores);
            header('Location: ?c=DebeHaber&a=subir');
            exit;
        }

        $anterior = $debe_haber_repo->obtenerPorPeriodo($periodo);

        try {
            $debe_haber_repo->upsert([
                'periodo' => $periodo,
                'archivo_url' => $ruta_guardada,
                'tipo' => $tipo,
                'subido_por' => $usuario_id,
                'subido_en' => date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $e) {
            if ($ruta_guardada !== null) {
                $this->eliminarArchivo($ruta_guardada);
            }

            error_log('[DEBE_HABER] Error al subir Debe-Haber ' . $periodo . ': ' . $e->getMessage());
            old_set(['periodo' => $periodo]);
            flash_set('error', 'No se pudo publicar el Debe-Haber. Intenta de nuevo.');
            header('Location: ?c=DebeHaber&a=subir');
            exit;
        }

        // Re-subida: si había un archivo anterior distinto, eliminar el obsoleto
        // solo después de que el upsert se completó correctamente.
        if (
            $anterior !== null
            && (string) ($anterior['archivo_url'] ?? '') !== ''
            && (string) $anterior['archivo_url'] !== $ruta_guardada
        ) {
            $this->eliminarArchivo((string) $anterior['archivo_url']);
        }

        old_clear();
        flash_set('exito', 'Debe-Haber del período ' . $periodo . ' publicado correctamente.');
        header('Location: ?c=DebeHaber&a=subir');
        exit;
    }

    /**
     * Determina 'imagen' o 'pdf' según el MIME real del archivo guardado.
     */
    private function determinarTipoPorMime(string $ruta_relativa): ?string
    {
        $storage = defined('STORAGE_PATH') ? STORAGE_PATH : (dirname(__DIR__, 2) . '/storage');
        $ruta = $storage . '/' . $ruta_relativa;

        if (!is_file($ruta)) {
            return null;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            return null;
        }
        $mime = finfo_file($finfo, $ruta);
        finfo_close($finfo);

        if (!is_string($mime)) {
            return null;
        }

        return match ($mime) {
            'application/pdf' => 'pdf',
            'image/jpeg', 'image/png' => 'imagen',
            default => null,
        };
    }

    private function eliminarArchivo(?string $ruta_relativa): void
    {
        if ($ruta_relativa === null || $ruta_relativa === '') {
            return;
        }

        if (!preg_match('#^debe_haber/[a-f0-9]{32}\.(jpg|jpeg|png|pdf)$#', $ruta_relativa)) {
            return;
        }

        $storage = defined('STORAGE_PATH') ? STORAGE_PATH : (dirname(__DIR__, 2) . '/storage');
        $ruta = $storage . '/' . $ruta_relativa;

        if (is_file($ruta)) {
            @unlink($ruta);
        }
    }
}