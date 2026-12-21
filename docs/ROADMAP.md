\# [ROADMAP.md](http://ROADMAP.md) — Plan de construcción

\# Sistema Web de Registro de Pagos y Transparencia — Urbanización El Bosque

\# Se carga cuando el agente necesita saber qué construir a continuación.

**Status:** 0/71 tasks complete

**Current Phase:** Phase 0 — Fundación

\---

\## Tabla de progreso

| Phase | Tasks | Status | Completed |

| :--- | :--- | :--- | :--- |

| 0 — Fundación | 0/17 | Not started | - |

| 1 — Viviendas y accesos | 0/11 | Not started | - |

| 2 — Pagos | 0/12 | Not started | - |

| 3 — Consulta de estado de cuenta | 0/3 | Not started | - |

| 4 — Notificaciones | 0/4 | Not started | - |

| 5 — Debe-Haber | 0/4 | Not started | - |

| 6 — Recaudaciones extraordinarias | 0/6 | Not started | - |

| 7 — Gestión de usuarios | 0/5 | Not started | - |

| 8 — Configuración | 0/3 | Not started | - |

| 9 — Cierre | 0/6 | Not started | - |

Estados válidos: `Not started` · `In progress` · `Ready for audit` · `Done`.

\---

\## Cómo usar este archivo

\### Protocolo de trabajo (codificador → auditor)

1\. **El codificador** implementa la tarea y **commitea con el formato de handoff** (ver abajo). **No marca el checkbox.**

2\. **El auditor** (profesor-IA) lee el commit (`git show HEAD`), verifica contra `docs/`[`ARCHITECTURE.md`](http://ARCHITECTURE.md), `docs/`[`DATABASE.md`](http://DATABASE.md), [`AGENTS.md`](http://AGENTS.md) y los Success Criteria de la fase.

3\. **Si el auditor aprueba**: marca `- [x]` en la tarea, actualiza la Tabla de progreso y el contador global, y commitea el [`ROADMAP.md`](http://ROADMAP.md) actualizado.

4\. **Si el auditor rechaza**: escribe las razones en un nuevo commit o en el chat, el codificador corrige y commitea de nuevo. El auditor re-audita.

**Regla de oro:** el codificador NO marca su propio trabajo como completado. Solo el auditor marca el `[x]`. Ese es el candado de calidad.

\### Commit como handoff

Al terminar una tarea, el codificador commitea con este formato:

TASK-XXX: descripción breve de lo hecho

Files: archivo1.php, archivo2.php  
php -l: OK  
Notes: decisiones tomadas, [POR DEFINIR] encontrados, dependencias



&nbsp;

\- \*\*Subject:\*\* `TASK-XXX: descripción breve` (una línea).

\- \*\*Body:\*\* `Files:` (qué se tocó), `php -l:` (resultado de la verificación de sintaxis), `Notes:` (lo que el auditor debe saber: decisiones, dudas, `[POR DEFINIR]`).

\- El auditor lee el commit con `git show HEAD` — ese es el handoff. \*\*No se crean archivos de handoff extra.\*\*

\### Otras reglas

\- No saltear tareas ni reordenar fases: cada una asume la anterior.

\- Antes de empezar una tarea, consultar `docs/`[`ARCHITECTURE.md`](http://ARCHITECTURE.md) y `docs/`[`DATABASE.md`](http://DATABASE.md) si la tarea toca arquitectura o datos.

\- Al completar, ejecutar `php -l` sobre cada archivo tocado antes de commitear.

\- Si la tarea revela un cambio de diseño (campo faltante, regla ambigua, decisión pendiente), \*\*detenerse y preguntar\*\*. No improvisar.

\- Las tareas están dimensionadas para ~15-45 min de agente cada una. Si una tarea excede ese tiempo, dividirla al momento de ejecutarla y anotarlo.

\- Los IDs son secuenciales y globales (no se reinician entre fases).

\- Si aparece una tarea nueva, usar el siguiente ID disponible al final (TASK-072, 073, …) sin insertar en el medio.

\---

\## Phase 0 — Fundación

\*\*Goal:\*\* el sistema arranca, conecta a BD, permite crear el admin inicial, activar cuentas por código y hacer login con los tres roles.

\*\*Success Criteria (qué debe ser VERDADERO al cerrar la fase):\*\*

1\. `?c=Setup&a=index` crea el primer admin + fila única de `configuracion` en una BD limpia.

2\. Login con email, cédula y username funciona y redirige al dashboard correcto por rol.

3\. `?c=Auth&a=logout` destruye la sesión y redirige a login.

4\. `/app/config/db.php` devuelve 403 desde el navegador.

5\. `php -l` pasa en todos los archivos creados.

6\. Un usuario creado por carga masiva (`activo=0`, `password_hash=NULL`, `codigo_activacion_hash != NULL`) puede activar su cuenta con el código, crear su contraseña y luego iniciar sesión.

7\. Login con `activo=0` devuelve mensaje diferenciado ("Cuenta pendiente de activación" si hay código; "Cuenta desactivada" si no hay código).

\- \[ \] \*\*TASK-001\*\* — Crear `sql/schema.sql` con todas las tablas del modelo

  Files: `sql/schema.sql`

  Notes: InnoDB, utf8mb4_unicode_ci. Orden: usuarios, viviendas, recaudaciones, pagos, debe_haber, notificaciones, configuracion, accesos_vivienda. FKs `ON DELETE RESTRICT ON UPDATE CASCADE`. Índices en FKs. `UNIQUE(usuario_id, vivienda_id)` en accesos_vivienda. `usuarios.password_hash` NULL (hasta activar), `usuarios.codigo_activacion_hash` NULL (tras activar). `usuarios.activo` DEFAULT 0 para carga masiva. Todos los campos y tipos según `docs/`[`DATABASE.md`](http://DATABASE.md) sección 4.

\- \[ \] \*\*TASK-002\*\* — Crear `app/config/db.php` con conexión PDO singleton

  Files: `app/config/db.php`

  Notes: PDO con `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES = false`. Credenciales leídas de `getenv()` (vía `env.php` + `config.php`). Manejo de excepción: log + mensaje genérico.

\- \[ \] \*\*TASK-003\*\* — Crear `app/config/autoload.php`

  Files: `app/config/autoload.php`

  Notes: `spl_autoload_register`. Mapeo por sufijo: `*Controller` → `/app/controllers/`, `*Repository` → `/app/repositories/`, resto → `/app/models/`.

\- \[ \] \*\*TASK-004\*\* — Crear `app/config/env.php` + `app/config/config.php`

  Files: `app/config/env.php`, `app/config/config.php`

  Notes: `env.php`: loader de `/app/config/.env` (parsea `KEY=value`, ignora `#`, pobla `getenv()`/`$_ENV`). `config.php`: constantes no-secretas (`APP_NAME`, `STORAGE_PATH`, `CUOTA_ORDINARIA_USD` solo como fallback), llama a `env.php`. `APP_ENV` (`local`|`production`) controla `display_errors`.

\- \[ \] \*\*TASK-005\*\* — Crear `.htaccess` raíz

  Files: `.htaccess`

  Notes: RewriteRule todo a `public/index.php` con `!-f` y `!-d`. `Require all denied` para `/app`, `/sql`, `/storage`, `/scripts`. `Options -Indexes`.

\- \[ \] \*\*TASK-006\*\* — Crear `public/index.php` (Front Controller)

  Files: `public/index.php`

  Notes: Configuración de sesión antes de `session_start()` según `docs/`[`ARCHITECTURE.md`](http://ARCHITECTURE.md) 5.4. Carga `config/autoload.php`, `config/env.php`, `config/config.php`, `config/db.php`, helpers. Lee `$_GET['c']` y `$_GET['a']`. Valida contra lista blanca de controladores/acciones (incluye `Auth`, `Setup`, `Activacion`, `Dashboard`, `Usuario`, `Vivienda`, `AccesoVivienda`, `Pago`, `Solvencia`, `Recaudacion`, `DebeHaber`, `Notificacion`, `Configuracion`). Instancia y llama. Captura excepciones no manejadas: log + mensaje genérico.

\- \[ \] \*\*TASK-007\*\* — Crear `app/helpers/auth.php` y `app/helpers/rol.php`

  Files: `app/helpers/auth.php`, `app/helpers/rol.php`

  Notes: `auth.php`: `requerirSesion()` redirige a login si `$_SESSION['usuario_id']` no existe. `rol.php`: `requerirRol($roles_permitidos)` devuelve 403 si el rol en sesión no está en el array.

\- \[ \] \*\*TASK-008\*\* — Crear `app/helpers/flash.php` y `app/helpers/csrf.php`

  Files: `app/helpers/flash.php`, `app/helpers/csrf.php`

  Notes: `flash_set/flash_get` sobre `$_SESSION['flash']`. `csrf_token()` (genera con `random_bytes(32)` si no existe), `csrf_field()` (input hidden), `csrf_verify()` (en POST, `hash_equals()`; fallo → 403 + log).

\- \[ \] \*\*TASK-009\*\* — Crear `SetupController` y vista de setup inicial

  Files: `app/controllers/SetupController.php`, `app/views/setup/index.php`

  Notes: Si ya existe algún usuario con `rol='admin'`, devolver 403. Formulario: nombre, cédula, email, contraseña. Transacción: `INSERT usuarios` (`rol='admin'`, `activo=1`, `password_hash`) + `INSERT configuracion` (`id=1`, `cuota_ordinaria_usd=8.00`, `actualizado_por=<id del admin recién creado>`, `actualizado_en=NOW()`). Redirige a login.

\- \[ \] \*\*TASK-010\*\* — Crear `AuthController` (login + logout) y vista login

  Files: `app/controllers/AuthController.php`, `app/views/auth/login.php`

  Notes: Query única `WHERE email=:id OR cedula=:id OR username=:id LIMIT 2`. Si 1 fila:

  \- `password_hash IS NULL` o (`activo=0` y `codigo_activacion_hash != NULL`) → "Cuenta pendiente de activación. Revisa tu código de activación."

  \- `activo=0` sin código → "Cuenta desactivada. Contacta al administrador."

  \- `password_verify()` falla → "Credenciales inválidas" (genérico).

  \- Si `num_rows === 0` → mismo "Credenciales inválidas".

  \- Si OK: `session_regenerate_id(true)`. Guarda `usuario_id`, `rol`, `nombre`. Redirige a dashboard según rol.

  Logout destruye sesión y redirige a login. Link "Activar cuenta" visible en login → `?c=Activacion&a=index`.

\- \[ \] \*\*TASK-011\*\* — Crear `DashboardController` y 3 vistas placeholder

  Files: `app/controllers/DashboardController.php`, `app/views/admin/dashboard.php`, `app/views/junta/dashboard.php`, `app/views/usuario/dashboard.php`

  Notes: Cada vista muestra el nombre del usuario y un layout mínimo con navbar (Bootstrap). Contenido placeholder por ahora.

\- \[ \] \*\*TASK-012\*\* — Crear `sql/seed_inicial.sql` (carga masiva de propietarios y viviendas)

  Files: `sql/seed_inicial.sql` (o `scripts/carga_masiva.php` si se prefiere PHP CLI para leer CSV)

  Notes: Script que lee un CSV (proporcionado por la junta, convertido desde Excel) con columnas: `codigo_vivienda`, `cedula_propietario`, `nombre_propietario`, `email_propietario`. Por cada fila, en transacción: (1) `INSERT usuarios` (`rol='usuario'`, `cedula`, `nombre`, `email`, `password_hash=NULL`, `activo=0`, `codigo_activacion_hash=<hash>`); (2) `INSERT viviendas` (`codigo`, `propietario_id=<id>`, `activa=1`, `creado_en=NOW()`); (3) `INSERT accesos_vivienda` (`usuario_id=<id>`, `vivienda_id=<id>`, `tipo='titular'`, `activo=1`, `creado_por=<admin del setup>`). NO insertar `configuracion` (ya lo hace TASK-009). Exportar CSV aparte con `cedula, codigo_activacion` (texto plano) para la junta. Reportar filas con error y abortar.

\- \[ \] \*\*TASK-067\*\* — Crear `ActivacionController::index` y vista `activar_cuenta.php`

  Files: `app/controllers/ActivacionController.php`, `app/views/auth/activar_cuenta.php`

  Notes: Público (sin sesión). Form: cédula o email + código de activación. Layout público (sin navbar). Link en login (TASK-070). Agregar `Activacion` a lista blanca del front controller.

\- \[ \] \*\*TASK-068\*\* — Crear `ActivacionController::verificarCodigo` (POST)

  Files: `app/controllers/ActivacionController.php`

  Notes: Requiere CSRF. Busca usuario por cédula o email. Verifica: `activo=0` + `codigo_activacion_hash != NULL` + `hash_equals(hash('sha256', $codigo_ingresado), $codigo_activacion_hash)`. Si OK: `$_SESSION['activacion_usuario_id'] = $usuario['id']` y redirige a `?c=Activacion&a=crearPassword`. Si falla: mensaje genérico "Credenciales de activación inválidas" (no revelar si la cédula existe). Si usuario ya activo (`activo=1`): "Esta cuenta ya está activada. Ingresa aquí →" (link a login).

\- \[ \] \*\*TASK-069\*\* — Crear `ActivacionController::crearPassword` y vista `crear_password.php`

  Files: `app/controllers/ActivacionController.php`, `app/views/auth/crear_password.php`

  Notes: Requiere `$_SESSION['activacion_usuario_id']`. Form: contraseña + confirmar. Valida coincidencia y longitud mínima (8). `UPDATE usuarios SET password_hash=:h, codigo_activacion_hash=NULL, activo=1 WHERE id=:id`. Limpia `$_SESSION['activacion_usuario_id']`. Muestra "¡Cuenta activada! Ingresa aquí →" con link a `?c=Auth&a=login`.

\- \[ \] \*\*TASK-070\*\* — Agregar link "Activar cuenta" en `app/views/auth/login.php`

  Files: `app/views/auth/login.php`

  Notes: Link público visible siempre. Texto: "¿Primera vez? Activa tu cuenta con tu código" → `?c=Activacion&a=index`.

\- \[ \] \*\*TASK-071\*\* — Test end-to-end del flujo de activación

  Files: (verificación manual; documentar en `docs/MANUAL_`[`USUARIO.md`](http://USUARIO.md) cuando exista)

  Notes: (1) Ejecutar carga masiva con un CSV de prueba; (2) verificar que el usuario queda con `activo=0`, `password_hash=NULL`, `codigo_activacion_hash != NULL`; (3) ir a `?c=Activacion&a=index`; (4) ingresar cédula + código; (5) crear contraseña; (6) verificar `activo=1`, `password_hash != NULL`, `codigo_activacion_hash=NULL`; (7) login funciona. Documentar resultado en `Notes` del commit.

\---

\## Phase 1 — Viviendas y accesos

\*\*Goal:\*\* el admin gestiona viviendas; al crear una vivienda se crea automáticamente el acceso titular; un titular puede crear accesos de inquilino; el dashboard del usuario muestra sus viviendas.

\*\*Success Criteria:\*\*

1\. Admin crea una vivienda y se crea automáticamente el acceso titular para el propietario.

2\. Titular crea acceso de inquilino y ve las credenciales una sola vez.

3\. Titular revoca acceso y el inquilino pierde acceso inmediatamente.

4\. Usuario con >1 vivienda ve selector; con 1 vivienda la ve directo.

5\. Inquilino solo ve la vivienda que le fue asignada (no las del propietario).

\- \[ \] \*\*TASK-013\*\* — Crear `ViviendaRepository`

  Files: `app/repositories/ViviendaRepository.php`

  Notes: `listar()`, `obtenerPorId($id)`, `crear($datos)`, `actualizar($id, $datos)`, `obtenerPorUsuario($usuario_id)` (JOIN con `accesos_vivienda.activo=1`). PDO prepared.

\- \[ \] \*\*TASK-014\*\* — Crear `ViviendaController::listar` y vista `admin/viviendas/index`

  Files: `app/controllers/ViviendaController.php`, `app/views/admin/viviendas/index.php`

  Notes: Requiere rol `admin`. Listado con paginación. Bootstrap table.

\- \[ \] \*\*TASK-015\*\* — Crear `ViviendaController::crear` (transacción con acceso titular)

  Files: `app/controllers/ViviendaController.php`, `app/views/admin/viviendas/form.php`

  Notes: Requiere rol `admin` + CSRF. Transacción: `INSERT viviendas` + `INSERT accesos_vivienda` (`tipo='titular'`, `activo=1`, `creado_por=sesión`). Valida código único.

\- \[ \] \*\*TASK-016\*\* — Crear `ViviendaController::editar`

  Files: `app/controllers/ViviendaController.php`

  Notes: Requiere rol `admin` + CSRF. Permite cambiar código, `propietario_id`, `activa`. Reutiliza form de TASK-015.

\- \[ \] \*\*TASK-017\*\* — Crear `AccesoViviendaRepository`

  Files: `app/repositories/AccesoViviendaRepository.php`

  Notes: `obtenerActivo($usuario_id, $vivienda_id)`, `listarPorVivienda($vivienda_id)`, `crear($datos)`, `revocar($id)`. PDO prepared.

\- \[ \] \*\*TASK-018\*\* — Crear `app/helpers/acceso.php`

  Files: `app/helpers/acceso.php`

  Notes: `requerirAccesoVivienda($usuario_id, $vivienda_id)` devuelve 403 si no existe registro con `activo=1`.

\- \[ \] \*\*TASK-019\*\* — Crear `AccesoViviendaController::crearInquilino`

  Files: `app/controllers/AccesoViviendaController.php`, `app/views/usuario/gestionar_accesos.php`

  Notes: Requiere `accesos_vivienda.tipo='titular'` (cualquier rol) o `rol='admin'`. Genera `username` único + contraseña aleatoria. Transacción: `INSERT usuarios` (`rol='usuario'`, `username`, `password_hash`, `activo=1`) + `INSERT accesos_vivienda` (`tipo='inquilino'`, `activo=1`, `creado_por=sesión`). Muestra credenciales UNA SOLA VEZ.

\- \[ \] \*\*TASK-020\*\* — Crear `AccesoViviendaController::revocar`

  Files: `app/controllers/AccesoViviendaController.php`

  Notes: Requiere titular (cualquier rol con `accesos_vivienda.tipo='titular'`) o admin + CSRF. Transacción: `UPDATE accesos_vivienda SET activo=0, revocado_en=NOW()` + `UPDATE usuarios SET activo=0`.

\- \[ \] \*\*TASK-021\*\* — Crear vista `usuario/gestionar_accesos`

  Files: `app/views/usuario/gestionar_accesos.php`

  Notes: Lista de accesos actuales de una vivienda. Botón "Crear acceso de inquilino". Botón "Revocar" por cada acceso inquilino activo. Modal con credenciales generadas (copiar).

\- \[ \] \*\*TASK-022\*\* — Dashboard del usuario: selector de viviendas

  Files: `app/controllers/DashboardController.php`, `app/views/usuario/dashboard.php`

  Notes: Consulta viviendas con `accesos_vivienda.activo=1`. Si 1: la muestra. Si >1: selector. Guarda vivienda seleccionada en sesión (`$_SESSION['vivienda_actual']`).

\- \[ \] \*\*TASK-023\*\* — Dashboard de la Junta: placeholder

  Files: `app/views/junta/dashboard.php`

  Notes: Placeholder con link a "Pagos pendientes" (se implementa en Phase 2). Sin contenido funcional todavía.

\---

\## Phase 2 — Pagos (subida + confirmación + solvencia)

\*\*Goal:\*\* un usuario (cualquier rol con acceso activo a una vivienda) sube un comprobante de pago; la Junta confirma o rechaza; al confirmar se genera la solvencia con código único y queda descargable.

\*\*Success Criteria:\*\*

1\. Usuario (cualquier rol con `accesos_vivienda.activo=1`) sube comprobante y el pago queda en estado `pendiente`.

2\. Junta ve la cola de pendientes (filtrada por `recibido_por` si es efectivo).

3\. Junta confirma → se genera `solvencia_codigo` único + notificación al usuario que subió.

4\. Junta rechaza → motivo obligatorio + notificación al usuario que subió.

5\. Solvencia muestra nombre del propietario (desde `viviendas.propietario_id`) y "Confirmado por" (desde `pagos.confirmado_por`).

6\. Junta intenta confirmar pago en efectivo con `recibido_por` ≠ sesión → 403.

7\. Un admin/junta que además es titular de una vivienda puede subir comprobante como cualquier usuario.

\- \[ \] \*\*TASK-024\*\* — Crear `PagoRepository`

  Files: `app/repositories/PagoRepository.php`

  Notes: `crear($datos)`, `obtenerPorId($id)`, `existeAprobadoOrdinario($vivienda_id, $periodo)`, `listarPendientes()`, `listarPendientesPorRecibidoPor($usuario_id)`, `listarPorVivienda($vivienda_id, $periodo_anio)`, `actualizarEstado($id, $estado, $extra)`. PDO prepared.

\- \[ \] \*\*TASK-025\*\* — Crear `app/helpers/tasa.php`

  Files: `app/helpers/tasa.php`

  Notes: `obtenerTasaOficial()` con cURL a [`https://ve.dolarapi.com/v1/dolares/oficial/ultimo`](https://ve.dolarapi.com/v1/dolares/oficial/ultimo`). Timeout 5s. Devuelve `promedio` o `null`. Manejo de excepciones.

\- \[ \] \*\*TASK-026\*\* — Crear `app/helpers/upload.php` (validador y guardador)

  Files: `app/helpers/upload.php`

  Notes: `validarYGuardar($file, $subcarpeta)`: valida MIME real (finfo) + extensión + tamaño ≤5 MB. Genera nombre aleatorio. Mueve a `/storage/{subcarpeta}/{nombre}`. Devuelve ruta relativa o error.

\- \[ \] \*\*TASK-027\*\* — Crear `public/archivo.php` (proxy de uploads)

  Files: `public/archivo.php`

  Notes: Verifica sesión activa. Recibe `?id=` (identificador del recurso). Resuelve ruta real, valida autorización según recurso (comprobante de pago → usuario con `accesos_vivienda.activo=1` sobre la vivienda del pago, o junta/admin; Debe-Haber → cualquier usuario autenticado). `readfile()` con `Content-Type` correcto.

\- \[ \] \*\*TASK-028\*\* — Crear `PagoController::subirComprobante` (form + POST)

  Files: `app/controllers/PagoController.php`, `app/views/usuario/subir_comprobante.php`

  Notes: Requiere `accesos_vivienda.activo=1` (cualquier rol) + CSRF. Form: vivienda (solo sus accesos activos), tipo, período, monto USD, tasa (precargada desde `tasa.php`, editable), monto Bs (calculado), referencia (últimos 4), banco, método, comprobante, "Recibido por" (solo si efectivo). Validaciones de reglas de negocio de `docs/`[`DATABASE.md`](http://DATABASE.md) 5.2. Transacción: `INSERT pagos` + `INSERT notificaciones` (todos junta si transferencia/pago móvil; solo `recibido_por` si efectivo). Redirige con flash.

\- \[ \] \*\*TASK-029\*\* — Crear `NotificacionRepository` (métodos base)

  Files: `app/repositories/NotificacionRepository.php`

  Notes: `crear($usuario_id, $tipo, $mensaje)`, `crearParaUsuarios($usuario_ids, $tipo, $mensaje)`, `listarPorUsuario($usuario_id)`, `contarNoLeidas($usuario_id)`, `marcarLeida($id, $usuario_id)`. PDO prepared.

\- \[ \] \*\*TASK-030\*\* — Crear `PagoController::confirmar` (transacción)

  Files: `app/controllers/PagoController.php`

  Notes: Requiere rol `junta` + CSRF. Valida: si `metodo='efectivo'` y `recibido_por != sesión` → 403. Valida `existeAprobadoOrdinario` si `tipo='ordinario'`. Genera `solvencia_codigo = 'EB-' . date('Y') . '-' . str_pad($id, 6, '0', STR_PAD_LEFT)`. Transacción: `UPDATE pagos` (`estado='aprobado'`, `confirmado_por`, `confirmado_en`, `solvencia_codigo`) + `INSERT notificaciones` (usuario que subió, tipo `pago_confirmado`). Redirige con flash.

\- \[ \] \*\*TASK-031\*\* — Crear `PagoController::rechazar` (transacción)

  Files: `app/controllers/PagoController.php`

  Notes: Requiere rol `junta` + CSRF. Valida `motivo_rechazo` no vacío. Transacción: `UPDATE pagos` (`estado='rechazado'`, `motivo_rechazo`) + `INSERT notificaciones` (usuario que subió, tipo `pago_rechazado`). Redirige con flash.

\- \[ \] \*\*TASK-032\*\* — Crear vista `junta/pagos_pendientes`

  Files: `app/views/junta/pagos_pendientes.php`

  Notes: Cola de pagos pendientes. Si el usuario en sesión es junta: filtra por `recibido_por = sesión` si `metodo='efectivo'`, sino muestra todos. Columnas: vivienda, propietario, tipo, período, monto USD, método, fecha de subida. Botón "Ver detalle".

\- \[ \] \*\*TASK-033\*\* — Crear vista `junta/pago_detalle`

  Files: `app/views/junta/pago_detalle.php`

  Notes: Detalle completo del pago: vivienda, propietario, tipo, período, montos (USD/Bs/tasa), referencia, banco, método, comprobante (link a `archivo.php`), usuario que subió, fecha de subida, "Recibido por". Botones "Confirmar" y "Rechazar" (con textarea de motivo).

\- \[ \] \*\*TASK-034\*\* — Crear `SolvenciaController::ver` y vista imprimible

  Files: `app/controllers/SolvenciaController.php`, `app/views/solvencias/solvencia.php`

  Notes: Requiere sesión activa + acceso a la vivienda del pago (cualquier rol con `accesos_vivienda.activo=1`) o junta/admin. Muestra: código de solvencia, período, monto USD, monto Bs, fecha de pago, referencia, nombre del propietario (desde `viviendas.propietario_id`), código de vivienda, "Confirmado por: [nombre]" (desde `pagos.confirmado_por`). CSS `@media print` para impresión limpia.

\- \[ \] \*\*TASK-035\*\* — Botón "Descargar solvencia" en `junta/pago_detalle` y en `usuario/estado_cuenta`

  Files: `app/views/junta/pago_detalle.php`, `app/views/usuario/estado_cuenta.php`

  Notes: Link a `?c=Solvencia&a=ver&pago_id=X`. La descarga es la vista imprimible (el usuario usa "Imprimir → Guardar como PDF" del navegador).

\---

\## Phase 3 — Consulta de estado de cuenta

\*\*Goal:\*\* el usuario ve los 12 meses del año de su vivienda con estado (pagado / pendiente / adeudado / no aplica) y puede acceder a la solvencia de los meses pagados.

\*\*Success Criteria:\*\*

1\. Usuario ve los 12 meses del año con estado correcto por mes.

2\. Clic en mes pagado muestra la solvencia.

3\. Selector de vivienda si el usuario tiene >1.

4\. Usuario sin acceso a vivienda solicitada → 403.

5\. Meses anteriores a `DATE_FORMAT(viviendas.creado_en, '%Y-%m')` se muestran como "no aplica" (badge gris), no como adeudado.

6\. Un admin/junta que es titular de una vivienda puede consultar su estado de cuenta (link "Mi vivienda" en su dashboard).

\- \[ \] \*\*TASK-036\*\* — Crear `SolvenciaController::estadoCuenta`

  Files: `app/controllers/SolvenciaController.php`

  Notes: Requiere sesión activa + `accesos_vivienda.activo=1` (cualquier rol) sobre la vivienda. Toma vivienda de `$_SESSION['vivienda_actual']` o `$_GET['vivienda_id']` (validando acceso). Consulta pagos del año en curso. Construye array de 12 meses con estado: `pagado` (aprobado), `pendiente` (pendiente), `adeudado` (sin pago), \*\*`no aplica` (mes anterior a `DATE_FORMAT(viviendas.creado_en, '%Y-%m')`)\*\*.

\- \[ \] \*\*TASK-037\*\* — Crear vista `usuario/estado_cuenta`

  Files: `app/views/usuario/estado_cuenta.php`

  Notes: Grid de 12 meses (enero a diciembre). Cada mes: nombre, estado (badge de color; `no aplica` en gris), link "Ver solvencia" si pagado. Selector de vivienda si el usuario tiene >1. Selector de año (opcional, default año actual).

\- \[ \] \*\*TASK-038\*\* — Integrar link "Estado de cuenta" en dashboard del usuario

  Files: `app/views/usuario/dashboard.php`

  Notes: Botón principal que lleva a `?c=Solvencia&a=estadoCuenta`. Reemplaza el placeholder.

\---

\## Phase 4 — Notificaciones

\*\*Goal:\*\* el usuario y la Junta ven sus notificaciones, con contador de no leídas.

\*\*Success Criteria:\*\*

1\. Notificaciones aparecen en el listado del usuario correcto (no se mezclan entre usuarios).

2\. Contador de no leídas visible en navbar.

3\. Marcar como leída funciona y actualiza el contador.

4\. Notificación generada al confirmar/rechazar pago llega al usuario que subió.

\- \[ \] \*\*TASK-039\*\* — Crear `NotificacionController::listar` y vista

  Files: `app/controllers/NotificacionController.php`, `app/views/notificaciones/index.php`

  Notes: Requiere sesión. Lista notificaciones del usuario en sesión ordenadas por fecha descendente. Paginación. Marca visual si `leida=0`.

\- \[ \] \*\*TASK-040\*\* — Crear `NotificacionController::marcarLeida`

  Files: `app/controllers/NotificacionController.php`

  Notes: Requiere sesión + CSRF. Verifica que la notificación pertenece al usuario en sesión. `UPDATE notificaciones SET leida=1`. Redirige.

\- \[ \] \*\*TASK-041\*\* — Hooks de notificación en `PagoController`

  Files: `app/controllers/PagoController.php`

  Notes: En `subirComprobante`: crear notificación a junta (todos o solo `recibido_por` si efectivo). En `confirmar`: notificar al usuario que subió (`pago_confirmado`). En `rechazar`: notificar al usuario que subió (`pago_rechazado`). Ya estaban mencionados en TASK-028/030/031; verificar que estén implementados.

\- \[ \] \*\*TASK-042\*\* — Contador de no leídas en navbar

  Files: `app/views/layouts/navbar.php` (o el layout correspondiente)

  Notes: Badge con `contarNoLeidas($_SESSION['usuario_id'])`. Solo visible si `notificaciones_activas=1`. Link a `?c=Notificacion&a=listar`.

\---

\## Phase 5 — Debe-Haber (transparencia)

\*\*Goal:\*\* la Junta sube el Debe-Haber mensual (imagen o PDF); todos los usuarios autenticados lo visualizan.

\*\*Success Criteria:\*\*

1\. Junta sube Debe-Haber y queda disponible para todos los usuarios autenticados.

2\. Cualquier usuario autenticado lo visualiza (imagen renderizada o PDF embebido).

3\. Re-subida del mismo período sobrescribe el registro y el archivo.

4\. Formato inválido (no JPG/PNG/PDF) o tamaño >5 MB es rechazado.

\- \[ \] \*\*TASK-043\*\* — Crear `DebeHaberRepository`

  Files: `app/repositories/DebeHaberRepository.php`

  Notes: `obtenerPorPeriodo($periodo)`, `listarTodos()`, `crear($datos)`, `actualizar($id, $datos)` (para sobrescribir mismo período). PDO prepared.

\- \[ \] \*\*TASK-044\*\* — Crear `DebeHaberController::subir` y vista

  Files: `app/controllers/DebeHaberController.php`, `app/views/junta/subir_debe_haber.php`

  Notes: Requiere rol `junta` + CSRF. Form: período (YYYY-MM) + archivo. Usa `upload.php` con subcarpeta `debe_haber`. Determina `tipo` ('imagen' | 'pdf') según MIME real. Si ya existe archivo para el período: sobrescribe registro y archivo. Redirige con flash.

\- \[ \] \*\*TASK-045\*\* — Crear `DebeHaberController::ver` y vista transparencia

  Files: `app/controllers/DebeHaberController.php`, `app/views/usuario/transparencia.php`

  Notes: Requiere sesión. Selector de período (YYYY-MM). Muestra el documento del período: si es imagen → `<img>`, si es PDF → `<iframe>` o `<embed>`. Link de descarga. Mensaje si no existe.

\- \[ \] \*\*TASK-046\*\* — Links "Transparencia" y "Mi vivienda" en dashboards

  Files: `app/views/usuario/dashboard.php`, `app/views/junta/dashboard.php`, `app/views/admin/dashboard.php`

  Notes: (1) Botón/link a `?c=DebeHaber&a=ver`. Visible para todos los roles. (2) Si el usuario (admin/junta) tiene `accesos_vivienda.activo=1` (es titular de alguna vivienda), mostrar link "Mi vivienda" → `?c=Solvencia&a=estadoCuenta`. Un admin/junta sin accesos no ve este link.

\---

\## Phase 6 — Recaudaciones extraordinarias

\*\*Goal:\*\* la Junta crea recaudaciones; los usuarios ven las activas y pueden vincular pagos extraordinarios a ellas.

\*\*Success Criteria:\*\*

1\. Junta crea recaudación y se notifica a usuarios con acceso activo.

2\. Usuario ve recaudaciones activas.

3\. Usuario sube comprobante vinculado a una recaudación y el `recaudacion_id` queda guardado.

4\. Junta puede cerrar una recaudación.

\- \[ \] \*\*TASK-047\*\* — Crear `RecaudacionRepository`

  Files: `app/repositories/RecaudacionRepository.php`

  Notes: `crear($datos)`, `listarActivas()`, `listarTodas()`, `obtenerPorId($id)`, `cerrar($id)`. PDO prepared.

\- \[ \] \*\*TASK-048\*\* — Crear `RecaudacionController::crear` y vista

  Files: `app/controllers/RecaudacionController.php`, `app/views/junta/recaudaciones/form.php`

  Notes: Requiere rol `junta` + CSRF. Form: título, descripción, monto USD, fecha límite. Valida `monto_usd > 0` y `fecha_limite` futura. Transacción: `INSERT recaudaciones` + `INSERT notificaciones` (usuarios con acceso activo, tipo `recaudacion_nueva`).

\- \[ \] \*\*TASK-049\*\* — Crear `RecaudacionController::listar` y vista

  Files: `app/controllers/RecaudacionController.php`, `app/views/junta/recaudaciones/index.php`

  Notes: Requiere rol `junta`. Listado de recaudaciones con estado. Botón "Cerrar" para las activas.

\- \[ \] \*\*TASK-050\*\* — Vista `usuario/recaudaciones`

  Files: `app/views/usuario/recaudaciones.php`

  Notes: Listado de recaudaciones activas. Botón "Subir comprobante" (link a `PagoController::subirComprobante` con `recaudacion_id` preseleccionado).

\- \[ \] \*\*TASK-051\*\* — Integrar `recaudacion_id` en `PagoController::subirComprobante`

  Files: `app/controllers/PagoController.php`, `app/views/usuario/subir_comprobante.php`

  Notes: Si `tipo='extraordinario'` y hay recaudaciones activas, mostrar selector opcional. Si se selecciona, precargar concepto y monto desde la recaudación. Guardar `recaudacion_id` en `pagos`.

\- \[ \] \*\*TASK-052\*\* — Link "Recaudaciones" en dashboards

  Files: `app/views/usuario/dashboard.php`, `app/views/junta/dashboard.php`

  Notes: Botón/link a `?c=Recaudacion&a=listar` (junta) o `?c=Recaudacion&a=verActivas` (usuario).

\---

\## Phase 7 — Gestión de usuarios (admin)

\*\*Goal:\*\* el admin puede crear, editar, desactivar usuarios y resetear contraseñas.

\*\*Success Criteria:\*\*

1\. Admin crea usuario con contraseña temporal y la ve una sola vez.

2\. Admin edita y desactiva usuario.

3\. Admin resetea contraseña y ve la nueva una sola vez.

4\. Validación: al menos uno de `username`, `cedula` o `email` está presente.

\- \[ \] \*\*TASK-053\*\* — Crear `UsuarioRepository` (CRUD)

  Files: `app/repositories/UsuarioRepository.php`

  Notes: `listar()`, `obtenerPorId($id)`, `crear($datos)`, `actualizar($id, $datos)`, `desactivar($id)`, `generarPasswordTemporal($id)`. PDO prepared. `crear` debe aceptar campos nullable (para inquilinos).

\- \[ \] \*\*TASK-054\*\* — Crear `UsuarioController::listar` y vista `admin/usuarios/index`

  Files: `app/controllers/UsuarioController.php`, `app/views/admin/usuarios/index.php`

  Notes: Requiere rol `admin`. Listado con paginación. Filtro por rol. Botón "Crear usuario".

\- \[ \] \*\*TASK-055\*\* — Crear `UsuarioController::crear` y vista form

  Files: `app/controllers/UsuarioController.php`, `app/views/admin/usuarios/form.php`

  Notes: Requiere rol `admin` + CSRF. Form: rol (admin/junta/usuario), username (opcional), cédula, email, nombre, teléfono, contraseña. Genera contraseña temporal aleatoria si no se ingresa. Valida: al menos uno de username/cedula/email. Crea el usuario con `activo=1` y `password_hash` (no pasa por flujo de activación).

\- \[ \] \*\*TASK-056\*\* — Crear `UsuarioController::editar` y desactivar

  Files: `app/controllers/UsuarioController.php`

  Notes: Requiere rol `admin` + CSRF. Permite cambiar todos los campos excepto `password_hash`. Botón "Desactivar" → `activo=0`.

\- \[ \] \*\*TASK-057\*\* — Crear `UsuarioController::resetPassword`

  Files: `app/controllers/UsuarioController.php`

  Notes: Requiere rol `admin` + CSRF. Genera contraseña temporal aleatoria, actualiza `password_hash`. Muestra la contraseña UNA SOLA VEZ al admin para que la entregue al usuario.

\---

\## Phase 8 — Configuración

\*\*Goal:\*\* el admin modifica la cuota ordinaria desde la interfaz.

\*\*Success Criteria:\*\*

1\. Admin modifica cuota ordinaria desde UI y el valor persiste en BD.

2\. El valor actualizado se usa en el formulario de subida de comprobante.

3\. Valor ≤ 0 es rechazado.

\- \[ \] \*\*TASK-058\*\* — Crear `ConfiguracionRepository`

  Files: `app/repositories/ConfiguracionRepository.php`

  Notes: `obtener()` (devuelve la fila única, `id=1`), `actualizar($valor, $usuario_id)`. PDO prepared. La tabla tiene una sola fila (`id=1`).

\- \[ \] \*\*TASK-059\*\* — Crear `ConfiguracionController::index` y actualizar

  Files: `app/controllers/ConfiguracionController.php`, `app/views/admin/configuracion/index.php`

  Notes: Requiere rol `admin` + CSRF. Form: input único `cuota_ordinaria_usd`. Valida `> 0`. `UPDATE configuracion SET cuota_ordinaria_usd=:valor, actualizado_por=:uid, actualizado_en=NOW() WHERE id=1`.

\- \[ \] \*\*TASK-060\*\* — Usar `configuracion.cuota_ordinaria_usd` en `PagoController::subirComprobante`

  Files: `app/controllers/PagoController.php`

  Notes: Reemplazar cualquier uso de constante `CUOTA_ORDINARIA_USD` por `ConfiguracionRepository::obtener()->cuota_ordinaria_usd`.

\---

\## Phase 9 — Cierre

\*\*Goal:\*\* verificación final, documentación y despliegue.

\*\*Success Criteria:\*\*

1\. Setup bloqueado si ya existe admin.

2\. Todos los archivos `.php` pasan `php -l`.

3\. Acceso directo a `/app`, `/sql`, `/storage` devuelve 403.

4\. Manual de usuario existe en `docs/MANUAL_`[`USUARIO.md`](http://USUARIO.md).

5\. Deploy funcional: login + activación + subida de pago + confirmación + descarga de solvencia end-to-end.

\- \[ \] \*\*TASK-061\*\* — Verificar bloqueo de setup

  Files: `app/controllers/SetupController.php`

  Notes: Si existe al menos un admin, `?c=Setup&a=index` debe devolver 403. Probar.

\- \[ \] \*\*TASK-062\*\* — Auditoría de seguridad de código

  Files: todos los `.php`

  Notes: `php -l` en cada archivo. Revisar manualmente: todas las consultas usan PDO prepared. `htmlspecialchars()` en salidas de datos de usuario. `csrf_verify()` en todo POST. `auth.php` + `rol.php` en cada controlador. `acceso.php` en operaciones sobre viviendas. Sesión configurada correctamente. Sin `DELETE FROM`. Verificar que `ActivacionController` no revela si una cédula/email existe.

\- \[ \] \*\*TASK-063\*\* — Verificar `.htaccess` y denegación de acceso

  Files: `.htaccess`

  Notes: Probar en navegador que `/app/config/db.php`, `/sql/schema.sql`, `/storage/logs/error.log` devuelven 403. Probar que `public/index.php?c=Auth&a=login` funciona.

\- \[ \] \*\*TASK-064\*\* — Redactar Manual de Usuario (Markdown)

  Files: `docs/MANUAL_`[`USUARIO.md`](http://USUARIO.md)

  Notes: Secciones: admin (crear usuarios, configuración), junta (confirmar pagos, subir Debe-Haber, crear recaudaciones), usuario (activar cuenta con código, subir comprobante, ver estado de cuenta, descargar solvencia, ver Debe-Haber). Capturas de pantalla recomendadas.

\- \[ \] \*\*TASK-065\*\* — Deploy en hosting

  Files: —

  Notes: Subir archivos por FTP/panel. Ejecutar `schema.sql` + `seed_inicial.sql` en la BD del hosting. Configurar `config.php` y `.env` con credenciales de producción. Verificar `APP_ENV=production`. Probar login, setup, activación, pago de punta a punta.

\- \[ \] \*\*TASK-066\*\* — Checklist de entrega

  Files: `docs/CHECKLIST_`[`ENTREGA.md`](http://ENTREGA.md)

  Notes: Verificar que: (a) todos los casos de uso críticos funcionan, (b) el sistema es usable en móvil (Bootstrap responsive), (c) el Debe-Haber se visualiza bien, (d) las solvencias imprimen correctamente, (e) el [README.md](http://README.md) tiene instrucciones de instalación.

\---

\## Pendientes que afectan al roadmap

Los siguientes puntos están `[POR DEFINIR]` en [`AGENTS.md`](http://AGENTS.md) y `docs/`[`DATABASE.md`](http://DATABASE.md). \*\*No se implementan hasta decisión\*\*:

\- \*\*Hosting concreto\*\* → afecta TASK-065.

\- \*\*Distribución del código de activación por email\*\* → cuando se decida, insertar tareas para envío (la vía principal es la Junta con CSV exportado).

\- \*\*Comportamiento al desactivar `notificaciones_activas=0`\*\* → definir antes de TASK-042. Provisional: no generar ni mostrar.

\- \*\*Tamaño de página de paginación\*\* → definir antes de TASK-014. Provisional: 20 ítems.

\- \*\*Rate limiting en el flujo de activación\*\* → deuda técnica aceptada para el MVP. Documentar en `docs/`[`ARCHITECTURE.md`](http://ARCHITECTURE.md) sección de riesgos.

\---

\*\*Fin de [ROADMAP.md](http://ROADMAP.md)\*\*