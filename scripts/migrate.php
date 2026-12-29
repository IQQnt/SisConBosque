<?php
/**
 * Script CLI para aplicar migraciones SQL.
 * Uso: php scripts/migrate.php
 * 
 * Excepción: SQL directo permitido en scripts CLI (aplica sql/migrations/*.sql).
 */

declare(strict_types=1);

// Cargar configuración desde .env
$dotenv_path = __DIR__ . '/../app/config/.env';
if (!file_exists($dotenv_path)) {
    fwrite(STDERR, "ERROR: No se encontró {$dotenv_path}\n");
    exit(1);
}

$env = parse_ini_file($dotenv_path);
if ($env === false) {
    fwrite(STDERR, "ERROR: No se pudo parsear .env\n");
    exit(1);
}

$host = $env['DB_HOST'] ?? '127.0.0.1';
$port = $env['DB_PORT'] ?? '3306';
$dbname = $env['DB_NAME'] ?? 'elbosque';
$user = $env['DB_USER'] ?? 'root';
$pass = $env['DB_PASS'] ?? '';

try {
    $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '+00:00'");
} catch (PDOException $e) {
    fwrite(STDERR, "ERROR BD: " . $e->getMessage() . "\n");
    exit(1);
}

// Obtener migraciones ya aplicadas (la tabla puede no existir en arranque limpio)
$aplicadas = [];
$stmt_check = $pdo->query("SHOW TABLES LIKE 'migraciones_aplicadas'");
if ($stmt_check->fetch()) {
    $stmt = $pdo->query("SELECT nombre FROM migraciones_aplicadas");
    while ($row = $stmt->fetch()) {
        $aplicadas[] = $row['nombre'];
    }
}

// Listar archivos de migración en sql/migrations/
$migrations_dir = __DIR__ . '/../sql/migrations';
if (!is_dir($migrations_dir)) {
    fwrite(STDERR, "ERROR: No existe el directorio {$migrations_dir}\n");
    exit(1);
}

$files = glob($migrations_dir . '/*.sql');
if ($files === false || $files === []) {
    echo "No hay archivos de migración en {$migrations_dir}\n";
    exit(0);
}

// Ordenar numéricamente por el prefijo (001_, 002_, etc.)
usort($files, function ($a, $b) {
    $an = (int) basename($a);
    $bn = (int) basename($b);
    return $an <=> $bn;
});

$aplicadas_count = 0;

foreach ($files as $file) {
    $nombre = basename($file);

    if (in_array($nombre, $aplicadas, true)) {
        echo "Ya aplicada: {$nombre}\n";
        continue;
    }

    echo "Aplicando: {$nombre} ... ";

    $sql = file_get_contents($file);
    if ($sql === false) {
        echo "ERROR al leer archivo\n";
        exit(1);
    }

    try {
        $pdo->beginTransaction();
        $pdo->exec($sql);
        $stmt = $pdo->prepare('INSERT INTO migraciones_aplicadas (nombre, aplicada_en) VALUES (:nombre, NOW())');
        $stmt->execute([':nombre' => $nombre]);
        if ($pdo->inTransaction()) {
            $pdo->commit();
        }
        echo "OK\n";
        $aplicadas_count++;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo "ERROR: " . $e->getMessage() . "\n";
        exit(1);
    }
}

echo "Migraciones aplicadas en esta ejecución: {$aplicadas_count}\n";
