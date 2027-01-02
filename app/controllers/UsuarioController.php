<?php
declare(strict_types=1);

/**
 * Controlador de gestión de usuarios (rol admin).
 */
class UsuarioController
{
    private const ROLES_VALIDOS = ['admin', 'junta', 'usuario'];

    public function listar(): void
    {
        requerirSesion();
        requiereRol(['admin']);

        $por_pagina = 20;
        $pagina = isset($_GET['p']) && is_numeric($_GET['p']) ? (int) $_GET['p'] : 1;
        $pagina = max(1, $pagina);

        $rol_raw = trim((string) ($_GET['rol'] ?? ''));
        $rol_filtro = in_array($rol_raw, self::ROLES_VALIDOS, true) ? $rol_raw : null;

        $pdo = db_connect();
        $usuario_repo = new UsuarioRepository($pdo);

        $total = $usuario_repo->contar($rol_filtro);
        $total_paginas = max(1, (int) ceil($total / $por_pagina));
        if ($pagina > $total_paginas) {
            $pagina = $total_paginas;
        }

        $offset = ($pagina - 1) * $por_pagina;
        $usuarios = $usuario_repo->listar($por_pagina, $offset, $rol_filtro);

        $flash_error = flash_get('error');
        $flash_exito = flash_get('exito');
        $credenciales = flash_get('credenciales_usuario');
        if (!is_array($credenciales)) {
            $credenciales = null;
        }

        require dirname(__DIR__) . '/views/admin/usuarios/index.php';
    }

    public function crear(): void
    {
        requerirSesion();
        requiereRol(['admin']);

        $pdo = db_connect();
        $usuario_repo = new UsuarioRepository($pdo);

        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->procesarCrear($usuario_repo);
            return;
        }

        $errores = flash_get('errores', []);
        if (!is_array($errores)) {
            $errores = [];
        }
        $flash_error = flash_get('error');
        if ($errores === [] && empty($flash_error)) {
            old_clear();
        }
        $usuario = null;
        $titulo = 'Crear usuario';
        $accion_url = '?c=Usuario&a=crear';
        $boton_texto = 'Crear usuario';

        require dirname(__DIR__) . '/views/admin/usuarios/form.php';
    }

    public function editar(): void
    {
        requerirSesion();
        requiereRol(['admin']);

        $id_raw = $_GET['id'] ?? '';
        if (!is_string($id_raw) || !ctype_digit($id_raw) || (int) $id_raw <= 0) {
            render_error(404);
        }
        $id = (int) $id_raw;

        $pdo = db_connect();
        $usuario_repo = new UsuarioRepository($pdo);

        $usuario = $usuario_repo->obtenerPorId($id);
        if ($usuario === null) {
            render_error(404);
        }

        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->procesarEditar($id, $usuario_repo);
            return;
        }

        $errores = flash_get('errores', []);
        if (!is_array($errores)) {
            $errores = [];
        }
        $flash_error = flash_get('error');
        if ($errores === [] && empty($flash_error)) {
            old_clear();
        }

        $titulo = 'Editar usuario';
        $accion_url = '?c=Usuario&a=editar&id=' . $id;
        $boton_texto = 'Guardar cambios';

        require dirname(__DIR__) . '/views/admin/usuarios/form.php';
    }

    public function desactivar(): void
    {
        requerirSesion();
        requiereRol(['admin']);
        csrf_verify();

        $id_raw = $_POST['id'] ?? '';
        if (!is_string($id_raw) || !ctype_digit($id_raw) || (int) $id_raw <= 0) {
            render_error(404);
        }
        $id = (int) $id_raw;

        $pdo = db_connect();
        $usuario_repo = new UsuarioRepository($pdo);

        $usuario = $usuario_repo->obtenerPorId($id);
        if ($usuario === null) {
            render_error(404);
        }

        if ($id === (int) ($_SESSION['usuario_id'] ?? 0)) {
            flash_set('error', 'No puedes desactivar tu propia cuenta.');
            header('Location: ?c=Usuario&a=editar&id=' . $id);
            exit;
        }

        if ((int) ($usuario['activo'] ?? 0) === 0) {
            flash_set('exito', 'El usuario ya estaba desactivado.');
            header('Location: ?c=Usuario&a=listar');
            exit;
        }

        $usuario_repo->desactivar($id);

        flash_set('exito', 'Usuario desactivado correctamente.');
        header('Location: ?c=Usuario&a=listar');
        exit;
    }

    public function resetPassword(): void
    {
        requerirSesion();
        requiereRol(['admin']);

        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $id_get = $_GET['id'] ?? '';
            if (is_string($id_get) && ctype_digit($id_get) && (int) $id_get > 0) {
                header('Location: ?c=Usuario&a=editar&id=' . (int) $id_get);
                exit;
            }
            header('Location: ?c=Usuario&a=listar');
            exit;
        }

        csrf_verify();

        $id_raw = $_POST['id'] ?? '';
        if (!is_string($id_raw) || !ctype_digit($id_raw) || (int) $id_raw <= 0) {
            render_error(404);
        }
        $id = (int) $id_raw;

        $pdo = db_connect();
        $usuario_repo = new UsuarioRepository($pdo);

        $usuario = $usuario_repo->obtenerPorId($id);
        if ($usuario === null) {
            render_error(404);
        }

        if ($id === (int) ($_SESSION['usuario_id'] ?? 0)) {
            flash_set('error', 'No puedes resetear tu propia contraseña desde aquí.');
            header('Location: ?c=Usuario&a=editar&id=' . $id);
            exit;
        }

        $password_temporal = $usuario_repo->generarPasswordTemporal($id);
        if ($password_temporal === null) {
            flash_set('error', 'No se pudo generar la contraseña temporal.');
            header('Location: ?c=Usuario&a=editar&id=' . $id);
            exit;
        }

        $username = trim((string) ($usuario['username'] ?? ''));
        $cedula = trim((string) ($usuario['cedula'] ?? ''));
        $email = trim((string) ($usuario['email'] ?? ''));
        $identificador = $username !== ''
            ? $username
            : ($cedula !== '' ? $cedula : ($email !== '' ? $email : 'ID #' . $id));
        $nombre = trim((string) ($usuario['nombre'] ?? ''));

        flash_set('credenciales_usuario', [
            'identificador' => $identificador,
            'password' => $password_temporal,
            'generada' => true,
            'nombre' => $nombre !== '' ? $nombre : $identificador,
        ]);
        flash_set('exito', 'Contraseña temporal generada. Guárdala ahora: no se volverá a mostrar.');
        header('Location: ?c=Usuario&a=listar');
        exit;
    }

    private function procesarCrear(UsuarioRepository $usuario_repo): void
    {
        csrf_verify();

        $datos = $this->extraerCamposPerfil($_POST);
        $password = (string) ($_POST['password'] ?? '');

        $errores = $this->validarCamposPerfil($datos, $usuario_repo);

        if ($password !== '' && strlen($password) < 8) {
            $errores['password'] = 'La contraseña debe tener al menos 8 caracteres.';
        }

        if ($errores !== []) {
            $old_data = $_POST;
            unset($old_data['password']);
            flash_set('errores', $errores);
            old_set($old_data);
            header('Location: ?c=Usuario&a=crear');
            exit;
        }

        $password_generada = $password === '';
        $password_plano = $password_generada ? $this->generarPasswordAleatoria() : $password;

        try {
            $usuario_repo->crear([
                'username' => $datos['username'] !== '' ? $datos['username'] : null,
                'password_hash' => password_hash($password_plano, PASSWORD_DEFAULT),
                'codigo_activacion_hash' => null,
                'rol' => $datos['rol'],
                'activo' => 1,
                'nombre' => $datos['nombre'] !== '' ? $datos['nombre'] : null,
                'cedula' => $datos['cedula'] !== '' ? $datos['cedula'] : null,
                'email' => $datos['email'] !== '' ? $datos['email'] : null,
                'telefono' => $datos['telefono'] !== '' ? $datos['telefono'] : null,
            ]);
        } catch (PDOException $e) {
            $this->manejarErrorDuplicado($e, '?c=Usuario&a=crear', 'No se pudo crear el usuario. Intenta de nuevo.');
        }

        old_clear();

        $identificador = $datos['username'] !== ''
            ? $datos['username']
            : ($datos['cedula'] !== '' ? $datos['cedula'] : $datos['email']);
        flash_set('credenciales_usuario', [
            'identificador' => $identificador,
            'password' => $password_plano,
            'generada' => $password_generada,
            'nombre' => $datos['nombre'] !== '' ? $datos['nombre'] : $identificador,
        ]);
        flash_set('exito', 'Usuario creado correctamente. Guarda la contraseña ahora: no se volverá a mostrar.');
        header('Location: ?c=Usuario&a=listar');
        exit;
    }

    private function procesarEditar(int $id, UsuarioRepository $usuario_repo): void
    {
        csrf_verify();

        $datos = $this->extraerCamposPerfil($_POST);
        $errores = $this->validarCamposPerfil($datos, $usuario_repo, $id);

        if ($errores !== []) {
            flash_set('errores', $errores);
            old_set($_POST);
            header('Location: ?c=Usuario&a=editar&id=' . $id);
            exit;
        }

        try {
            $actualizado = $usuario_repo->actualizar($id, [
                'rol' => $datos['rol'],
                'nombre' => $datos['nombre'] !== '' ? $datos['nombre'] : null,
                'username' => $datos['username'] !== '' ? $datos['username'] : null,
                'cedula' => $datos['cedula'] !== '' ? $datos['cedula'] : null,
                'email' => $datos['email'] !== '' ? $datos['email'] : null,
                'telefono' => $datos['telefono'] !== '' ? $datos['telefono'] : null,
            ]);
        } catch (PDOException $e) {
            $this->manejarErrorDuplicado(
                $e,
                '?c=Usuario&a=editar&id=' . $id,
                'No se pudo actualizar el usuario. Intenta de nuevo.'
            );
        }

        if (!$actualizado) {
            render_error(404);
        }

        old_clear();
        flash_set('exito', 'Usuario actualizado correctamente.');
        header('Location: ?c=Usuario&a=listar');
        exit;
    }

    /**
     * @param array<string, mixed> $post
     * @return array<string, string>
     */
    private function extraerCamposPerfil(array $post): array
    {
        return [
            'rol' => trim((string) ($post['rol'] ?? '')),
            'username' => trim((string) ($post['username'] ?? '')),
            'cedula' => trim((string) ($post['cedula'] ?? '')),
            'email' => trim((string) ($post['email'] ?? '')),
            'nombre' => trim((string) ($post['nombre'] ?? '')),
            'telefono' => trim((string) ($post['telefono'] ?? '')),
        ];
    }

    /**
     * @param array<string, string> $datos
     * @return array<string, string>
     */
    private function validarCamposPerfil(
        array $datos,
        UsuarioRepository $usuario_repo,
        ?int $excluir_id = null
    ): array {
        $errores = [];

        if (!in_array($datos['rol'], self::ROLES_VALIDOS, true)) {
            $errores['rol'] = 'Selecciona un rol válido.';
        }

        if ($datos['nombre'] !== '' && mb_strlen($datos['nombre']) > 100) {
            $errores['nombre'] = 'El nombre no puede exceder 100 caracteres.';
        }

        if ($datos['username'] === '' && $datos['cedula'] === '' && $datos['email'] === '') {
            $mensaje_identificador = 'Ingresa al menos un usuario, cédula o correo electrónico.';
            $errores['username'] = $mensaje_identificador;
            $errores['cedula'] = $mensaje_identificador;
            $errores['email'] = $mensaje_identificador;
        } else {
            if ($datos['username'] !== '') {
                if (mb_strlen($datos['username']) > 50) {
                    $errores['username'] = 'El usuario no puede exceder 50 caracteres.';
                } elseif (preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $datos['username']) !== 1) {
                    $errores['username'] = 'El usuario debe tener entre 3 y 50 caracteres (letras, números, ".", "_" o "-").';
                } elseif ($usuario_repo->existeUsername($datos['username'], $excluir_id)) {
                    $errores['username'] = 'Ya existe un usuario con ese nombre de usuario.';
                }
            }

            if ($datos['cedula'] !== '') {
                if (mb_strlen($datos['cedula']) > 20) {
                    $errores['cedula'] = 'La cédula no puede exceder 20 caracteres.';
                } elseif (preg_match('/^[A-Za-z0-9-]{4,20}$/', $datos['cedula']) !== 1) {
                    $errores['cedula'] = 'Ingresa una cédula válida (solo letras, números y guiones).';
                } elseif ($usuario_repo->existeCedula($datos['cedula'], $excluir_id)) {
                    $errores['cedula'] = 'Ya existe un usuario registrado con esa cédula.';
                }
            }

            if ($datos['email'] !== '') {
                if (mb_strlen($datos['email']) > 100) {
                    $errores['email'] = 'El correo electrónico no puede exceder 100 caracteres.';
                } elseif (filter_var($datos['email'], FILTER_VALIDATE_EMAIL) === false) {
                    $errores['email'] = 'Ingresa un correo electrónico válido.';
                } elseif ($usuario_repo->existeEmail($datos['email'], $excluir_id)) {
                    $errores['email'] = 'Ya existe un usuario registrado con ese correo electrónico.';
                }
            }
        }

        if ($datos['telefono'] !== '') {
            if (mb_strlen($datos['telefono']) > 20) {
                $errores['telefono'] = 'El teléfono no puede exceder 20 caracteres.';
            } elseif (preg_match('/^[0-9+\-\s()]{7,20}$/', $datos['telefono']) !== 1) {
                $errores['telefono'] = 'Ingresa un teléfono válido.';
            }
        }

        return $errores;
    }

    private function manejarErrorDuplicado(PDOException $e, string $redirect, string $mensaje_generico): never
    {
        error_log('[USUARIO] Error de persistencia: ' . $e->getMessage());

        $codigo_sql = (string) $e->getCode();
        $info = $e->errorInfo ?? null;
        $codigo_mysql = is_array($info) ? (int) ($info[1] ?? 0) : 0;

        if ($codigo_sql === '23000' || $codigo_mysql === 1062) {
            flash_set('error', 'Ya existe un usuario con el mismo nombre de usuario, cédula o correo.');
        } else {
            flash_set('error', $mensaje_generico);
        }

        $old_data = $_POST;
        unset($old_data['password']);
        old_set($old_data);
        header('Location: ' . $redirect);
        exit;
    }

    private function generarPasswordAleatoria(): string
    {
        $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
        $max = strlen($alfabeto) - 1;
        $password = '';
        for ($i = 0; $i < 12; $i++) {
            $password .= $alfabeto[random_int(0, $max)];
        }

        return $password;
    }
}
