<?php
declare(strict_types=1);

/**
 * Controlador de gestión de accesos de inquilino sobre una vivienda.
 * TASK-019: crearInquilino()
 * TASK-020: revocar()
 */
class AccesoViviendaController
{
    /**
     * Crea un usuario inquilino con credenciales generadas y su acceso a la vivienda.
     * Idempotente vía request_id (UUID v4): si el INSERT choca con UNIQUE,
     * la operación ya fue ejecutada → redirect a éxito.
     */
    public function crearInquilino(): void
    {
        requerirSesion();
        csrf_verify();

        $usuario_id = (int) $_SESSION['usuario_id'];
        $rol = (string) ($_SESSION['rol'] ?? '');

        $vivienda_id_raw = $_POST['vivienda_id'] ?? '';
        if (!is_string($vivienda_id_raw) || !ctype_digit($vivienda_id_raw) || (int) $vivienda_id_raw <= 0) {
            render_error(404);
        }
        $vivienda_id = (int) $vivienda_id_raw;

        $pdo = db_connect();
        $vivienda_repo = new ViviendaRepository($pdo);
        $acceso_repo = new AccesoViviendaRepository($pdo);
        $usuario_repo = new UsuarioRepository($pdo);

        $vivienda = $vivienda_repo->obtenerPorId($vivienda_id);
        if ($vivienda === null) {
            render_error(404);
        }

        // Autorización: admin siempre; cualquier otro rol requiere acceso titular activo.
        if ($rol !== 'admin') {
            $acceso = $acceso_repo->obtenerActivo($usuario_id, $vivienda_id);
            if ($acceso === null || (string) $acceso['tipo'] !== 'titular') {
                render_error(403);
            }
        }

        $request_id = trim((string) ($_POST['_request_id'] ?? ''));
        if ($request_id === '') {
            flash_set('error', 'No se pudo procesar la solicitud. Intenta de nuevo.');
            header('Location: ?c=Vivienda&a=listar');
            exit;
        }

        // Generar credenciales: username único + contraseña aleatoria.
        $username = $this->generarUsernameUnico($usuario_repo);
        $password = $this->generarPasswordAleatoria();

        try {
            $pdo->beginTransaction();

            $nuevo_usuario_id = $usuario_repo->crear([
                'rol' => 'usuario',
                'username' => $username,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'activo' => 1,
            ]);

            $acceso_repo->crear([
                'usuario_id' => $nuevo_usuario_id,
                'vivienda_id' => $vivienda_id,
                'tipo' => 'inquilino',
                'activo' => 1,
                'creado_por' => $usuario_id,
                'request_id' => $request_id,
            ]);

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
                flash_set('exito', 'El acceso de inquilino ya fue procesado.');
                header('Location: ?c=Vivienda&a=listar');
                exit;
            }

            error_log('[ACCESO] Error al crear inquilino: ' . $e->getMessage());
            flash_set('error', 'No se pudo crear el acceso de inquilino.');
            header('Location: ?c=Vivienda&a=listar');
            exit;
        }

        // Credenciales visibles UNA SOLA vez, vía flash.
        flash_set('credenciales_inquilino', [
            'username' => $username,
            'password' => $password,
            'vivienda' => (string) $vivienda['codigo'],
        ]);
        flash_set('exito', 'Acceso de inquilino creado. Guarda las credenciales ahora: no se volverán a mostrar.');
        header('Location: ?c=Vivienda&a=listar');
        exit;
    }

    private function generarUsernameUnico(UsuarioRepository $usuario_repo): string
    {
        do {
            $username = 'inq_' . bin2hex(random_bytes(4));
        } while ($usuario_repo->existeUsername($username));

        return $username;
    }

    private function generarPasswordAleatoria(): string
    {
        // 12 chars alfanuméricos criptográficamente seguros.
        $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
        $max = strlen($alfabeto) - 1;
        $password = '';
        for ($i = 0; $i < 12; $i++) {
            $password .= $alfabeto[random_int(0, $max)];
        }

        return $password;
    }
}
