<?php
declare(strict_types=1);

/**
 * Controlador de gestión de viviendas (rol admin).
 */
class ViviendaController
{
    public function listar(): void
    {
        requerirSesion();
        requiereRol(['admin']);

        $por_pagina = 20;
        $pagina = isset($_GET['p']) && is_numeric($_GET['p']) ? (int) $_GET['p'] : 1;
        $pagina = max(1, $pagina);

        $pdo = db_connect();
        $vivienda_repo = new ViviendaRepository($pdo);

        $total = $vivienda_repo->contar();
        $total_paginas = max(1, (int) ceil($total / $por_pagina));
        if ($pagina > $total_paginas) {
            $pagina = $total_paginas;
        }

        $offset = ($pagina - 1) * $por_pagina;
        $viviendas = $vivienda_repo->listar($por_pagina, $offset);

        $flash_error = flash_get('error');
        $flash_exito = flash_get('exito');

        require dirname(__DIR__) . '/views/admin/viviendas/index.php';
    }

    public function crear(): void
    {
        requerirSesion();
        requiereRol(['admin']);

        $pdo = db_connect();
        $vivienda_repo = new ViviendaRepository($pdo);
        $usuario_repo = new UsuarioRepository($pdo);

        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->procesarCrear($pdo, $vivienda_repo, $usuario_repo);
            return;
        }

        $propietarios = $usuario_repo->listarParaSelect();
        $errores = flash_get('errores', []);
        if (!is_array($errores)) {
            $errores = [];
        }
        $flash_error = flash_get('error');
        $vivienda = null;
        $titulo = 'Nueva vivienda';
        $accion_url = '?c=Vivienda&a=crear';
        $boton_texto = 'Crear vivienda';

        require dirname(__DIR__) . '/views/admin/viviendas/form.php';
    }

    private function procesarCrear(
        PDO $pdo,
        ViviendaRepository $vivienda_repo,
        UsuarioRepository $usuario_repo
    ): void {
        csrf_verify();

        $codigo = trim((string) ($_POST['codigo'] ?? ''));
        $propietario_id_raw = trim((string) ($_POST['propietario_id'] ?? ''));
        $propietario_id = is_numeric($propietario_id_raw) ? (int) $propietario_id_raw : 0;
        $activa = isset($_POST['activa']) ? 1 : 0;

        // Validación Forma B: validar todos los campos.
        $errores = [];

        if ($codigo === '') {
            $errores['codigo'] = 'El código de vivienda es obligatorio.';
        } elseif (strlen($codigo) > 20) {
            $errores['codigo'] = 'El código no puede exceder 20 caracteres.';
        } elseif ($vivienda_repo->existeCodigo($codigo)) {
            $errores['codigo'] = 'Ya existe una vivienda con ese código.';
        }

        if ($propietario_id <= 0) {
            $errores['propietario_id'] = 'Selecciona un propietario válido.';
        } elseif ($usuario_repo->obtenerSesionVersion($propietario_id) === null) {
            $errores['propietario_id'] = 'El propietario seleccionado no existe.';
        }

        if ($errores !== []) {
            flash_set('errores', $errores);
            old_set($_POST);
            header('Location: ?c=Vivienda&a=crear');
            exit;
        }

        $acceso_repo = new AccesoViviendaRepository($pdo);

        try {
            $pdo->beginTransaction();

            $vivienda_id = $vivienda_repo->crear([
                'codigo' => $codigo,
                'propietario_id' => $propietario_id,
                'activa' => $activa,
            ]);

            $acceso_repo->crear([
                'usuario_id' => $propietario_id,
                'vivienda_id' => $vivienda_id,
                'tipo' => 'titular',
                'activo' => 1,
                'creado_por' => (int) $_SESSION['usuario_id'],
            ]);

            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('[VIVIENDA] Error al crear vivienda: ' . $e->getMessage());

            if ($e->getCode() === '23000') {
                flash_set('errores', ['codigo' => 'Ya existe una vivienda con ese código.']);
                old_set($_POST);
                header('Location: ?c=Vivienda&a=crear');
                exit;
            }

            throw $e;
        }

        old_clear();
        flash_set('exito', 'Vivienda creada correctamente con acceso de titular.');
        header('Location: ?c=Vivienda&a=listar');
        exit;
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
        $vivienda_repo = new ViviendaRepository($pdo);
        $usuario_repo = new UsuarioRepository($pdo);

        $vivienda = $vivienda_repo->obtenerPorId($id);
        if ($vivienda === null) {
            render_error(404);
        }

        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->procesarEditar($pdo, $id, $vivienda, $vivienda_repo, $usuario_repo);
            return;
        }

        $errores = flash_get('errores', []);
        if (!is_array($errores)) {
            $errores = [];
        }
        if ($errores === []) {
            old_clear();
        }

        $propietarios = $usuario_repo->listarParaSelect();
        $flash_error = flash_get('error');
        $titulo = 'Editar vivienda';
        $accion_url = '?c=Vivienda&a=editar&id=' . $id;
        $boton_texto = 'Guardar cambios';

        require dirname(__DIR__) . '/views/admin/viviendas/form.php';
    }

    /**
     * @param array<string, mixed> $vivienda
     */
    private function procesarEditar(
        PDO $pdo,
        int $id,
        array $vivienda,
        ViviendaRepository $vivienda_repo,
        UsuarioRepository $usuario_repo
    ): void {
        csrf_verify();

        $codigo = trim((string) ($_POST['codigo'] ?? ''));
        $propietario_id_raw = trim((string) ($_POST['propietario_id'] ?? ''));
        $propietario_id = is_numeric($propietario_id_raw) ? (int) $propietario_id_raw : 0;
        $activa = isset($_POST['activa']) ? 1 : 0;

        // Validación Forma B: validar todos los campos.
        $errores = [];

        if ($codigo === '') {
            $errores['codigo'] = 'El código de vivienda es obligatorio.';
        } elseif (strlen($codigo) > 20) {
            $errores['codigo'] = 'El código no puede exceder 20 caracteres.';
        } elseif ($vivienda_repo->existeCodigo($codigo, $id)) {
            $errores['codigo'] = 'Ya existe otra vivienda con ese código.';
        }

        if ($propietario_id <= 0) {
            $errores['propietario_id'] = 'Selecciona un propietario válido.';
        } elseif ($usuario_repo->obtenerSesionVersion($propietario_id) === null) {
            $errores['propietario_id'] = 'El propietario seleccionado no existe.';
        }

        if ($errores !== []) {
            flash_set('errores', $errores);
            old_set($_POST);
            header('Location: ?c=Vivienda&a=editar&id=' . $id);
            exit;
        }

        $datos = [
            'codigo' => $codigo,
            'propietario_id' => $propietario_id,
            'activa' => $activa,
        ];

        $propietario_anterior_id = (int) $vivienda['propietario_id'];
        if ($propietario_id !== $propietario_anterior_id) {
            $acceso_repo = new AccesoViviendaRepository($pdo);

            try {
                $pdo->beginTransaction();

                $vivienda_repo->actualizar($id, $datos);

                $accesos = $acceso_repo->listarPorVivienda($id);
                foreach ($accesos as $acceso) {
                    if (
                        (string) ($acceso['tipo'] ?? '') === 'titular'
                        && (int) ($acceso['activo'] ?? 0) === 1
                    ) {
                        $acceso_repo->revocar((int) $acceso['id']);
                    }
                }

                $acceso_repo->crear([
                    'usuario_id' => $propietario_id,
                    'vivienda_id' => $id,
                    'tipo' => 'titular',
                    'activo' => 1,
                    'creado_por' => (int) $_SESSION['usuario_id'],
                ]);

                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log('[VIVIENDA] Error al actualizar vivienda #' . $id . ': ' . $e->getMessage());
                flash_set('error', 'Error al actualizar la vivienda');
                header('Location: ?c=Vivienda&a=listar');
                exit;
            }
        } else {
            try {
                $vivienda_repo->actualizar($id, $datos);
            } catch (PDOException $e) {
                error_log('[VIVIENDA] Error al editar vivienda #' . $id . ': ' . $e->getMessage());

                if ($e->getCode() === '23000') {
                    flash_set('errores', ['codigo' => 'Ya existe otra vivienda con ese código.']);
                    old_set($_POST);
                    header('Location: ?c=Vivienda&a=editar&id=' . $id);
                    exit;
                }

                throw $e;
            }
        }

        old_clear();
        flash_set('exito', 'Vivienda actualizada correctamente.');
        header('Location: ?c=Vivienda&a=listar');
        exit;
    }
}
