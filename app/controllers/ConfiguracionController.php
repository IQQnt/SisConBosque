<?php
declare(strict_types=1);

/**
 * Controlador de configuración del sistema (rol admin).
 * TASK-059: index() y actualizar().
 */
class ConfiguracionController
{
    public function index(): void
    {
        requerirSesion();
        requiereRol(['admin']);

        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->actualizar();
            return;
        }

        $pdo = db_connect();
        $config_repo = new ConfiguracionRepository($pdo);
        $config = $config_repo->obtener();

        $cuota_actual = $config !== null
            ? (float) $config['cuota_ordinaria_usd']
            : (float) CUOTA_ORDINARIA_USD;
        $actualizado_en = $config !== null ? (string) ($config['actualizado_en'] ?? '') : '';

        $errores = flash_get('errores', []);
        if (!is_array($errores)) {
            $errores = [];
        }
        $flash_error = flash_get('error');
        $flash_exito = flash_get('exito');

        if ($errores === [] && empty($flash_error)) {
            old_clear();
        }

        require dirname(__DIR__) . '/views/admin/configuracion/index.php';
    }

    public function actualizar(): void
    {
        requerirSesion();
        requiereRol(['admin']);
        csrf_verify();

        $cuota_raw = trim((string) ($_POST['cuota_ordinaria_usd'] ?? ''));
        $errores = [];

        if ($cuota_raw === '') {
            $errores['cuota_ordinaria_usd'] = 'Ingresa el monto de la cuota ordinaria en USD.';
        } elseif (!is_numeric($cuota_raw)) {
            $errores['cuota_ordinaria_usd'] = 'La cuota ordinaria debe ser un valor numérico válido.';
        } else {
            $valor_num = (float) $cuota_raw;
            if (!is_finite($valor_num) || $valor_num <= 0) {
                $errores['cuota_ordinaria_usd'] = 'La cuota ordinaria debe ser mayor que 0.';
            } elseif ($valor_num > 99999999.99) {
                $errores['cuota_ordinaria_usd'] = 'El monto ingresado excede el límite permitido.';
            }
        }

        if ($errores !== []) {
            flash_set('errores', $errores);
            old_set($_POST);
            header('Location: ?c=Configuracion&a=index');
            exit;
        }

        $valor = round((float) $cuota_raw, 2);
        $pdo = db_connect();
        $config_repo = new ConfiguracionRepository($pdo);
        $config_repo->actualizar($valor, (int) $_SESSION['usuario_id']);

        old_clear();
        flash_set('exito', 'Cuota ordinaria actualizada correctamente.');
        header('Location: ?c=Configuracion&a=index');
        exit;
    }
}
