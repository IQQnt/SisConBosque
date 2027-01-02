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
        $usuario = null;
        $titulo = 'Crear usuario';
        $accion_url = '?c=Usuario&a=crear';
        $boton_texto = 'Crear usuario';

        require dirname(__DIR__) . '/views/admin/usuarios/form.php';
    }

    private function procesarCrear(UsuarioRepository $usuario_repo): void
    {
        csrf_verify();

        $rol = trim((string) ($_POST['rol'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $cedula = trim((string) ($_POST['cedula'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $telefono = trim((string) ($_POST['telefono'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $errores = [];

        if (!in_array($rol, self::ROLES_VALIDOS, true)) {
            $errores['rol'] = 'Selecciona un rol válido.';
        }

        if ($nombre !== '' && mb_strlen($nombre) > 100) {
            $errores['nombre'] = 'El nombre no puede exceder 100 caracteres.';
        }

        if ($username === '' && $cedula === '' && $email === '') {
            $mensaje_identificador = 'Ingresa al menos un usuario, cédula o correo electrónico.';
            $errores['username'] = $mensaje_identificador;
            $errores['cedula'] = $mensaje_identificador;
            $errores['email'] = $mensaje_identificador;
        } else {
            if ($username !== '') {
                if (mb_strlen($username) > 50) {
                    $errores['username'] = 'El usuario no puede exceder 50 caracteres.';
                } elseif (preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username) !== 1) {
                    $errores['username'] = 'El usuario debe tener entre 3 y 50 caracteres (letras, números, ".", "_" o "-").';
                } elseif ($usuario_repo->existeUsername($username)) {
                    $errores['username'] = 'Ya existe un usuario con ese nombre de usuario.';
                }
            }

            if ($cedula !== '') {
                if (mb_strlen($cedula) > 20) {
                    $errores['cedula'] = 'La cédula no puede exceder 20 caracteres.';
                } elseif (preg_match('/^[A-Za-z0-9-]{4,20}$/', $cedula) !== 1) {
                    $errores['cedula'] = 'Ingresa una cédula válida (solo letras, números y guiones).';
                } elseif ($usuario_repo->existeCedula($cedula)) {
                    $errores['cedula'] = 'Ya existe un usuario registrado con esa cédula.';
                }
            }

            if ($email !== '') {
                if (mb_strlen($email) > 100) {
                    $errores['email'] = 'El correo electrónico no puede exceder 100 caracteres.';
                } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                    $errores['email'] = 'Ingresa un correo electrónico válido.';
                } elseif ($usuario_repo->existeEmail($email)) {
                    $errores['email'] = 'Ya existe un usuario registrado con ese correo electrónico.';
                }
            }
        }

        if ($telefono !== '') {
            if (mb_strlen($telefono) > 20) {
                $errores['telefono'] = 'El teléfono no puede exceder 20 caracteres.';
            } elseif (preg_match('/^[0-9+\-\s()]{7,20}$/', $telefono) !== 1) {
                $errores['telefono'] = 'Ingresa un teléfono válido.';
            }
        }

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
                'username' => $username !== '' ? $username : null,
                'password_hash' => password_hash($password_plano, PASSWORD_DEFAULT),
                'codigo_activacion_hash' => null,
                'rol' => $rol,
                'activo' => 1,
                'nombre' => $nombre !== '' ? $nombre : null,
                'cedula' => $cedula !== '' ? $cedula : null,
                'email' => $email !== '' ? $email : null,
                'telefono' => $telefono !== '' ? $telefono : null,
            ]);
        } catch (PDOException $e) {
            error_log('[USUARIO] Error al crear usuario: ' . $e->getMessage());

            $codigo_sql = (string) $e->getCode();
            $info = $e->errorInfo ?? null;
            $codigo_mysql = is_array($info) ? (int) ($info[1] ?? 0) : 0;

            if ($codigo_sql === '23000' || $codigo_mysql === 1062) {
                flash_set('error', 'Ya existe un usuario con el mismo nombre de usuario, cédula o correo.');
            } else {
                flash_set('error', 'No se pudo crear el usuario. Intenta de nuevo.');
            }

            $old_data = $_POST;
            unset($old_data['password']);
            old_set($old_data);
            header('Location: ?c=Usuario&a=crear');
            exit;
        }

        old_clear();

        $identificador = $username !== '' ? $username : ($cedula !== '' ? $cedula : $email);
        flash_set('credenciales_usuario', [
            'identificador' => $identificador,
            'password' => $password_plano,
            'generada' => $password_generada,
            'nombre' => $nombre !== '' ? $nombre : $identificador,
        ]);
        flash_set('exito', 'Usuario creado correctamente. Guarda la contraseña ahora: no se volverá a mostrar.');
        header('Location: ?c=Usuario&a=listar');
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
