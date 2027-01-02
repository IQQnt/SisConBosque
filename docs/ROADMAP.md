\# ROADMAP.md — Plan de construcción

\# Sistema Web de Registro de Pagos y Transparencia — Urbanización El Bosque

\# Se carga cuando el agente necesita saber qué construir a continuación.

**Status:** 67/78 tasks complete

**Current Phase:** Phase 9 — Cierre

\---

\## Tabla de progreso

| Phase | Tasks | Status | Completed |

| :--- | :--- | :--- | :--- |

| 0 — Fundación | 18/18 | Done | TASK-001, TASK-002, TASK-003, TASK-004, TASK-005, TASK-006, TASK-007, TASK-008, TASK-009, TASK-010, TASK-011, TASK-012, TASK-067, TASK-068, TASK-069, TASK-070, TASK-071, TASK-072 |

| 1 — Viviendas y accesos | 11/11 | Done | TASK-013, TASK-014, TASK-015, TASK-016, TASK-017, TASK-018, TASK-019, TASK-020, TASK-021, TASK-022, TASK-023 |

| 2 — Pagos | 12/12 | Done | TASK-024, TASK-025, TASK-026, TASK-027, TASK-028, TASK-029, TASK-030, TASK-031, TASK-032, TASK-033, TASK-034, TASK-035 |

| 3 — Consulta de estado de cuenta | 3/3 | Done | TASK-036, TASK-037, TASK-038 |

| 4 — Notificaciones | 4/4 | Done | TASK-039, TASK-040, TASK-041, TASK-042 |

| 5 — Debe-Haber | 4/4 | Done | TASK-043, TASK-044, TASK-045, TASK-046 |

| 6 — Recaudaciones extraordinarias | 6/6 | Done | TASK-047, TASK-048, TASK-049, TASK-050, TASK-051, TASK-052 |

| 7 — Gestión de usuarios | 5/5 | Done | TASK-053, TASK-054, TASK-055, TASK-056, TASK-057 |

| 8 — Configuración | 3/3 | Done | TASK-058, TASK-059, TASK-060 |

| 9 — Cierre | 1/12 | In progress | TASK-078 |

Estados válidos: `Not started` · `In progress` · `Ready for audit` · `Done`.

\---

\## Cómo usar este archivo

\### Protocolo de trabajo (codificador → auditor)

1\. **El codificador** implementa la tarea y **commitea con el formato de handoff** (ver abajo). **No marca el checkbox.**

2\. **El auditor** (profesor-IA) lee el commit (`git show HEAD`), verifica contra `docs/ARCHITECTURE.md`, `docs/DATABASE.md`, `AGENTS.md` y los Success Criteria de la fase.

3\. **Si el auditor aprueba**: marca `- [x]` en la tarea, actualiza la Tabla de progreso y el contador global, y commitea el `ROADMAP.md` actualizado.

4\. **Si el auditor rechaza**: escribe las razones en un nuevo commit o en el chat, el codificador corrige y commitea de nuevo. El auditor re-audita.

**Regla de oro:** el codificador NO marca su propio trabajo como completado. Solo el auditor marca el `[x]`. Ese es el candado de calidad.

\### Commit como handoff

Al terminar una tarea, el codificador commitea con este formato:

TASK-XXX: descripción breve de lo hecho

Files: archivo1.php, archivo2.php  
php -l: OK  
Notes: decisiones tomadas, [POR DEFINIR] encontrados, dependencias



\- \*\*Subject:\*\* `TASK-XXX: descripción breve` (una línea).

\- \*\*Body:\*\* `Files:` (qué se tocó), `php -l:` (resultado de la verificación de sintaxis), `Notes:` (lo que el auditor debe saber: decisiones, dudas, `[POR DEFINIR]`).

\- El auditor lee el commit con `git show HEAD` — ese es el handoff. \*\*No se crean archivos de handoff extra.\*\*

\### Otras reglas

\- No saltear tareas ni reordenar fases: cada una asume la anterior.

\- Antes de empezar una tarea, consultar `docs/ARCHITECTURE.md` y `docs/DATABASE.md` si la tarea toca arquitectura o datos.

\- Al completar, ejecutar `php -l` sobre cada archivo tocado antes de commitear.

\- Si la tarea revela un cambio de diseño (campo faltante, regla ambigua, decisión pendiente), \*\*detenerse y preguntar\*\*. No improvisar.

\- Las tareas están dimensionadas para ~15-45 min de agente cada una. Si una tarea excede ese tiempo, dividirla al momento de ejecutarla y anotarlo.

\- Los IDs son secuenciales y globales (no se reinician entre fases).

\- Si aparece una tarea nueva, usar el siguiente ID disponible al final (TASK-076, 077, …) sin insertar en el medio.

\---

\## Phase 0 — Fundación

\*\*Goal:\*\* el sistema arranca, conecta a BD, permite crear el admin inicial, activar cuentas por código, hacer login con los tres roles, y tiene la infraestructura base (whitelist, errores, migraciones, CI, seguridad).

\*\*Success Criteria (qué debe ser VERDADERO al cerrar la fase):\*\*

1\. `?c=Setup&a=index` crea el primer admin + fila única de `configuracion` en una BD limpia.

2\. Login con email, cédula y username funciona y redirige al dashboard correcto por rol.

3\. `?c=Auth&a=logout` destruye la sesión y redirige a login.

4\. `/app/config/db.php` devuelve 403 desde el navegador.

5\. `php -l` pasa en todos los archivos creados.

6\. Un usuario creado por carga masiva (`activo=0`, `password_hash=NULL`, `codigo_activacion_hash != NULL`) puede activar su cuenta con el código, crear su contraseña y luego iniciar sesión.

7\. Login con `activo=0` devuelve mensaje diferenciado ("Cuenta pendiente de activación" si hay código; "Cuenta desactivada" si no hay código).

8\. \*\*Login lockout\*\*: tras 5 intentos fallidos, el 6to intento (dentro de 15 min) devuelve "Cuenta bloqueada temporalmente".

9\. \*\*Sesión expirada\*\*: un GET a ruta protegida sin sesión redirige a login con flash "Tu sesión expiró" y guarda la URL original; tras login exitoso, redirige a esa URL.

10\. \*\*Vistas de error\*\*: `?c=RutaInexistente&a=x` devuelve 404 renderizado (no error PHP). `/app/config/db.php` desde navegador devuelve 403 renderizado.

11\. \*\*Whitelist de rutas\*\*: `?c=UsuarioRepository&a=listar` (clase no en whitelist) devuelve 404.

12\. \*\*Migraciones\*\*: `sql/schema.sql` y `sql/migrations/001_initial.sql` existen; `scripts/migrate.php` aplica pendientes y registra en `migraciones_aplicadas`.

13\. \*\*`sesion_version`\*\*: resetear contraseña de un usuario invalida su sesión activa en la siguiente petición.

14\. \*\*Método HTTP\*\*: `?c=Pago&a=confirmar` por GET devuelve 405.

\- [x] \*\*TASK-001\*\* — Crear `sql/schema.sql` con todas las tablas del modelo

  Files: `sql/schema.sql`

  Notes: InnoDB, utf8mb4_unicode_ci. Orden: usuarios, viviendas, recaudaciones, pagos, debe_haber, notificaciones, configuracion, accesos_vivienda, migraciones_aplicadas. FKs `ON DELETE RESTRICT ON UPDATE CASCADE`. Índices en FKs. `UNIQUE(usuario_id, vivienda_id)` en accesos_vivienda. `usuarios.password_hash` NULL (hasta activar), `usuarios.codigo_activacion_hash` NULL (tras activar), `usuarios.activo` DEFAULT 0 para carga masiva, `usuarios.intentos_fallidos` INT NOT NULL DEFAULT 0, `usuarios.bloqueado_hasta` DATETIME NULL, `usuarios.sesion_version` INT NOT NULL DEFAULT 1. `pagos.clave_unica` VARCHAR(50) UNIQUE NULL. `accesos_vivienda.request_id` CHAR(36) UNIQUE NULL. `recaudaciones.request_id` CHAR(36) UNIQUE NULL. `configuracion` single-row (id, cuota_ordinaria_usd, actualizado_por NOT NULL, actualizado_en NOT NULL). `migraciones_aplicadas (nombre VARCHAR(100) PK, aplicada_en DATETIME NOT NULL)`. Todos los campos y tipos según `docs/DATABASE.md` sección 4.

\- [x] \*\*TASK-002\*\* — Crear `app/config/db.php` con conexión PDO singleton

  Files: `app/config/db.php`

  Notes: PDO con `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES = false`. Credenciales leídas de `getenv()` (vía `env.php` + `config.php`). \*\*`$pdo->exec("SET time_zone = '+00:00'")` tras conectar.\*\* Manejo de excepción: log + `render_error(500)`.

\- [x] \*\*TASK-003\*\* — Crear `app/config/autoload.php`

  Files: `app/config/autoload.php`

  Notes: `spl_autoload_register`. Mapeo por sufijo: `*Controller` → `/app/controllers/`, `*Repository` → `/app/repositories/`, resto → `/app/models/`.

\- [x] \*\*TASK-004\*\* — Crear `app/config/env.php` + `app/config/config.php`

  Files: `app/config/env.php`, `app/config/config.php`

  Notes: `env.php`: loader de `/app/config/.env` (parsea `KEY=value`, ignora `#`, pobla `getenv()`/`$_ENV`). `config.php`: constantes no-secretas (`APP_NAME`, `STORAGE_PATH`, `CUOTA_ORDINARIA_USD` solo como fallback), llama a `env.php`. `APP_ENV` (`local`|`production`) controla `display_errors`.

\- [x] \*\*TASK-005\*\* — Crear `.htaccess` raíz

  Files: `.htaccess`

  Notes: RewriteRule todo a `public/index.php` con `!-f` y `!-d`. `Require all denied` para `/app`, `/sql`, `/storage`, `/scripts`. `Options -Indexes`. `php_flag display_errors Off` en producción. \*\*Security headers\*\*: `X-Frame-Options "DENY"`, `X-Content-Type-Options "nosniff"`, `Referrer-Policy "strict-origin-when-cross-origin"`, `Permissions-Policy "geolocation=(), microphone=(), camera=()"`, ``Content-Security-Policy "default-src 'self'; style-src 'self' ``[`https://cdn.jsdelivr.net`](https://cdn.jsdelivr.net)`; script-src 'self'"`.

\- [x] \*\*TASK-006\*\* — Crear `app/config/routes.php` + `public/index.php` (Front Controller)

  Files: `app/config/routes.php`, `public/index.php`

  Notes: `routes.php`: array \*\*method-aware\*\* `controlador => ['accion' => ['GET', 'POST']]` con todas las acciones planeadas (ver `docs/ARCHITECTURE.md` 5.1 para el contenido exacto). `index.php`: `date_default_timezone_set('UTC')` y configuración de sesión \*\*antes\*\* de `session_start()` según `docs/ARCHITECTURE.md` 5.4. Carga `autoload.php`, `env.php`, `config.php`, `db.php`, helpers. Lee `$_GET['c']` y `$_GET['a']`. \*\*Valida `c` y `a` contra whitelist; si no está permitida → `render_error(404)`. Valida `$_SERVER['REQUEST_METHOD']` contra los métodos permitidos; si no → `render_error(405)`.\*\* Instancia y llama. Captura excepciones no manejadas: `error_log` + `render_error(500)`.

\- [x] \*\*TASK-007\*\* — Crear `auth.php`, `rol.php`, `error.php` + 4 vistas de error

  Files: `app/helpers/auth.php`, `app/helpers/rol.php`, `app/helpers/error.php`, `app/repositories/UsuarioRepository.php`, `app/views/errors/403.php`, `app/views/errors/404.php`, `app/views/errors/405.php`, `app/views/errors/500.php`

  Notes: `auth.php`: `requerirSesion()` — si `$_SESSION['usuario_id']` no existe: si método es GET, guarda `$_SERVER['REQUEST_URI']` en `$_SESSION['redirect_after_login']`; en POST no guarda; flash "Tu sesión expiró. Inicia sesión de nuevo."; redirige a `?c=Auth&a=login`. \*\*Además, tras verificar sesión activa, llama a `UsuarioRepository::obtenerSesionVersion($usuario_id)` y compara con `$_SESSION['sesion_version']`; si no coincide (o el repo devuelve `null`) → `session_destroy()` + flash "Tu sesión expiró por cambio de contraseña" + redirect a login. Crea `app/repositories/UsuarioRepository.php` con SOLO ese método (TASK-053 lo amplía con el CRUD completo).\*\* `rol.php`: `requiereRol($roles_permitidos)` → si rol en sesión no está en array, `render_error(403)`. `error.php`: `render_error($code, $debug_info = null)` — `http_response_code($code)`, requiere `views/errors/{$code}.php`, `exit`. Vistas: navbar si hay sesión, standalone con link "Ir al login" si no; mensaje honesto sin stack trace; link "Volver al inicio" o "Volver a mi dashboard". En `500.php`: si `$debug_info` no es null (solo `APP_ENV=local`), mostrar clase, mensaje, archivo, línea en alert warning.

\- [x] \*\*TASK-008\*\* — Crear `flash.php`, `csrf.php`, `validation.php`, `format.php`, `request_id.php`

  Files: `app/helpers/flash.php`, `app/helpers/csrf.php`, `app/helpers/validation.php`, `app/helpers/format.php`, `app/helpers/request_id.php`

  Notes: `flash.php`: `flash_set/flash_get` sobre `$_SESSION['flash']`. `csrf.php`: `csrf_token()` (`random_bytes(32)` si no existe), `csrf_field()`, `csrf_verify()` (POST, `hash_equals()`; fallo → `render_error(403)` + log; token se regenera tras login exitoso). `validation.php`: `old_set($array)`, `old_get($key, $default = '')`, `old_clear()` sobre `$_SESSION['old']`. `format.php`: `format_fecha($datetime, $tz = 'America/Caracas')` y `format_fecha_corta($datetime, $tz = 'America/Caracas')` — convierten UTC → America/Caracas. `request_id.php`: `generar()` (UUID v4), `field()` (input hidden `name="_request_id"`).

\- [x] \*\*TASK-009\*\* — Crear `SetupController` y vista de setup inicial

  Files: `app/controllers/SetupController.php`, `app/views/setup/index.php`

  Notes: Si ya existe algún usuario con `rol='admin'` (`UsuarioRepository::existeAdmin()`), `render_error(403)`. Formulario: nombre, cédula, email, contraseña (Forma A: flash + redirect si error). Transacción: `UsuarioRepository::crear($datos)` (`rol='admin'`, `activo=1`, `password_hash`) + `ConfiguracionRepository::crear($datos)` (`id=1`, `cuota_ordinaria_usd=8.00`, `actualizado_por=<id del admin recién creado>`, `actualizado_en=NOW()`). Redirige a login. \*\*Expande `UsuarioRepository` (creado en TASK-007) con `existeAdmin()` y `crear()`. Crea `ConfiguracionRepository` con solo `crear()`; TASK-058 lo expande.\*\*

\- [x] \*\*TASK-010\*\* — Crear `AuthController` (login + logout) y vista login

  Files: `app/controllers/AuthController.php`, `app/views/auth/login.php`

  Notes: `UsuarioRepository::obtenerParaLogin($identifier)` (expande UsuarioRepository; query `SELECT * FROM usuarios WHERE email=:id OR cedula=:id OR username=:id LIMIT 2`, devuelve fila o `null`). Si 1 fila:

  \- \*\*Si `bloqueado_hasta > NOW()`\*\* → "Cuenta bloqueada temporalmente. Intenta de nuevo en X minutos." (NO ejecuta `password_verify()`)

  \- `password_hash IS NULL` o (`activo=0` y `codigo_activacion_hash != NULL`) → "Cuenta pendiente de activación. Revisa tu código de activación." (NO cuenta como intento fallido)

  \- `activo=0` sin código → "Cuenta desactivada. Contacta al administrador." (NO cuenta como intento fallido)

  \- `password_verify()` falla → \*\*incrementa `intentos_fallidos`. Si ≥5: `bloqueado_hasta = NOW() + 15 min`, `intentos_fallidos = 0`.\*\* Devuelve "Credenciales inválidas" (genérico).

  \- Si `password_verify()` OK → reset `intentos_fallidos=0`, `bloqueado_hasta=NULL`. `session_regenerate_id(true)`. Guarda `usuario_id`, `rol`, `nombre`, \*\*`sesion_version`\*\*. \*\*Si `$_SESSION['redirect_after_login']` existe (validado con regex `^(\/|\?)`), redirige ahí; si no, dashboard según rol. Limpia la variable.\*\*

  \- Si `num_rows === 0` → "Credenciales inválidas" (genérico).

  Logout destruye sesión y redirige a login. Link "Activar cuenta" visible en login → `?c=Activacion&a=index`. \*\*Expande `UsuarioRepository` (de TASK-007) con `obtenerParaLogin()`.\*\*

\- [x] \*\*TASK-011\*\* — Crear `DashboardController` y 3 vistas placeholder

  Files: `app/controllers/DashboardController.php`, `app/views/admin/dashboard.php`, `app/views/junta/dashboard.php`, `app/views/usuario/dashboard.php`

  Notes: Cada vista muestra el nombre del usuario y un layout mínimo con navbar (Bootstrap). Contenido placeholder por ahora. Nota: "Mi vivienda" link se añade en TASK-046 (Phase 5).

\- [x] \*\*TASK-012\*\* — Crear `sql/seed_inicial.sql` (carga masiva de propietarios y viviendas)

  Files: `sql/seed_inicial.sql` (o `scripts/carga_masiva.php` si se prefiere PHP CLI para leer CSV)

  Notes: Script que lee un CSV (proporcionado por la junta, convertido desde Excel) con columnas: `codigo_vivienda`, `cedula_propietario`, `nombre_propietario`, `email_propietario`. Por cada fila, en transacción: (1) `INSERT usuarios` (`rol='usuario'`, `cedula`, `nombre`, `email`, `password_hash=NULL`, `activo=0`, `codigo_activacion_hash=<hash SHA-256 de 8 hex chars>`); (2) `INSERT viviendas` (`codigo`, `propietario_id=<id>`, `activa=1`, `creado_en=NOW()`); (3) `INSERT accesos_vivienda` (`usuario_id=<id>`, `vivienda_id=<id>`, `tipo='titular'`, `activo=1`, `creado_por=<admin del setup>`). NO insertar `configuracion` (ya lo hace TASK-009). Exportar CSV aparte con `cedula, codigo_activacion` (texto plano) para la junta. Reportar filas con error y abortar. \*\*Excepción script CLI\*\*: SQL directo (INSERT/UPDATE) permitido en /scripts/carga_masiva.php o /sql/seed_inicial.sql.

\- [x] \*\*TASK-067\*\* — Crear `ActivacionController::index` y vista `activar_cuenta.php`

  Files: `app/controllers/ActivacionController.php`, `app/views/auth/activar_cuenta.php`

  Notes: Público (sin sesión). Form: cédula o email + código de activación (8 hex chars uppercase). Layout público (sin navbar). Link en login (TASK-070). `Activacion` ya debe estar en whitelist de `routes.php` (TASK-006).

\- [x] \*\*TASK-068\*\* — Crear `ActivacionController::verificarCodigo` (POST)

  Files: `app/controllers/ActivacionController.php`

  Notes: Requiere CSRF. Busca usuario por cédula o email. Verifica: `activo=0` + `codigo_activacion_hash != NULL` + `hash_equals(hash('sha256', $codigo_ingresado), $codigo_activacion_hash)`. Si OK: `$_SESSION['activacion_usuario_id'] = $usuario['id']` y redirige a `?c=Activacion&a=crearPassword`. Si falla: mensaje genérico "Credenciales de activación inválidas" (no revelar si la cédula existe). Si usuario ya activo (`activo=1`): "Esta cuenta ya está activada. Ingresa aquí →" (link a login).

\- [x] \*\*TASK-069\*\* — Crear `ActivacionController::crearPassword` y vista `crear_password.php`

  Files: `app/controllers/ActivacionController.php`, `app/views/auth/crear_password.php`

  Notes: Requiere `$_SESSION['activacion_usuario_id']`. **Revalida estado pendiente**: `UsuarioRepository::obtenerPorId($usuario_id)` (método mínimo) → debe devolver usuario con `activo=0` y `codigo_activacion_hash != NULL`. Si no existe o no está pendiente → limpiar sesión + flash + redirect a `?c=Activacion&a=index`. Form: contraseña + confirmar. Valida coincidencia y longitud mínima (8) en servidor. **`UsuarioRepository::activarCuenta($id, $password_hash): bool` con `WHERE id=:id AND activo=0 AND codigo_activacion_hash IS NOT NULL`** (retorna `rowCount() > 0`). Si retorna false (race: alguien más activó) → limpiar sesión + flash error + redirect a index, NO mostrar éxito. Si retorna true → limpiar sesión + flash éxito + redirect a `?c=Auth&a=login`. En todos los casos (éxito y fallo), limpiar `$_SESSION['activacion_usuario_id']` antes de redirigir. Muestra "¡Cuenta activada! Ingresa aquí →" con link a `?c=Auth&a=login`.

\- [x] \*\*TASK-070\*\* — Agregar link "Activar cuenta" en `app/views/auth/login.php`

  Files: `app/views/auth/login.php`

  Notes: Link público visible siempre. Texto: "¿Primera vez? Activa tu cuenta con tu código" → `?c=Activacion&a=index`.

\- [x] \*\*TASK-071\*\* — Test end-to-end del flujo de activación

  Files: (verificación manual; documentar en `docs/MANUAL_USUARIO.md` cuando exista)

  Notes: (1) Ejecutar carga masiva con un CSV de prueba; (2) verificar que el usuario queda con `activo=0`, `password_hash=NULL`, `codigo_activacion_hash != NULL`; (3) ir a `?c=Activacion&a=index`; (4) ingresar cédula + código; (5) crear contraseña; (6) verificar `activo=1`, `password_hash != NULL`, `codigo_activacion_hash=NULL`; (7) login funciona. Documentar resultado en `Notes` del commit.

- [x] **TASK-072** — Crear `sql/migrations/001_initial.sql` + `scripts/migrate.php`

  Files: `sql/migrations/001_initial.sql`, `scripts/migrate.php`

  Notes: `001_initial.sql`: copia exacta de `sql/schema.sql` (con tabla `migraciones_aplicadas` incluida). `migrate.php`: CLI que lee `.env`, conecta a BD, lista `sql/migrations/*.sql` ordenados numéricamente. **Robustez obligatoria**: (1) arranque limpio sin tabla `migraciones_aplicadas` → `SHOW TABLES LIKE 'migraciones_aplicadas'`; si no existe, `$aplicadas = []` (la tabla la crea `001_initial.sql`, que es lo que el runner aplica → huevo-y-gallina). (2) DDL de MySQL cierra la transacción activa (commit implícito) → `if ($pdo->inTransaction())` antes de `commit()` y `rollBack()` (no se puede hacer tx real de DDL en MySQL; si una migración falla a la mitad, el admin debe DROP manual). (3) INSERT en `migraciones_aplicadas` con PDO prepared. Reporta cuántas aplicó. Idempotente en segundas ejecuciones. Uso: `php scripts/migrate.py`. Ver `docs/ARCHITECTURE.md` 5.17. **Excepción script CLI**: SQL directo permitido (aplica sql/migrations/*.sql).

---

\## Phase 1 — Viviendas y accesos

\*\*Goal:\*\* el admin gestiona viviendas; al crear una vivienda se crea automáticamente el acceso titular; un titular puede crear accesos de inquilino; el dashboard del usuario muestra sus viviendas.

\*\*Success Criteria:\*\*

1\. Admin crea una vivienda y se crea automáticamente el acceso titular para el propietario.

2\. Titular crea acceso de inquilino y ve las credenciales una sola vez.

3\. Titular revoca acceso y el inquilino pierde acceso inmediatamente.

4\. Usuario con >1 vivienda ve selector; con 1 vivienda la ve directo.

5\. Inquilino solo ve la vivienda que le fue asignada (no las del propietario).

6\. \*\*Crear acceso de inquilino con doble clic no genera dos usuarios/accesos\*\* (request_id UNIQUE).

\- [x] \*\*TASK-013\*\* — Crear `ViviendaRepository`

  Files: `app/repositories/ViviendaRepository.php`

  Notes: `listar()`, `obtenerPorId($id)`, `crear($datos)`, `actualizar($id, $datos)`, `obtenerPorUsuario($usuario_id)` (JOIN con `accesos_vivienda.activo=1`). PDO prepared.

\- [x] \*\*TASK-014\*\* — Crear `ViviendaController::listar` y vista `admin/viviendas/index`

  Files: `app/controllers/ViviendaController.php`, `app/views/admin/viviendas/index.php`

  Notes: Requiere rol `admin`. Listado con paginación. Bootstrap table.

\- [x] \*\*TASK-015\*\* — Crear `ViviendaController::crear` (transacción con acceso titular)

  Files: `app/controllers/ViviendaController.php`, `app/views/admin/viviendas/form.php`

  Notes: Requiere rol `admin` + CSRF. Transacción: `ViviendaRepository::crear($datos)` + `AccesoViviendaRepository::crear($datos)` (`tipo='titular'`, `activo=1`, `creado_por=sesión`). Valida código único. \*\*Crea `AccesoViviendaRepository` con solo `crear()`; TASK-017 lo expande.\*\*

\- [x] \*\*TASK-016\*\* — Crear `ViviendaController::editar`

  Files: `app/controllers/ViviendaController.php`

  Notes: Requiere rol `admin` + CSRF. Permite cambiar código, `propietario_id`, `activa`. Reutiliza form de TASK-015.

\- [x] \*\*TASK-017\*\* — Crear `AccesoViviendaRepository`

  Files: `app/repositories/AccesoViviendaRepository.php`

  Notes: \*\*Expande `AccesoViviendaRepository` (creado en TASK-015 con solo `crear()`) con `obtenerActivo($usuario_id, $vivienda_id)`, `listarPorVivienda($vivienda_id)`, `revocar($id)`. Conservar `crear($datos)` existente.\*\* PDO prepared.

\- [x] \*\*TASK-018\*\* — Crear `app/helpers/acceso.php`

  Files: `app/helpers/acceso.php`

  Notes: `requerirAccesoVivienda($usuario_id, $vivienda_id)` devuelve `render_error(403)` si no existe registro con `activo=1`.

\- [x] \*\*TASK-019\*\* — Crear `AccesoViviendaController::crearInquilino`

  Files: `app/controllers/AccesoViviendaController.php`, `app/views/usuario/gestionar_accesos.php`

  Notes: Requiere `accesos_vivienda.tipo='titular'` (cualquier rol) o `rol='admin'`. Genera `username` único + contraseña aleatoria + \*\*`request_id` (UUID v4)\*\*. Transacción: `UsuarioRepository::crear($datos)` (`rol='usuario'`, `username`, `password_hash`, `activo=1`) + `AccesoViviendaRepository::crear($datos)` (`tipo='inquilino'`, `activo=1`, `creado_por=sesión`, `request_id=UUID`). \*\*Si el INSERT de `accesos_vivienda` choca con UNIQUE (`request_id` o `(usuario_id, vivienda_id)`) → rollback + redirect a éxito (operación ya ejecutada).\*\* Muestra credenciales UNA SOLA VEZ. (Ambos repos ya existen: UsuarioRepository de TASK-007/009/010; AccesoViviendaRepository de TASK-015/017.)

\- [x] \*\*TASK-020\*\* — Crear `AccesoViviendaController::revocar`

  Files: `app/controllers/AccesoViviendaController.php`

  Notes: Requiere titular (cualquier rol con `accesos_vivienda.tipo='titular'`) o admin + CSRF. Transacción: `AccesoViviendaRepository::revocar($id)` (existe de TASK-017) + `UsuarioRepository::desactivar($id)` (expande UsuarioRepository; TASK-053 lo completa).

\- [x] \*\*TASK-021\*\* — Crear vista `usuario/gestionar_accesos`

  Files: `app/views/usuario/gestionar_accesos.php`

  Notes: Lista de accesos actuales de una vivienda. Botón "Crear acceso de inquilino". Botón "Revocar" por cada acceso inquilino activo. Modal con credenciales generadas (copiar). Incluir `request_id::field()` en el form de crear.

\- [x] \*\*TASK-022\*\* — Dashboard del usuario: selector de viviendas

  Files: `app/controllers/DashboardController.php`, `app/views/usuario/dashboard.php`

  Notes: Consulta viviendas con `accesos_vivienda.activo=1`. Si 1: la muestra. Si >1: selector. Guarda vivienda seleccionada en sesión (`$_SESSION['vivienda_actual']`).

\- [x] \*\*TASK-023\*\* — Dashboard de la Junta: placeholder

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

8\. \*\*Doble clic en Confirmar\*\*: el segundo request devuelve "Este pago ya fue procesado" (no crea segunda notificación). Verificado con `UPDATE ... WHERE estado='pendiente'`.

9\. \*\*Doble clic en Subir comprobante ordinario\*\*: el segundo request devuelve "Ya tienes un pago pendiente o aprobado para este período" (clave_unica UNIQUE).

10\. \*\*Validación Forma B\*\*: si falta un campo, el form se re-renderiza con errores por campo y el input preservado.

11\. \*\*Solvencia\*\*: fechas mostradas en hora Venezuela (no UTC). Verificar con un pago subido a las 22:00 hora Venezuela.

\- [x] \*\*TASK-024\*\* — Crear `PagoRepository`

  Files: `app/repositories/PagoRepository.php`

  Notes: `crear($datos)`, `obtenerPorId($id)`, `existeAprobadoOrdinario($vivienda_id, $periodo)`, `listarPendientes()`, `listarPendientesPorRecibidoPor($usuario_id)`, `listarPorVivienda($vivienda_id, $periodo_anio)`, `actualizarEstado($id, $estado, $extra)` (con `WHERE estado='pendiente'`), `contarPorEstado`. PDO prepared.

\- [x] \*\*TASK-025\*\* — Crear `app/helpers/tasa.php`

  Files: `app/helpers/tasa.php`

  Notes: `obtenerTasaOficial()` con cURL a [`https://ve.dolarapi.com/v1/dolares/oficial/ultimo`](https://ve.dolarapi.com/v1/dolares/oficial/ultimo`). Timeout 5s. Devuelve `promedio` o `null`. Manejo de excepciones.

\- [x] \*\*TASK-026\*\* — Crear `app/helpers/upload.php` (validador y guardador)

  Files: `app/helpers/upload.php`

  Notes: `validarYGuardar($file, $subcarpeta)`: valida MIME real (finfo) + extensión + tamaño ≤5 MB. Genera nombre aleatorio. Mueve a `/storage/{subcarpeta}/{nombre}`. Devuelve ruta relativa o error.

\- [x] \*\*TASK-027\*\* — Crear public/archivo.php (proxy de uploads)

  Files: public/archivo.php

  Notes: Endpoint de acceso directo (no pasa por index.php — .htaccess permite archivos reales con !-f). \*\*Bootstrap propio\*\*: date_default_timezone_set('UTC'), session config (mismos flags que index.php), session_start(), require autoload/env/config/db/helpers (auth, error, repos). \*\*Sesión obligatoria\*\*: sin `$_SESSION['usuario_id']` → `render_error(403)` (NO redirect a login — endpoint de archivos). \*\*Validar `sesion_version` contra BD\*\* (DA-15): `UsuarioRepository::obtenerSesionVersion($_SESSION['usuario_id'])` debe coincidir con `(int)$_SESSION['sesion_version']`; si no existe o no coincide → limpiar sesión (mismo patrón que auth.php: `$_SESSION = []`, eliminar cookie si `session.use_cookies`, `session_destroy()`) + `render_error(403)`. \*\*Contrato URL\*\*: `?tipo=pago|debe_haber&id=X` (whitelist estricta de tipo + id entero positivo; si no → 404). \*\*Resolución del recurso\*\*: `PagoRepository::obtenerPorId($id)` / `DebeHaberRepository::obtenerPorId($id)`; si no existe o el campo de archivo es NULL → 404. \*\*Autorización por recurso\*\*: pago → usuario con `AccesoViviendaRepository::obtenerActivo($usuario_id, $vivienda_id)` !== null, o rol `junta`, o rol `admin`; si no → 403. Debe-Haber → cualquier usuario autenticado. \*\*Anti path-traversal\*\*: regex `#^(comprobantes|debe_haber)/[a-f0-9]{32}\.(jpg|jpeg|png|pdf)$#` sobre el archivo_url + `realpath()` debe estar bajo `STORAGE_PATH` + `is_file()`/`is_readable()`. \*\*MIME verificado\*\* con `finfo_file()` contra la extensión (si contradice → 404); nunca confiar en `$file['type']`. \*\*Headers\*\*: Content-Type correcto (application/pdf, image/jpeg, image/png), Content-Disposition: inline, Content-Length, Cache-Control: private, no-store, X-Content-Type-Options: nosniff. \*\*Servir\*\*: `readfile($ruta_full)` + `exit`. \*\*Try/catch Throwable\*\*: todo el flujo de negocio (validación → sesion_version → autorización → MIME → readfile) dentro de try/catch; en catch: `error_log` con clase/mensaje/archivo/línea + `render_error(500, $debug)` donde `$debug` solo si `APP_ENV === 'local'` (formato `class/message/file/line` — coincide con 500.php). Bootstrap FUERA del try (si falla, no hay helpers para render_error). Sin SQL en archivo.php (todo en repositorios). Sin CSRF (GET, solo lectura). \*\*Crea `DebeHaberRepository` mínimo con `obtenerPorId(int $id): ?array`\*\* (TASK-043 lo amplía con `upsert`, `listarTodos`, etc.).

\- [x] \*\*TASK-028\*\* — Crear PagoController::subirComprobante (form + POST)

  Files: app/controllers/PagoController.php, app/views/usuario/subir_comprobante.php, app/repositories/UsuarioRepository.php, app/repositories/RecaudacionRepository.php

  Notes: Requiere accesos_vivienda.activo=1 (cualquier rol) + CSRF. \*\*Forma B: validación por campo + preservar input con old_set/old_get; errores con flash_set('errores', ...). HTML5 (required, type="number", maxlength) + PHP re-valida.\*\* Form: vivienda (solo sus accesos activos), tipo, período, monto USD, tasa (precargada desde tasa.php, editable), monto Bs (calculado en PHP = monto_usd × tasa, no confiar en el form), referencia (últimos 4, regex ^\\d{4}$), banco, método, comprobante, "Recibido por" (solo si efectivo), \*\*fecha_pago (input type="date", columna NOT NULL en pagos)\*\*. \*\*Si tipo='ordinario': setea clave_unica = "O-{vivienda_id}-{periodo}". Si extraordinario: clave_unica = NULL.\*\* Transacción: PagoRepository::crear($datos) + NotificacionRepository::crear(...) (todos junta si transferencia/pago móvil; solo recibido_por si efectivo). \*\*Si el INSERT choca con UNIQUE (clave_unica) → rollback + flash "Ya tienes un pago pendiente o aprobado para este período."\*\* Redirige con flash. \*\*Expande `UsuarioRepository` (existente) con `listarPorRol('junta')` (método mínimo nuevo, para dropdown "Recibido por" si metodo='efectivo'). Crea `RecaudacionRepository` mínimo con `listarActivas()` (método mínimo nuevo, para selector de recaudaciones si tipo='extraordinario'; TASK-047/051 lo amplían).\*\*

\- [x] \*\*TASK-029\*\* — Crear `NotificacionRepository` (métodos base)

  Files: `app/repositories/NotificacionRepository.php`

  Notes: `crear($usuario_id, $tipo, $mensaje)`, `crearParaUsuarios($usuario_ids, $tipo, $mensaje)`, `listarPorUsuario($usuario_id)`, `contarNoLeidas($usuario_id)`, `marcarLeida($id, $usuario_id)`. PDO prepared.

\- [x] \*\*TASK-030\*\* — Crear `PagoController::confirmar` (transacción + UPDATE condicional)

  Files: `app/controllers/PagoController.php`

  Notes: Requiere rol `junta` + CSRF. Valida: si `metodo='efectivo'` y `recibido_por != sesión` → `render_error(403)`. Genera `solvencia_codigo = 'EB-' . date('Y') . '-' . str_pad($id, 6, '0', STR_PAD_LEFT)`. \*\*`PagoRepository::actualizarEstado($id, 'aprobado', ['confirmado_por' => ..., 'confirmado_en' => ..., 'solvencia_codigo' => ...])` — el repo hace el UPDATE con `WHERE id=:id AND estado='pendiente'` internamente y devuelve `rowCount()`. Si `rowCount() === 0` → rollback + flash "Este pago ya fue procesado por otro miembro de la Junta" (sin notificación). Si `rowCount() === 1` → `INSERT notificaciones` (usuario que subió, tipo `pago_confirmado`). Commit.\*\* Redirige con flash.

\- [x] \*\*TASK-031\*\* — Crear `PagoController::rechazar` (transacción + UPDATE condicional)

  Files: `app/controllers/PagoController.php`

  Notes: Requiere rol `junta` + CSRF. Valida `motivo_rechazo` no vacío. \*\*`PagoRepository::actualizarEstado($id, 'rechazado', ['motivo_rechazo' => ..., 'clave_unica' => null])` — el repo hace el UPDATE con `WHERE id=:id AND estado='pendiente'` internamente. Si `rowCount() === 0` → rollback + flash "Este pago ya fue procesado". Si `rowCount() === 1` → `INSERT notificaciones` (usuario que subió, tipo `pago_rechazado`). Commit.\*\* Redirige con flash.

\- [x] \*\*TASK-032\*\* — Crear vista `junta/pagos_pendientes`

  Files: `app/views/junta/pagos_pendientes.php`

  Notes: Cola de pagos pendientes. Si el usuario en sesión es junta: filtra por `recibido_por = sesión` si `metodo='efectivo'`, sino muestra todos. Columnas: vivienda, propietario, tipo, período, monto USD, método, fecha de subida (formateada con `format_fecha_corta()`). Botón "Ver detalle".

\- [x] \*\*TASK-033\*\* — Crear vista `junta/pago_detalle`

  Files: `app/views/junta/pago_detalle.php`

  Notes: Requiere rol `junta`. \*\*Validar visibilidad\*\*: obtener el pago (`PagoRepository::obtenerPorId($id)`) y verificar que cumpla la misma regla de la cola: si `metodo='efectivo'` → `recibido_por === $_SESSION['usuario_id']`; si no → 403. Transferencia/pago_movil → cualquier junta puede ver. Detalle completo: vivienda, propietario, tipo, período, montos (USD/Bs/tasa), referencia, banco, método, comprobante (\*\*link a `archivo.php?tipo=pago&id={pago_id}`\*\* — el proxy valida sesión + autorización), usuario que subió (con `format_fecha()`), "Recibido por". \*\*Formularios POST con CSRF\*\*: "Confirmar" (a `?c=Pago&a=confirmar`) y "Rechazar" (a `?c=Pago&a=rechazar` con textarea `motivo_rechazo` obligatorio ≤255). \*\*Errores de validación de motivo (vacío/largo) se muestran junto al textarea\*\* (no solo flash arriba — el auditor lo señaló en TASK-031). Deshabilitar botón al enviar (JS UX). `htmlspecialchars()` en todo.

\- [x] \*\*TASK-034\*\* — Crear `SolvenciaController::ver` y vista imprimible

  Files: `app/controllers/SolvenciaController.php`, `app/views/solvencias/solvencia.php`

  Notes: Requiere sesión activa + acceso a la vivienda del pago (cualquier rol con `accesos_vivienda.activo=1`) o junta/admin. Muestra: código de solvencia, período, monto USD, monto Bs, fecha de pago (con `format_fecha_corta()`), referencia, nombre del propietario (desde `viviendas.propietario_id`), código de vivienda, "Confirmado por: [nombre]" (desde `pagos.confirmado_por`). CSS `@media print` para impresión limpia.

- [x] **TASK-035** — Botón "Descargar solvencia" en `junta/pago_detalle`

  Files: `app/views/junta/pago_detalle.php`

  Notes: En la vista de detalle de pago, agregar el botón/link "Descargar solvencia" (o "Ver solvencia") **solo si `pago.estado === 'aprobado'` y `pago.solvencia_codigo` no vacío**. Link a `?c=Solvencia&a=ver&pago_id={pago_id}`. La descarga es la vista imprimible (el usuario usa "Imprimir → Guardar como PDF" del navegador). Si el pago está pendiente o rechazado, NO mostrar el botón (o mostrarlo deshabilitado con leyenda "Pendiente de aprobación"). Mantener el resto de la vista intacto. `htmlspecialchars()` en el link.

  **Nota:** la parte de `usuario/estado_cuenta.php` mencionada en la versión original de TASK-035 queda cubierta por TASK-037 ("link 'Ver solvencia' si pagado"). No tocar ese archivo en esta task (no existe aún).

\---

\## Phase 3 — Consulta de estado de cuenta

\*\*Goal:\*\* el usuario ve los 12 meses del año de su vivienda con estado (pagado / pendiente / adeudado / no aplica) y puede acceder a la solvencia de los meses pagados.

\*\*Success Criteria:\*\*

1\. Usuario ve los 12 meses del año con estado correcto por mes.

2\. Clic en mes pagado muestra la solvencia.

3\. Selector de vivienda si el usuario tiene >1.

4\. Usuario sin acceso a vivienda solicitada → 403 (renderizado).

5\. Meses anteriores al mes de inicio de cobro (calculado en PHP desde `viviendas.creado_en`) se muestran como "no aplica" (badge gris), no como adeudado.

6\. Un admin/junta que es titular de una vivienda puede consultar su estado de cuenta (link "Mi vivienda" en su dashboard).

7\. \*\*Fechas en la vista\*\*: `fecha_pago` se muestra como fecha local (DATE, sin timezone). `creado_en` (si se muestra) se convierte de UTC a America/Caracas con `format_fecha()`.

\- [x] \*\*TASK-036\*\* — Crear `SolvenciaController::estadoCuenta`

  Files: `app/controllers/SolvenciaController.php`

  Notes: Requiere sesión activa + `accesos_vivienda.activo=1` (cualquier rol) sobre la vivienda. Toma vivienda de `$_SESSION['vivienda_actual']` o `$_GET['vivienda_id']` (validando acceso). Consulta pagos del año en curso. \*\*Calcula el mes de inicio de cobro en PHP\*\*: `(new DateTime($vivienda['creado_en'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('America/Caracas'))->format('Y-m')`. \*\*No usar `DATE_FORMAT` de MySQL ni `CONVERT_TZ`.\*\* Construye array de 12 meses con estado: `pagado` (aprobado), `pendiente` (pendiente), `adeudado` (sin pago), `no aplica` (mes anterior al inicio de cobro).

\- [x] \*\*TASK-037\*\* — Crear vista `usuario/estado_cuenta`

  Files: `app/views/usuario/estado_cuenta.php`

  Notes: Grid de 12 meses (enero a diciembre). Cada mes: nombre, estado (badge de color; `no aplica` en gris), link "Ver solvencia" si pagado. Selector de vivienda si el usuario tiene >1. Selector de año (opcional, default año actual). Fechas con `format_fecha_corta()`.

\- [x] \*\*TASK-038\*\* — Integrar link "Estado de cuenta" en dashboard del usuario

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

\- [x] \*\*TASK-039\*\* — Crear `NotificacionController::listar` y vista

  Files: `app/controllers/NotificacionController.php`, `app/views/notificaciones/index.php`

  Notes: Requiere sesión. Lista notificaciones del usuario en sesión ordenadas por fecha descendente. Paginación. Marca visual si `leida=0`. Fechas con `format_fecha()`.

\- [x] \*\*TASK-040\*\* — Crear `NotificacionController::marcarLeida`

  Files: `app/controllers/NotificacionController.php`

  Notes: Requiere sesión + CSRF (`requerirSesion()` + `csrf_verify()`). Valida `id` POST como entero positivo (404 si no). **Llama a `NotificacionRepository::marcarLeida($id, $_SESSION['usuario_id'])`** (ya existe de TASK-029 — UPDATE condicional `WHERE id=:id AND usuario_id=:uid AND leida=0`, retorna bool; nunca acepta `usuario_id` del POST). **Idempotente**: si el repo devuelve false (ya leída, o no pertenece al usuario, o no existe) → flash informativo ("Notificación no encontrada o ya marcada como leída") + redirect a `?c=Notificacion&a=listar`. Si devuelve true → flash éxito ("Notificación marcada como leída") + redirect a listar. PRG. Sin SQL en el controller.

\- [x] \*\*TASK-041\*\* — Hooks de notificación en `PagoController`

  Files: `app/controllers/PagoController.php`

  Notes: En `subirComprobante`: crear notificación a junta (todos o solo `recibido_por` si efectivo). En `confirmar`: notificar al usuario que subió (`pago_confirmado`). En `rechazar`: notificar al usuario que subió (`pago_rechazado`). Ya estaban mencionados en TASK-028/030/031; verificar que estén implementados.

\- [x] \*\*TASK-042\*\* — Contador de no leídas en navbar

  Files: `app/views/layouts/navbar.php` (o el layout correspondiente)

  Notes: Badge con `contarNoLeidas($_SESSION['usuario_id'])`. Solo visible si `notificaciones_activas=1`. Link a `?c=Notificacion&a=listar`.

\---

\## Phase 5 — Debe-Haber (transparencia)

\*\*Goal:\*\* la Junta sube el Debe-Haber mensual (imagen o PDF); todos los usuarios autenticados lo visualizan.

\*\*Success Criteria:\*\*

1\. Junta sube Debe-Haber y queda disponible para todos los usuarios autenticados.

2\. Cualquier usuario autenticado lo visualiza (imagen renderizada o PDF embebido).

3\. Re-subida del mismo período sobrescribe el registro y el archivo (upsert atómico).

4\. Formato inválido (no JPG/PNG/PDF) o tamaño >5 MB es rechazado.

\- [x] \*\*TASK-043\*\* — Crear `DebeHaberRepository`

  Files: `app/repositories/DebeHaberRepository.php`

  Notes: `obtenerPorPeriodo($periodo)`, `listarTodos()`, `upsert($datos)` (INSERT ... ON DUPLICATE KEY UPDATE). PDO prepared.

\- [x] \*\*TASK-044\*\* — Crear `DebeHaberController::subir` y vista

  Files: `app/controllers/DebeHaberController.php`, `app/views/junta/subir_debe_haber.php`

  Notes: Requiere rol `junta` + CSRF. Form: período (YYYY-MM) + archivo. Usa `upload.php` con subcarpeta `debe_haber`. Determina `tipo` ('imagen' | 'pdf') según MIME real. \*\*Upsert atómico\*\*: `DebeHaberRepository::upsert($datos)` (usa `INSERT ... ON DUPLICATE KEY UPDATE` internamente). `debe_haber.periodo` es UNIQUE. Re-subida del mismo período sobrescribe registro y archivo. Redirige con flash.

\- [x] \*\*TASK-045\*\* — Crear `DebeHaberController::ver` y vista transparencia

  Files: `app/controllers/DebeHaberController.php`, `app/views/usuario/transparencia.php`

  Notes: Requiere sesión. Selector de período (YYYY-MM). Muestra el documento del período: si es imagen → `<img>`, si es PDF → `<iframe>` o `<embed>`. Link de descarga. Mensaje si no existe.

\- [x] \*\*TASK-046\*\* — Links "Transparencia" y "Mi vivienda" en dashboards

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

5\. \*\*Crear recaudación con doble clic no genera dos recaudaciones\*\* (request_id UNIQUE).

\- [x] \*\*TASK-047\*\* — Crear `RecaudacionRepository`

  Files: `app/repositories/RecaudacionRepository.php`

  Notes: `crear($datos)` (incluye `request_id`), `listarActivas()`, `listarTodas()`, `obtenerPorId($id)`, `cerrar($id)`. PDO prepared.

\- [x] \*\*TASK-048\*\* — Crear `RecaudacionController::crear` y vista

  Files: `app/controllers/RecaudacionController.php`, `app/views/junta/recaudaciones/form.php`

  Notes: Requiere rol `junta` + CSRF. Form: título, descripción, monto USD, fecha límite. Valida `monto_usd > 0` y `fecha_limite` futura. \*\*Genera `request_id` (UUID v4).\*\* Transacción: `RecaudacionRepository::crear($datos)` + `NotificacionRepository::crear(...)` (usuarios con acceso activo, tipo `recaudacion_nueva`). \*\*Si el INSERT choca con UNIQUE (`request_id`) → rollback + redirect a éxito (operación ya ejecutada).\*\* Incluir `request_id::field()` en el form. Aclaración de auditoría: en el commit aprobado de TASK-048 el redirect es a `?c=Recaudacion&a=crear`; TASK-049 lo actualiza a `?c=Recaudacion&a=listar`.

\- [x] \*\*TASK-049\*\* — Crear `RecaudacionController::listar` (y `cerrar`) y vista

  Files: `app/controllers/RecaudacionController.php`, `app/views/junta/recaudaciones/index.php`

  Notes: Requiere rol `junta`. Listado de recaudaciones con estado (`RecaudacionRepository::listarTodas()`). Botón "Cerrar" para las activas (form POST con CSRF). \*\*Incluye `RecaudacionController::cerrar()`\*\* (ruta `Recaudacion::cerrar` ya whitelistea POST): `requerirSesion()` + `requiereRol(['junta'])` + `csrf_verify()`; valida `id` POST entero positivo (404 si no); `RecaudacionRepository::obtenerPorId($id)` → 404 si no existe; llama `RecaudacionRepository::cerrar($id)` (`UPDATE` condicional `WHERE estado='activa'`, sin SQL en controller). Si retorna `true` → flash éxito "Recaudación cerrada." + redirect PRG a `?c=Recaudacion&a=listar`. Si retorna `false` (ya estaba cerrada) → idempotente: flash "La recaudación ya estaba cerrada." + redirect a `listar`, sin error. \*\*En este mismo commit\*\*, `RecaudacionController::crear()` cambia su redirect de éxito y de colisión idempotente (`request_id` UNIQUE) a `?c=Recaudacion&a=listar`.

\- [x] \*\*TASK-050\*\* — Vista `usuario/recaudaciones` y `RecaudacionController::verActivas`

  Files: `app/views/usuario/recaudaciones.php`, `app/controllers/RecaudacionController.php`

  Notes: Añade `RecaudacionController::verActivas()` (GET, ya whitelisteado en `routes.php`; ruta `?c=Recaudacion&a=verActivas`) y crea `app/views/usuario/recaudaciones.php`. Listado de recaudaciones activas (`RecaudacionRepository::listarActivas()`). Autorización ortogonal al rol: `requerirSesion()` + verificar al menos un `accesos_vivienda.activo=1` vía `ViviendaRepository::obtenerPorUsuario($_SESSION['usuario_id'])` (NO restringe por rol: `admin`/`junta` con acceso activo sí entran; `admin`/`junta` sin accesos → 403; `usuario` con accesos → ok; `usuario` sin accesos → 403 o mensaje "No tienes viviendas asignadas", mismo patrón que TASK-022). Botón "Subir comprobante" (link GET a `?c=Pago&a=subirComprobante&tipo=extraordinario&recaudacion_id={id}` con `recaudacion_id` preseleccionado; la autorización real para pagar la hace `subirComprobante` validando `accesos_vivienda.activo=1` sobre la vivienda elegida). En TASK-051 se validará en GET `tipo='extraordinario'` (whitelist), `recaudacion_id` entero positivo y recaudación existente con `estado='activa'` para precargar concepto y monto.

\- [x] \*\*TASK-051\*\* — Integrar `recaudacion_id` en `PagoController::subirComprobante`

  Files: `app/controllers/PagoController.php`, `app/views/usuario/subir_comprobante.php`

  Notes: \*\*En GET: leer query params `tipo` (whitelist 'ordinario'|'extraordinario') y `recaudacion_id` (entero positivo; verificar que la recaudación existe y estado='activa').\*\* Si `tipo='extraordinario'` y hay recaudaciones activas, mostrar selector; si viene `recaudacion_id` del GET, pre-seleccionar y \*\*precargar concepto y monto desde la recaudación\*\*. \*\*En POST: validar `recaudacion_id` si tipo='extraordinario' (nullable — si NULL, guardar NULL en pagos); si no es NULL, verificar que la recaudación existe y está activa.\*\* Guardar `recaudacion_id` en `pagos`. (Los query params los genera TASK-050 en el botón "Subir comprobante".)

\- [x] \*\*TASK-052\*\* — Link "Recaudaciones" en dashboards

  Files: `app/views/usuario/dashboard.php`, `app/views/junta/dashboard.php`

  Notes: Botón/link a `?c=Recaudacion&a=listar` (junta) o `?c=Recaudacion&a=verActivas` (usuario). En `usuario/dashboard.php` el botón "Recaudaciones" se muestra SIEMPRE (sin condicionar a `$tiene_vivienda_propia`): si el `usuario` tiene 0 accesos activos, `verActivas()` ya muestra el mensaje "No tienes viviendas asignadas. Contacta al administrador..." (TASK-050), de modo que entiende por qué no puede pagar (consistente con entrar por URL directa). En `junta/dashboard.php` el link a `listar` es independiente de `$tiene_vivienda_propia` (es gestión de la Junta: crear/listar/cerrar recaudaciones no requiere tener vivienda propia). No tocar `app/views/admin/dashboard.php` ni `routes.php` (ambas acciones ya whitelisteadas como GET).

\---

\## Phase 7 — Gestión de usuarios (admin)

\*\*Goal:\*\* el admin puede crear, editar, desactivar usuarios y resetear contraseñas.

\*\*Success Criteria:\*\*

1\. Admin crea usuario con contraseña temporal y la ve una sola vez.

2\. Admin edita y desactiva usuario.

3\. Admin resetea contraseña y ve la nueva una sola vez. \*\*Reset también limpia `intentos_fallidos` y `bloqueado_hasta`, e incrementa `sesion_version`.\*\*

4\. Validación: al menos uno de `username`, `cedula` o `email` está presente.

5\. Cualquier cambio de cuenta (contraseña, rol o desactivación) invalida la sesión activa por `sesion_version` con flash neutro "Tu sesión expiró por un cambio en tu cuenta. Inicia sesión de nuevo." (no revela el motivo). Ver `docs/ARCHITECTURE.md` DA-15 / 5.4.

\*\*Regla de negocio (acuerdo Phase 7):\*\* existe un único usuario `admin` en el sistema. El setup se bloquea si ya existe admin; alta/edición de usuarios no permite crear ni promover un segundo `admin`, ni degradar o desactivar al admin único desde la UI (recuperación vía `scripts/reset_admin.php`). Ver `docs/ARCHITECTURE.md` DA-03 y `AGENTS.md` (Roles). Verificación/ajuste en TASK-076/TASK-077.

\- [x] \*\*TASK-053\*\* — Ampliar `UsuarioRepository` existente con CRUD completo

  Files: `app/repositories/UsuarioRepository.php`

  Notes: `UsuarioRepository` ya existe. \*\*CONSERVAR TODOS los métodos existentes (NO eliminar ni sobrescribir):\*\* `obtenerSesionVersion` (TASK-007), `existeAdmin` + `crear` (TASK-009), `obtenerParaLogin` (TASK-010), `listarPorRol` (TASK-028), `desactivar` (TASK-020), `obtenerPorId` (TASK-069), `activarCuenta` (TASK-069), `obtenerPorCedulaOEmail` (TASK-068), `existeUsername` (usado en `AccesoViviendaController`), `registrarIntentoFallido` y `resetearIntentosLogin` (login lockout, usados en `AuthController`), y `listarParaSelect` (selector de propietarios en `ViviendaController`) — son los 13 métodos públicos actuales, la lista es exhaustiva. \*\*NO crear el archivo desde cero\*\*; PDO prepared. Contratos finales (TASK-053 aprobada): `listar(int $limit = 20, int $offset = 0, ?string $rol = null): array` + `contar(?string $rol = null): int` (patrón TASK-014, clamp `1..100`/offset>=0, `bindValue` LIMIT/OFFSET; filtro rol por bind directo — repo defensivo: rol inválido → 0 filas; el controller valida whitelist `['admin','junta','usuario']` antes de llamar; no exponen `password_hash` ni `codigo_activacion_hash`). `actualizar(int $id, array $datos): bool` — partial update por `array_key_exists`; campos permitidos `[nombre, cedula, email, telefono, username, rol]`; \*\*IGNORA `password_hash` y `activo`\*\* (`activo` solo por `desactivar()`/`activarCuenta()`; evita bypass de activación); `true` si el usuario existía y el UPDATE se ejecutó (no-op OK), `false` solo si no existe; incrementa `sesion_version = sesion_version + 1` solo si `rol` cambia y es string válido en whitelist. `generarPasswordTemporal(int $id): ?string` — 12 chars (`random_int`), `password_hash()`, UPDATE con `intentos_fallidos=0`, `bloqueado_hasta=NULL`, `sesion_version = sesion_version + 1`; retorna plaintext solo si `rowCount()>0`, `null` si id inexistente (no mostrar contraseña fantasma). `desactivar(int $usuario_id): void` — `activo=0` + `sesion_version = sesion_version + 1` en un solo UPDATE. `crear()` conserva default `activo=0` (carga masiva/inquilinos) y acepta campos nullable.

\- [x] \*\*TASK-054\*\* — Crear `UsuarioController::listar` y vista `admin/usuarios/index`

  Files: `app/controllers/UsuarioController.php`, `app/views/admin/usuarios/index.php`

  Notes: `UsuarioController::listar()` (GET, ruta whitelisteada) con `requerirSesion()` + `requiereRol(['admin'])`. Paginación 20/pág: `p` numérico clamp `>=1` y `<=total_paginas`; usa `UsuarioRepository::contar($rol_filtro)` + `listar(20, $offset, $rol_filtro)`. Filtro `rol` por whitelist `['admin','junta','usuario']`; valor inválido/ausente → `null` (muestra todos, no se pasa valor inválido al repo, consistente con contrato defensivo TASK-053). Vista `admin/usuarios/index.php`: tabla (nombre/usuario/cédula/email/rol/estado/creado_en) + acción Editar, botón "Crear usuario", flash error/exito, paginación preserva `rol` válido (`urlencode`), escape HTML `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` y `format_fecha_corta()`. Links a `crear`/`editar` los implementan TASK-055/056.

\- [x] \*\*TASK-055\*\* — Crear `UsuarioController::crear` y vista form

  Files: `app/controllers/UsuarioController.php`, `app/views/admin/usuarios/form.php`, `app/views/admin/usuarios/index.php`, `app/repositories/UsuarioRepository.php`

  Notes: `UsuarioController::crear()` (GET/POST, ruta whitelisteada) con `requerirSesion()` + `requiereRol(['admin'])` + `csrf_verify()` en POST. Valida Forma B: `rol` whitelist `['admin','junta','usuario']`, nombre<=100, al menos uno de username/cédula/email (si faltan los 3 marca error en los 3 campos), formato+unicidad por campo (`existeUsername/Cedula/Email`), teléfono formato opcional, contraseña opcional min 8. En error: `flash_set('errores')` + `old_set($_POST sin password)` + PRG a `?c=Usuario&a=crear`; éxito: `old_clear()`. Crea con `UsuarioRepository::crear()` pasando `'activo'=>1` explícito y `'codigo_activacion_hash'=>null` + `password_hash()` (default repo sigue `0` para carga masiva/inquilinos). Password: si vacía genera 12 chars aleatorios (`random_int`, alfabeto sin ambiguos); se muestra **una sola vez** via `flash_set('credenciales_usuario', {identificador,password,generada,nombre})` + redirect a listar, donde `index.php` la consume y la muestra en modal Bootstrap (copiar); nunca se loguea ni se guarda en `old`. Defensa carrera: captura `PDOException` 23000/1062 → flash `error` genérico + preserva old (sin 500). Repo expandido (sin borrar métodos previos): `existeUsername(string $username, ?int $excluir_id = null): bool`, `existeCedula(...)`, `existeEmail(...)` vía `existeCampoUnico()` interno (campo literal interno, valor/excluir_id bind); `$excluir_id` queda listo para TASK-056.

\- [x] \*\*TASK-056\*\* — Crear `UsuarioController::editar` y desactivar

  Files: `app/controllers/UsuarioController.php`, `app/views/admin/usuarios/form.php`

  Notes: `editar()` (GET/POST, ruta whitelisteada) con `requerirSesion()` + `requiereRol(['admin'])` + `csrf_verify()` en POST. Valida `id` GET numérico>0 y existencia (si no, `render_error(404)`); POST usa `?id=` en action. Reutiliza `form.php` (sin campo password en edición; action `?c=Usuario&a=editar&id=`). Validación Forma B compartida con crear (`extraerCamposPerfil()`/`validarCamposPerfil($datos,$repo,$excluir_id)`): whitelist rol, nombre<=100, mínimo un identificador, formato+unicidad con `$excluir_id` (`existeUsername/Cedula/Email`), teléfono opcional; error → `flash_set('errores')`+`old_set($_POST)`+PRG a editar; éxito → `old_clear()`+flash+PRG a listar. `actualizar()` recibe solo `[rol,nombre,username,cedula,email,telefono]` (nunca `password_hash`/`activo`); si retorna `false` (id inexistente) → 404. `desactivar()` (POST, ruta whitelisteada) con auth admin+CSRF, valida `id` POST, 404 si no existe, bloquea auto-desactivación (`usuario_id` sesión) con flash error+redirect a editar, si ya inactivo flash exito idempotente; llama `UsuarioRepository::desactivar($id)` (`activo=0` + `sesion_version+1`, nunca DELETE) y PRG a listar. Cambio de rol invalida sesión por bump de `sesion_version` en repo (`requerirSesion()` compara versión). Defensa 23000/1062 en crear/editar vía `manejarErrorDuplicado()` (flash error genérico + preserva old sin password + PRG, sin 500).

\- [x] \*\*TASK-057\*\* — Crear `UsuarioController::resetPassword`

  Files: `app/controllers/UsuarioController.php`, `app/views/admin/usuarios/form.php`

  Notes: `resetPassword()` con `requerirSesion()` + `requiereRol(['admin'])`. GET no muta (redirige a editar si `id` válido, si no a listar). POST: `csrf_verify()`, valida `id` numérico>0 y existencia (404 si no), bloquea auto-reset (`$_SESSION['usuario_id']`) con flash error + PRG a editar (evita bump de `sesion_version` propio y pérdida del flash/lockout) antes de llamar al repo. Delega solo en `UsuarioRepository::generarPasswordTemporal($id)` (repo: password aleatoria + `password_hash()`, `intentos_fallidos=0`, `bloqueado_hasta=NULL`, `sesion_version+1`; retorna plaintext o `null` si no existe) — controller NO hace UPDATE ni incrementa `sesion_version`; `null` → flash error + PRG a editar. Éxito: flash `credenciales_usuario` una sola vez (identificador username>cedula>email>`ID #`, nombre fallback) + exito, PRG a listar (modal en `index.php` lo consume). Botón POST+CSRF+confirm en `form.php` visible solo si no es el mismo usuario.

\---

\## Phase 8 — Configuración

\*\*Goal:\*\* el admin modifica la cuota ordinaria desde la interfaz.

\*\*Success Criteria:\*\*

1\. Admin modifica cuota ordinaria desde UI y el valor persiste en BD.

2\. El valor actualizado se usa en el formulario de subida de comprobante.

3\. Valor ≤ 0 es rechazado.

\- [x] \*\*TASK-058\*\* — Crear `ConfiguracionRepository`

  Files: `app/repositories/ConfiguracionRepository.php`

  Notes: `ConfiguracionRepository` existía con `crear()` (TASK-009) y `obtener(): ?array` (TASK-028, SELECT fila única `id=1`, `null` si no existe; fallback `CUOTA_ORDINARIA_USD` en caller). \*\*CONSERVAR ambos\*\*. Agregado `actualizar(float $valor, int $usuario_id): void` — PDO prepared `UPDATE configuracion SET cuota_ordinaria_usd = :valor, actualizado_por = :uid, actualizado_en = NOW() WHERE id = 1`, con `round($valor, 2)` antes de vincular. No valida `> 0` ni retorna estado (validación/PRG en TASK-059).

\- [x] \*\*TASK-059\*\* — Crear `ConfiguracionController::index` y actualizar

  Files: `app/controllers/ConfiguracionController.php`, `app/views/admin/configuracion/index.php`

  Notes: `ConfiguracionController::index()` (GET; requiere sesión + rol admin; si POST delega en `actualizar()`): lee `ConfiguracionRepository::obtener()` con fallback `CUOTA_ORDINARIA_USD`; pasa `$cuota_actual`, `$actualizado_en`, `$errores`, `$flash_error`, `$flash_exito` a `admin/configuracion/index.php` (vista escapa HTML, input `cuota_ordinaria_usd` con `old_get`, `csrf_field()`, form POST a `?c=Configuracion&a=actualizar`, `format_fecha()` para `actualizado_en`). `actualizar()` (POST; auth admin + `csrf_verify()`): valida `cuota_ordinaria_usd` vacío/no numérico/no finito/≤0/>99999999.99 con error por campo; error → `flash_set('errores')` + `old_set($_POST)` + PRG a `?c=Configuracion&a=index`; éxito → `round((float)$raw, 2)` + `ConfiguracionRepository::actualizar($valor, (int)$_SESSION['usuario_id'])` + `old_clear()` + flash éxito + PRG a index. Rutas `index`/`actualizar` ya whitelisteadas en `routes.php` (TASK-006).

\- [x] \*\*TASK-060\*\* — Usar `configuracion.cuota_ordinaria_usd` en `PagoController::subirComprobante`

  Files: `app/controllers/PagoController.php` (verificado también `app/views/usuario/subir_comprobante.php`)

  Notes: Implementación ya presente en HEAD (sin diff pendiente). `subirComprobante()` (GET) lee `ConfiguracionRepository::obtener()` y usa `cuota_ordinaria_usd` con fallback a `CUOTA_ORDINARIA_USD` si retorna `null`; pasa la cuota vigente a la vista, que la usa en `data-cuota` y en el texto de ayuda, y el JS de precarga lee `data-cuota` (sin 8.00 hardcodeado). `procesarSubida()` (POST) vuelve a leer la cuota vigente con el mismo fallback y valida que `monto_usd` coincida con ella (±0.01) antes de crear el pago. No hay SQL fuera de repositorios ni `DELETE FROM`.

\---

\## Phase 9 — Cierre

\*\*Goal:\*\* verificación final, documentación, tests, CI y despliegue.

\*\*Success Criteria:\*\*

1\. Setup bloqueado si ya existe admin.

2\. Todos los archivos `.php` pasan `php -l`.

3\. Acceso directo a `/app`, `/sql`, `/storage`, `/scripts` devuelve 403.

4\. Manual de usuario existe en `docs/MANUAL_USUARIO.md`.

5\. Deploy funcional: login + activación + subida de pago + confirmación + descarga de solvencia end-to-end.

6\. `scripts/reset_admin.php` funciona: resetea contraseña + `intentos_fallidos` + `bloqueado_hasta` + incrementa `sesion_version`.

7\. `tests/smoke.php` pasa todos los checks.

8\. `.github/workflows/ci.yml` corre en push y falla si `php -l` falla.

\- [ ] \*\*TASK-061\*\* — Verificar bloqueo de setup

  Files: `app/controllers/SetupController.php`

  Notes: Si existe al menos un admin, `?c=Setup&a=index` debe devolver 403. Probar.

\- [ ] \*\*TASK-062\*\* — Auditoría de seguridad de código

  Files: todos los `.php`

  Notes: `php -l` en cada archivo. Revisar manualmente: todas las consultas usan PDO prepared. `htmlspecialchars()` en salidas de datos de usuario. `csrf_verify()` en todo POST. `auth.php` + `rol.php` en cada controlador. `acceso.php` en operaciones sobre viviendas. Sesión configurada correctamente (`httponly`, `samesite`, `strict`, `use_only_cookies`, `gc_maxlifetime`, `cookie_secure` en prod). `date_default_timezone_set('UTC')` en `index.php`. `SET time_zone = '+00:00'` en `db.php`. Sin `DELETE FROM`. \*\*Login lockout implementado\*\* (`intentos_fallidos`, `bloqueado_hasta`, reseteo en login OK y reset admin). \*\*`clave_unica` seteado en subir comprobante ordinario\*\*. \*\*`UPDATE ... WHERE estado='pendiente'` + `rowCount()` en confirmar/rechazar\*\*. \*\*`request_id` en crear acceso y crear recaudación\*\*. \*\*`render_error()` usado para 403/404/405/500\*\*. \*\*Whitelist de rutas coherente con controladores/acciones y métodos HTTP\*\*. \*\*Forma B (errores por campo + `old_set`/`old_get`) en formularios de datos\*\*. \*\*Forma A en login/setup/activación\*\*. \*\*Fechas mostradas con `format_fecha()`/`format_fecha_corta()`\*\*. \*\*Mes de inicio de cobro calculado en PHP (no `DATE_FORMAT` ni `CONVERT_TZ`)\*\*. \*\*`ActivacionController` no revela si una cédula/email existe\*\*. \*\*Mensajes de login diferenciados\*\* (pendiente de activación vs desactivada vs credenciales inválidas). \*\*Redirect tras login validado contra open redirect\*\*. \*\*`sesion_version` guardada en sesión y comparada en `auth.php`\*\*. \*\*Acciones POST-only no aceptan GET (devuelven 405)\*\*. \*\*`migraciones_aplicadas` tabla existe y `scripts/migrate.php` funciona\*\*. \*\*Security headers presentes en `.htaccess`\*\*. \*\*`tests/smoke.php` pasa\*\*. \*\*CI workflow presente\*\*.

\- [ ] \*\*TASK-063\*\* — Verificar `.htaccess` y denegación de acceso

  Files: `.htaccess`

  Notes: Probar en navegador que `/app/config/db.php`, `/sql/schema.sql`, `/storage/logs/error.log`, `/scripts/migrate.php` devuelven 403. Probar que `public/index.php?c=Auth&a=login` funciona. Verificar security headers en respuesta (X-Frame-Options, X-Content-Type-Options, etc.).

\- [ ] \*\*TASK-064\*\* — Redactar Manual de Usuario (Markdown)

  Files: `docs/MANUAL_USUARIO.md`

  Notes: Secciones: admin (crear usuarios, configuración, recuperación de admin por CLI), junta (confirmar pagos, subir Debe-Haber, crear recaudaciones), usuario (activar cuenta con código, subir comprobante, ver estado de cuenta, descargar solvencia, ver Debe-Haber). Capturas de pantalla recomendadas.

\- [ ] \*\*TASK-065\*\* — Deploy en hosting

  Files: —

  Notes: Subir archivos por FTP/panel. Ejecutar `schema.sql` + `seed_inicial.sql` en la BD del hosting. Configurar `config.php` y `.env` con credenciales de producción. Crear `/storage/logs/`, `/storage/comprobantes/`, `/storage/debe_haber/` con permisos de escritura (`chmod 755`). Verificar que `ini_set('error_log', ...)` escribe correctamente. Verificar `APP_ENV=production`. Probar login, setup, activación, pago de punta a punta. Ejecutar `scripts/migrate.php` (o SQL manual + insert en `migraciones_aplicadas`) tras el deploy inicial. \*\*Configurar límites de upload en el hosting\*\*: `upload_max_filesize = 8M` y `post_max_size = 10M` (via php.ini del panel o `.htaccess` con `php_value upload_max_filesize 8M` / `php_value post_max_size 10M` si el hosting permite `mod_php`; en PHP-FPM, php.ini del pool o panel). \*\*Requerido\*\* para que archivos entre 5MB y 8MB lleguen al validador (que rechaza >5MB por límite de negocio). Sin esto, archivos >2MB (default) darán error genérico de upload.

\- [ ] \*\*TASK-066\*\* — Checklist de entrega

  Files: `docs/CHECKLIST_ENTREGA.md`

  Notes: Verificar que: (a) todos los casos de uso críticos funcionan, (b) el sistema es usable en móvil (Bootstrap responsive), (c) el Debe-Haber se visualiza bien, (d) las solvencias imprimen correctamente, (e) el README.md tiene instrucciones de instalación.

\- [ ] \*\*TASK-073\*\* — Crear `scripts/reset_admin.php`

  Files: `scripts/reset_admin.php`

  Notes: CLI. Uso: `php scripts/reset_admin.php <email_o_cedula>`. Genera contraseña aleatoria, hace `UPDATE usuarios SET password_hash=:nuevo, sesion_version=sesion_version+1, intentos_fallidos=0, bloqueado_hasta=NULL WHERE (email=:x OR cedula=:x) AND rol='admin'`. Muestra la contraseña UNA SOLA VEZ. Ver `docs/ARCHITECTURE.md` 5.19. \*\*Excepción script CLI\*\*: SQL directo permitido (UPDATE usuarios).

\- [ ] \*\*TASK-074\*\* — Crear `tests/smoke.php`

  Files: `tests/smoke.php`

  Notes: Script PHP CLI con cURL. Verifica: `?c=Auth&a=login` (GET 200, contiene "Iniciar sesión"), `?c=RutaX&a=x` (GET 404), `?c=Setup&a=index` (GET 200 en BD limpia / 403 si hay admin), `/app/config/db.php` directo (403), `?c=Activacion&a=index` (GET 200), `?c=Pago&a=confirmar` por GET (405). Reporta PASS/FAIL por endpoint. Exit code 0 si todos pasan. Ver `docs/ARCHITECTURE.md` 5.18.

\- [ ] \*\*TASK-075\*\* — Crear `.github/workflows/ci.yml`

  Files: `.github/workflows/ci.yml`

  Notes: Trigger: push a `main`/`develop`, pull requests. Steps: checkout → `php -v` (verificar 8.x) → `find . -name '*.php' -exec php -l {} \;` → `git diff --check` → (opcional) levantar MariaDB + Apache + `php tests/smoke.php`. Falla el job si cualquier step falla. Ver `docs/ARCHITECTURE.md` 5.18.

\- [ ] \*\*TASK-076\*\* — Verificar/ajustar regla de `admin` único en alta y edición

  Files: `app/controllers/UsuarioController.php`, `app/repositories/UsuarioRepository.php`, `app/views/admin/usuarios/form.php`

  Notes: Verificar/ajustar DA-03: como máximo un usuario con `rol='admin'` en `usuarios`. En `UsuarioController::crear()` y `editar()` (validación `validarCamposPerfil()`): rechazar creación de un usuario con `rol='admin'` o cambio de rol a `admin` cuando ya existe otro admin; impedir degradar o desactivar al admin único desde la UI (`editar`/`desactivar`), manteniendo el único administrador. Usar `UsuarioRepository` (reutilizar/expandir `existeAdmin(?int $excluir_id = null): bool` con PDO prepared; no SQL en controller). Errores Forma B en campo `rol` (`flash_set('errores')` + `old_set` + PRG) y flash error + PRG en `desactivar()`. Conservar `crear()` default `activo=0` (carga masiva/inquilinos) y `actualizar()` sin tocar `password_hash`/`activo`. Ver `docs/ARCHITECTURE.md` DA-03 y `AGENTS.md` (Roles).

\- [ ] \*\*TASK-077\*\* — Verificar regla de `admin` único en setup, scripts y pruebas

  Files: `app/controllers/SetupController.php`, `scripts/reset_admin.php`, `scripts/carga_masiva.php`, `app/controllers/AccesoViviendaController.php`, `tests/smoke.php`

  Notes: Verificar/ajustar cumplimiento en los flujos restantes: `SetupController` bloquea (`403`) si `existeAdmin()` (incluye admin único inactivo); `scripts/reset_admin.php` actualiza al único admin (`WHERE (email=:x OR cedula=:x) AND rol='admin'`) y muestra la contraseña una sola vez; `scripts/carga_masiva.php` y `AccesoViviendaController` nunca crean `admin`. Pruebas manuales: crear segundo admin → error; promover a admin → error; degradar/desactivar al admin único → bloqueado; reset CLI funciona. Añadir checks a `tests/smoke.php` si aplica (setup bloqueado con admin). Ver `docs/ARCHITECTURE.md` DA-03 y 5.19.

\- [x] \*\*TASK-078\*\* — Ajustar mensaje neutro de sesión expirada por `sesion_version`

  Files: `app/helpers/auth.php`

  Notes: `requerirSesion()` en `app/helpers/auth.php`: si `sesion_version` de BD es distinta o `null`, limpia `$_SESSION` y cookie, `session_destroy()`, `session_start()`, `session_regenerate_id(true)`, flash neutro "Tu sesión expiró por un cambio en tu cuenta. Inicia sesión de nuevo." y redirect a `?c=Auth&a=login`; no revela el motivo. Rama sin sesión y `redirect_after_login` en GET permanecen intactos; `public/archivo.php` mantiene 403 sin flash (no usa `requerirSesion`). Ver `docs/ARCHITECTURE.md` DA-15 / 5.4 y `AGENTS.md` (Seguridad y autenticación).

\---

\## Pendientes que afectan al roadmap

Los siguientes puntos están `[POR DEFINIR]` en `AGENTS.md` y `docs/DATABASE.md`. \*\*No se implementan hasta decisión\*\*:

\- \*\*Hosting concreto\*\* → afecta TASK-065.

\- \*\*Distribución del código de activación por email\*\* → cuando se decida, insertar tareas para envío (la vía principal es la Junta con CSV exportado).

\- \*\*Comportamiento al desactivar `notificaciones_activas=0`\*\* → definir antes de TASK-042. Provisional: no generar ni mostrar.

\- \*\*Tamaño de página de paginación\*\* → definir antes de TASK-014. Provisional: 20 ítems.

\*\*Decidido (NO es pendiente):\*\*

\- ~~Rate limiting en activación~~ → mitigado por código de 8 hex chars (DA-12). No se implementa rate limiting.

\- ~~Rate limiting en login~~ → implementado (DA-14): lockout 5 intentos / 15 min.

\- ~~Estrategia de migraciones~~ → `sql/migrations/` + `scripts/migrate.php` (TASK-072).

\- ~~Invalidación de sesión por cambio de contraseña~~ → `sesion_version` (DA-15, TASK-001, TASK-007, TASK-010, TASK-053, TASK-057).

\- ~~Método HTTP enforcement~~ → `routes.php` method-aware + 405 (TASK-006, TASK-007).

\- ~~Admin recovery~~ → `scripts/reset_admin.php` (TASK-073).

\- ~~Smoke tests + CI~~ → `tests/smoke.php` + `.github/workflows/ci.yml` (TASK-074, TASK-075).

\- ~~Security headers~~ → `.htaccess` (TASK-005).

\---

\*\*Fin de ROADMAP.md\*\*