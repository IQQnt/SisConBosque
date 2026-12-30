<?php
declare(strict_types=1);

/**
 * Script CLI de carga masiva de propietarios y viviendas desde CSV.
 *
 * Uso:
 *   php scripts/carga_masiva.php <ruta_csv_entrada> [ruta_csv_codigos_salida]
 *
 * Columnas requeridas en el CSV de entrada:
 *   codigo_vivienda, cedula_propietario, nombre_propietario, email_propietario
 *
 * Por cada fila, en transacción:
 *   1. INSERT usuarios (rol='usuario', activo=0, password_hash=NULL, codigo_activacion_hash=SHA-256)
 *   2. INSERT viviendas (codigo, propietario_id, activa=1, creado_en=NOW())
 *   3. INSERT accesos_vivienda (usuario_id, vivienda_id, tipo='titular', activo=1, creado_por=<admin>)
 *
 * NO inserta en configuracion (lo hace SetupController / TASK-009).
 * Exporta un CSV aparte con cedula,codigo_activacion (texto plano) para la Junta.
 *
 * Excepción arquitectónica: SQL directo permitido en scripts CLI (/scripts/).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este script solo puede ejecutarse por línea de comandos (CLI).');
}

date_default_timezone_set('UTC');

$app_dir = dirname(__DIR__) . '/app';
require_once $app_dir . '/config/env.php';
require_once $app_dir . '/config/config.php';
require_once $app_dir . '/config/db.php';

if ($argc < 2) {
    fwrite(STDERR, "Uso: php scripts/carga_masiva.php <ruta_csv_entrada> [ruta_csv_codigos_salida]\n");
    exit(1);
}

$ruta_entrada = $argv[1];
$ruta_salida = $argv[2] ?? (STORAGE_PATH . '/codigos_activacion_' . date('Ymd_His') . '.csv');

if (!is_file($ruta_entrada) || !is_readable($ruta_entrada)) {
    fwrite(STDERR, "Error: no se puede leer el archivo CSV de entrada: {$ruta_entrada}\n");
    exit(1);
}

$dir_salida = dirname($ruta_salida);
if (!is_dir($dir_salida) && !mkdir($dir_salida, 0755, true) && !is_dir($dir_salida)) {
    fwrite(STDERR, "Error: no se pudo crear el directorio de salida: {$dir_salida}\n");
    exit(1);
}

$pdo = db_connect();

// Obtener el admin creado en el setup inicial.
$stmt_admin = $pdo->prepare("SELECT id FROM usuarios WHERE rol = 'admin' ORDER BY id ASC LIMIT 1");
$stmt_admin->execute();
$admin_id = $stmt_admin->fetchColumn();

if ($admin_id === false) {
    fwrite(STDERR, "Error: no existe ningún usuario con rol 'admin'. Ejecuta primero el setup inicial (?c=Setup&a=index).\n");
    exit(1);
}
$admin_id = (int) $admin_id;

$handle_in = fopen($ruta_entrada, 'rb');
if ($handle_in === false) {
    fwrite(STDERR, "Error: no se pudo abrir el archivo de entrada: {$ruta_entrada}\n");
    exit(1);
}

$cabecera = fgetcsv($handle_in);
if ($cabecera === false || $cabecera === [null]) {
    fclose($handle_in);
    fwrite(STDERR, "Error: el archivo CSV de entrada está vacío.\n");
    exit(1);
}

// Limpiar BOM UTF-8 si viene exportado desde Excel.
$cabecera[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $cabecera[0]) ?? (string) $cabecera[0];
$cabecera = array_map(static fn ($col): string => trim((string) $col), $cabecera);
$mapa_columnas = array_flip($cabecera);

$requeridas = ['codigo_vivienda', 'cedula_propietario', 'nombre_propietario', 'email_propietario'];
$faltantes = array_values(array_diff($requeridas, $cabecera));
if ($faltantes !== []) {
    fclose($handle_in);
    fwrite(STDERR, 'Error: faltan columnas requeridas en el CSV: ' . implode(', ', $faltantes) . "\n");
    exit(1);
}

$handle_out = fopen($ruta_salida, 'wb');
if ($handle_out === false) {
    fclose($handle_in);
    fwrite(STDERR, "Error: no se pudo crear el archivo CSV de códigos: {$ruta_salida}\n");
    exit(1);
}

fputcsv($handle_out, ['cedula', 'codigo_activacion']);

$stmt_usuario = $pdo->prepare(
    "INSERT INTO usuarios (
        rol,
        cedula,
        nombre,
        email,
        password_hash,
        activo,
        codigo_activacion_hash,
        notificaciones_activas,
        creado_en
    ) VALUES (
        'usuario',
        :cedula,
        :nombre,
        :email,
        NULL,
        0,
        :codigo_hash,
        1,
        NOW()
    )"
);

$stmt_vivienda = $pdo->prepare(
    'INSERT INTO viviendas (
        codigo,
        propietario_id,
        activa,
        creado_en
    ) VALUES (
        :codigo,
        :propietario_id,
        1,
        NOW()
    )'
);

$stmt_acceso = $pdo->prepare(
    "INSERT INTO accesos_vivienda (
        usuario_id,
        vivienda_id,
        tipo,
        activo,
        creado_por,
        creado_en
    ) VALUES (
        :usuario_id,
        :vivienda_id,
        'titular',
        1,
        :creado_por,
        NOW()
    )"
);

$linea = 1;
$procesadas = 0;

while (($fila = fgetcsv($handle_in)) !== false) {
    $linea++;

    // Ignorar líneas completamente vacías.
    if ($fila === [null] || count(array_filter($fila, static fn ($v): bool => trim((string) $v) !== '')) === 0) {
        continue;
    }

    $codigo_vivienda = trim((string) ($fila[$mapa_columnas['codigo_vivienda']] ?? ''));
    $cedula = trim((string) ($fila[$mapa_columnas['cedula_propietario']] ?? ''));
    $nombre = trim((string) ($fila[$mapa_columnas['nombre_propietario']] ?? ''));
    $email = trim((string) ($fila[$mapa_columnas['email_propietario']] ?? ''));

    $errores_fila = [];
    if ($codigo_vivienda === '') {
        $errores_fila[] = 'codigo_vivienda vacío';
    } elseif (strlen($codigo_vivienda) > 20) {
        $errores_fila[] = 'codigo_vivienda excede 20 caracteres';
    }

    if ($cedula === '') {
        $errores_fila[] = 'cedula_propietario vacía';
    } elseif (strlen($cedula) > 20) {
        $errores_fila[] = 'cedula_propietario excede 20 caracteres';
    }

    if ($nombre === '') {
        $errores_fila[] = 'nombre_propietario vacío';
    } elseif (strlen($nombre) > 100) {
        $errores_fila[] = 'nombre_propietario excede 100 caracteres';
    }

    if ($email === '') {
        $errores_fila[] = 'email_propietario vacío';
    } elseif (strlen($email) > 100) {
        $errores_fila[] = 'email_propietario excede 100 caracteres';
    } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errores_fila[] = "email_propietario inválido ({$email})";
    }

    if ($errores_fila !== []) {
        fwrite(STDERR, "Error en línea {$linea}: " . implode('; ', $errores_fila) . ". Abortando.\n");
        if ($procesadas > 0) {
            fwrite(STDERR, "Nota: {$procesadas} fila(s) previa(s) fueron confirmadas. Códigos exportados en: {$ruta_salida}\n");
        }
        fclose($handle_in);
        fclose($handle_out);
        exit(1);
    }

    $codigo_activacion = strtoupper(bin2hex(random_bytes(4)));
    $codigo_hash = hash('sha256', $codigo_activacion);

    try {
        $pdo->beginTransaction();

        $stmt_usuario->execute([
            ':cedula' => $cedula,
            ':nombre' => $nombre,
            ':email' => $email,
            ':codigo_hash' => $codigo_hash,
        ]);
        $usuario_id = (int) $pdo->lastInsertId();

        $stmt_vivienda->execute([
            ':codigo' => $codigo_vivienda,
            ':propietario_id' => $usuario_id,
        ]);
        $vivienda_id = (int) $pdo->lastInsertId();

        $stmt_acceso->execute([
            ':usuario_id' => $usuario_id,
            ':vivienda_id' => $vivienda_id,
            ':creado_por' => $admin_id,
        ]);

        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        fwrite(
            STDERR,
            "Error de BD en línea {$linea} (vivienda={$codigo_vivienda}, cedula={$cedula}): "
            . $e->getMessage() . ". Abortando.\n"
        );
        if ($procesadas > 0) {
            fwrite(STDERR, "Nota: {$procesadas} fila(s) previa(s) fueron confirmadas. Códigos exportados en: {$ruta_salida}\n");
        }
        fclose($handle_in);
        fclose($handle_out);
        exit(1);
    }

    fputcsv($handle_out, [$cedula, $codigo_activacion]);
    $procesadas++;
}

fclose($handle_in);
fclose($handle_out);

fwrite(STDOUT, "Carga masiva completada: {$procesadas} fila(s) insertada(s).\n");
fwrite(STDOUT, "CSV de códigos de activación generado en: {$ruta_salida}\n");
exit(0);
