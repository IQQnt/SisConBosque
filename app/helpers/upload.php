<?php
declare(strict_types=1);

/**
 * Valida y guarda un archivo subido en /storage/{subcarpeta}/.
 *
 * Reglas: MIME real (finfo), extensión permitida, tamaño <= 5 MB, nombre aleatorio.
 * No usa el nombre original del archivo.
 *
 * @param array<string, mixed> $file       Entrada de $_FILES.
 * @param string               $subcarpeta Subcarpeta dentro de STORAGE_PATH (whitelist).
 * @return array{ok:bool,ruta?:string,error?:string}
 */
function validarYGuardar(array $file, string $subcarpeta): array
{
    $subcarpetas_permitidas = ['comprobantes', 'debe_haber'];
    if (!in_array($subcarpeta, $subcarpetas_permitidas, true)) {
        return ['ok' => false, 'error' => 'Destino de archivo no permitido.'];
    }

    $error_upload = isset($file['error']) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
    if ($error_upload === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'Debes seleccionar un archivo.'];
    }
    if ($error_upload !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'No se pudo subir el archivo. Intenta de nuevo.'];
    }

    $tmp_name = $file['tmp_name'] ?? '';
    $size = isset($file['size']) ? (int) $file['size'] : 0;
    $nombre_original = isset($file['name']) ? (string) $file['name'] : '';

    if (!is_string($tmp_name) || $tmp_name === '' || !is_uploaded_file($tmp_name)) {
        return ['ok' => false, 'error' => 'Archivo subido inválido.'];
    }

    $max_bytes = 5 * 1024 * 1024;
    if ($size <= 0 || $size > $max_bytes) {
        return ['ok' => false, 'error' => 'El archivo debe pesar máximo 5 MB.'];
    }

    $extension = strtolower(pathinfo($nombre_original, PATHINFO_EXTENSION));
    $permitidos = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'pdf' => ['application/pdf'],
    ];

    if (!isset($permitidos[$extension])) {
        return ['ok' => false, 'error' => 'Formato no permitido. Usa JPG, PNG o PDF.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($finfo === false) {
        return ['ok' => false, 'error' => 'No se pudo validar el archivo.'];
    }

    $mime_real = finfo_file($finfo, $tmp_name);
    finfo_close($finfo);

    if (!is_string($mime_real) || !in_array($mime_real, $permitidos[$extension], true)) {
        return ['ok' => false, 'error' => 'El contenido del archivo no coincide con el formato permitido.'];
    }

    $storage_path = defined('STORAGE_PATH') ? STORAGE_PATH : (dirname(__DIR__, 2) . '/storage');
    $destino_dir = $storage_path . '/' . $subcarpeta;

    if (!is_dir($destino_dir) && !mkdir($destino_dir, 0755, true) && !is_dir($destino_dir)) {
        return ['ok' => false, 'error' => 'No se pudo preparar el directorio de almacenamiento.'];
    }

    try {
        $nombre_aleatorio = bin2hex(random_bytes(16)) . '.' . $extension;
    } catch (Throwable $e) {
        error_log('[UPLOAD] Error generando nombre aleatorio: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'No se pudo procesar el archivo.'];
    }

    $destino = $destino_dir . '/' . $nombre_aleatorio;

    if (!move_uploaded_file($tmp_name, $destino)) {
        return ['ok' => false, 'error' => 'No se pudo guardar el archivo.'];
    }

    @chmod($destino, 0640);

    return [
        'ok' => true,
        'ruta' => $subcarpeta . '/' . $nombre_aleatorio,
    ];
}
