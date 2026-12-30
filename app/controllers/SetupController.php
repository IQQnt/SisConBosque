<?php
declare(strict_types=1);

/**
 * Controlador de configuración inicial (creación del primer administrador).
 * Solo accesible cuando no existe ningún usuario con rol='admin'.
 */
class SetupController
{
    public function index(): void
    {
        $pdo = db_connect();
        $usuario_repo = new UsuarioRepository($pdo);

        if ($usuario_repo->existeAdmin()) {
            render_error(403);
        }

        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->crear();
            return;
        }

        $flash_error = flash_get('error');
        $flash_exito = flash_get('exito');

        require dirname(__DIR__) . '/views/setup/index.php';
    }

    public function crear(): void
    {
        csrf_verify();

        $pdo = db_connect();
        $usuario_repo = new UsuarioRepository($pdo);

        if ($usuario_repo->existeAdmin()) {
            render_error(403);
        }

        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $cedula = trim((string) ($_POST['cedula'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        // Validación Forma A: mensaje genérico + redirect al form vacío.
        if ($nombre === '' || $cedula === '' || $email === '' || $password === '') {
            flash_set('error', 'Completa todos los campos obligatorios.');
            header('Location: ?c=Setup&a=index');
            exit;
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            flash_set('error', 'Ingresa un correo electrónico válido.');
            header('Location: ?c=Setup&a=index');
            exit;
        }

        if (strlen($password) < 8) {
            flash_set('error', 'La contraseña debe tener al menos 8 caracteres.');
            header('Location: ?c=Setup&a=index');
            exit;
        }

        $config_repo = new ConfiguracionRepository($pdo);

        try {
            $pdo->beginTransaction();

            $admin_id = $usuario_repo->crear([
                'rol' => 'admin',
                'activo' => 1,
                'nombre' => $nombre,
                'cedula' => $cedula,
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);

            $config_repo->crear([
                'id' => 1,
                'cuota_ordinaria_usd' => 8.00,
                'actualizado_por' => $admin_id,
            ]);

            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('[SETUP] Error al crear admin inicial: ' . $e->getMessage());

            if ($e->getCode() === '23000') {
                flash_set('error', 'No se pudo completar la configuración inicial con los datos ingresados.');
                header('Location: ?c=Setup&a=index');
                exit;
            }

            throw $e;
        }

        flash_set('exito', 'Administrador inicial creado. Ya puedes iniciar sesión.');
        header('Location: ?c=Auth&a=login');
        exit;
    }
}
