\# AGENTS.md — Sistema Web de Registro de Pagos y Transparencia

\# Urbanización El Bosque, Cumaná, Venezuela

\## Proyecto

Plataforma web para ASOBOSQUE (535 viviendas). MVP académico, equipo unipersonal, presupuesto cero. Usuarios suben comprobantes de pago; Junta Directiva confirma/rechaza y genera solvencias; todos visualizan el Debe-Haber mensual.

**Terminología obligatoria (no traducir ni renombrar):** solvencia, cuota ordinaria, recaudación extraordinaria, Debe-Haber, titular, acceso de vivienda, recibido por.

\## Stack

PHP 8.x nativo · MySQL (PDO) · Apache · Bootstrap 5 CDN · JS vanilla · sesiones PHP + `password_hash()` · dolarapi.com (cURL) · HTML imprimible para solvencias.

**Prohibido:** frameworks PHP (Laravel/Symfony), Composer, Tailwind, npm/webpack/vite, JWT/OAuth, Dompdf/FPDF, `DELETE FROM`.

\## Comandos

\- Verificar sintaxis PHP: `php -l archivo.php`

\- Conectar a BD local: `mysql -u root -p elbosque`

\- Verificar trailing whitespace / conflict markers: `git diff --check`

\## Commits (handoff al auditor)

Al terminar una TASK, commitear con este formato. El commit ES el handoff — no se crean archivos de handoff extra.

**Subject:** `TASK-XXX: descripción breve de lo hecho` (una línea)

**Body:**

Files: archivo1.php, archivo2.php  
php -l: OK  
Notes: decisiones tomadas, [POR DEFINIR] encontrados, dependencias



\*\*Reglas:\*\*

\- `Files:` lista todos los archivos tocados.

\- `php -l:` resultado de verificar sintaxis en cada archivo.

\- `Notes:` lo que el auditor debe saber (decisiones, dudas, `[POR DEFINIR]`).

\- \*\*NO marcar el checkbox\*\* de la TASK en `ROADMAP.md`. Lo marca el auditor tras verificar el commit.

\## Estructura (flujo: Controller → Model → Repository → BD)

\- `/public/` — único dir accesible por web. `index.php` (Front Controller), `archivo.php` (proxy de uploads).

\- `/app/controllers/` — orquesta, valida sesión/rol, redirige (PRG).

\- `/app/models/` — reglas de negocio y cálculos. \*\*SIN SQL.\*\*

\- `/app/repositories/` — TODO el SQL con PDO. \*\*SIN reglas.\*\*

\- `/app/views/` — presentación. \*\*SIN lógica.\*\*

  \- `/auth/` (login, activar_cuenta, crear_password), `/setup/`, `/admin/`, `/junta/`, `/usuario/`, `/solvencias/`, `/layouts/`, `/notificaciones/`, `/errors/` (403, 404, 500).

\- `/app/helpers/` — `auth.php`, `rol.php`, `acceso.php`, `tasa.php`, `csrf.php`, `flash.php`, `upload.php`, `validation.php`, `error.php`, `format.php`, `request_id.php`.

\- `/app/config/` — `db.php`, `autoload.php`, `env.php`, `config.php`, `routes.php`, `.env` (gitignored), `.env.example`.

\- `/sql/` — `schema.sql`, `seed_inicial.sql`.

\- `/scripts/` — `carga_masiva.php` (lector CSV, opcional).

\- `/storage/` — `comprobantes/`, `debe_haber/`, `logs/`. \*\*NO accesible por web.\*\*

\- Raíz: `.htaccess`, `.gitignore`, `README.md`.

\## Invariantes (NUNCA romper)

\*\*Datos y SQL\*\*

\- NUNCA concatenar variables en SQL. Siempre PDO con parámetros vinculados (incluye ORDER BY/LIMIT con lista blanca).

\- NUNCA SQL fuera de `/app/repositories/`, \*\*excepto\*\* scripts CLI en `/scripts/` (`carga_masiva.php`, `migrate.php`, `reset_admin.php`) y archivos `.sql` en `/sql/`. Esos pueden ejecutar SQL directo (utilidades administrativas fuera del request flow).

\- \*\*En controladores y helpers\*\*: si la TASK dice en su Notes "SELECT X" / "INSERT A + INSERT B" / "UPDATE X SET Y" — el SQL NO se ejecuta ahí. El controlador/helper llama al repositorio correspondiente (`UsuarioRepository::crear()`, `PagoRepository::actualizarEstado()`, etc.). Si el método del repo no existe, se crea mínimo en el mismo commit (solo lo que la TASK necesita) y se anota en Notes del commit: "Expande XRepository con método Y; TASK-Z lo completa".

\- NUNCA `DELETE FROM`. Desactivar con `activo=0` / `activa=0`.

\- NUNCA reglas de negocio en vistas o controladores. Viven en models.

\- El mes de inicio de cobro de cada vivienda se calcula en PHP: convertir `viviendas.creado_en` (UTC) a `America/Caracas`, luego `format('Y-m')`. Meses anteriores → \*\*"no aplica"\*\* en estado de cuenta (no adeudado). Sin campo extra. \*\*No usar `DATE_FORMAT` de MySQL ni `CONVERT_TZ`.\*\*

\- Toda acción nueva de controlador debe agregarse a `app/config/routes.php`. El auditor verifica la correspondencia.

\*\*Seguridad y autenticación\*\*

\- NUNCA autorizar acceso a vivienda por `viviendas.propietario_id`. SIEMPRE `accesos_vivienda.activo=1` para usuario en sesión.

\- NUNCA auto-registro público. Solo admin/junta/equipo crean usuarios.

\- NUNCA contraseñas en texto plano. `password_hash()` siempre.

\- NUNCA `echo`/`print` de datos de usuario sin `htmlspecialchars()`.

\- NUNCA uploads con nombre original. Nombres aleatorios + validar MIME/ext/tamaño (≤5 MB) en `/storage/` + proxy PHP (`public/archivo.php`).

\- NUNCA exponer errores PHP/PDO al usuario. Log a `/storage/logs/error.log` + `render_error(500)`.

\- SIEMPRE `auth.php` + `rol.php` al inicio de cada controlador. `session_regenerate_id(true)` tras login.

\- SIEMPRE CSRF token en POST (`csrf_verify()`).

\- \*\*NUNCA permitir login con `activo=0` o `password_hash IS NULL`.\*\*

\- \*\*Mensajes de login diferenciados\*\*: `activo=0` + `codigo_activacion_hash != NULL` → "Cuenta pendiente de activación"; `activo=0` + código NULL → "Cuenta desactivada. Contacta al administrador"; contraseña incorrecta o usuario inexistente → "Credenciales inválidas" (genérico).

\- \*\*Rol y `accesos_vivienda` son ortogonales\*\*: un usuario de cualquier rol (`admin`, `junta`, `usuario`) puede ser titular de una o más viviendas y operar sobre ellas como propietario (subir comprobante, ver estado de cuenta, descargar solvencia). Las funciones de "usuario" se autorizan por `accesos_vivienda.activo=1`, no por el rol.

\- \*\*Admin único\*\*: existe un solo usuario con `rol='admin'` en el sistema. No se crea ni promueve un segundo `admin`, y el admin único no se degrada ni desactiva desde la UI (recuperación vía `scripts/reset_admin.php`). Ver `docs/ARCHITECTURE.md` DA-03 y TASK-076/TASK-077.

\- \*\*Carga masiva\*\*: al crear usuario → `activo=0`, `password_hash=NULL`, `codigo_activacion_hash=<hash>`. Al activar → `activo=1`, `password_hash=<hash>`, `codigo_activacion_hash=NULL`.

\- \*\*Activación\*\*: NUNCA revelar si la cédula/email existe en el flujo de activación (mismo mensaje genérico "Credenciales de activación inválidas" para usuario inexistente y código incorrecto).

\- \*\*Código de activación\*\*: 8 caracteres hex en mayúsculas: `strtoupper(bin2hex(random_bytes(4)))`. Se guarda `hash('sha256', $codigo)` en `usuarios.codigo_activacion_hash`. Se verifica con `hash_equals(hash('sha256', $codigo_ingresado), $hash)`.

\- \*\*Login lockout\*\*: 5 intentos fallidos (`password_verify()` falla) → bloqueo 15 min. Campos `usuarios.intentos_fallidos` (INT, DEFAULT 0) y `usuarios.bloqueado_hasta` (DATETIME, NULL, UTC). Si `bloqueado_hasta > NOW()` → "Cuenta bloqueada temporalmente. Intenta de nuevo en X minutos." Login exitoso o reset admin → resetean ambos campos. Los casos "pendiente de activación" y "cuenta desactivada" NO cuentan como intento fallido.

\- \*\*Invalidación de sesión por `sesion_version`\*\*: si `usuarios.sesion_version` no coincide con `$_SESSION['sesion_version']` (cambio de contraseña, rol o desactivación), `auth.php` destruye la sesión y redirige a login con flash neutro "Tu sesión expiró por un cambio en tu cuenta. Inicia sesión de nuevo." (sin revelar el motivo). Ver `docs/ARCHITECTURE.md` 5.4 / DA-15.

\- \*\*Redirect tras login\*\*: `auth.php` guarda `$_SESSION['redirect_after_login']` en GET con sesión expirada; `AuthController::login` consume el redirect tras login exitoso. Validar contra open redirect: regex `^(\/|\?)`; si falla → dashboard. En POST no se guarda (se pierde el POST).

\- \*\*Errores HTTP\*\*: toda respuesta de error usa `render_error($code)` (helper `error.php`). Códigos: 403 (denegación), 404 (ruta/recurso inexistente), 500 (excepción no capturada). Detalle de excepción solo en `APP_ENV=local`.

\*\*Flujo de pago y accesos\*\*

\- NUNCA confirmar pago en efectivo si `pagos.recibido_por` ≠ usuario en sesión.

\- NUNCA que pago `aprobado` vuelva a `pendiente`/`rechazado`.

\- NUNCA editar pago rechazado; usuario sube nuevo comprobante.

\- NUNCA que inquilino cree/revogue accesos (solo `tipo='titular'` o admin).

\- NUNCA mostrar credenciales de inquilino más de una vez.

\- NUNCA capturar nombre/cédula/email/teléfono del inquilino al crear acceso.

\- SIEMPRE transacción (BEGIN/COMMIT/ROLLBACK) en: \*\*setup inicial\*\* (admin + configuracion), \*\*carga masiva\*\* (por fila: usuarios + viviendas + accesos), \*\*confirmar pago\*\*, \*\*rechazar pago\*\*, \*\*crear acceso de inquilino\*\*, \*\*crear vivienda\*\*, \*\*revocar acceso\*\*, \*\*subir pago\*\* (pagos + notificaciones), \*\*crear recaudación\*\* (recaudacion + notificaciones).

\- NUNCA renderizar vista tras POST. Siempre PRG con flash message.

\- NUNCA eliminar `notificaciones` ni `configuracion`.

\- \*\*Confirmar/rechazar pago\*\*: `UPDATE` condicional con `WHERE id=:id AND estado='pendiente'`. Si `rowCount() === 0` → "Este pago ya fue procesado por otro miembro de la Junta" (sin notificación). Previene doble clic y race entre dos miembros.

\- \*\*Subir comprobante ordinario\*\*: `pagos.clave_unica` = `"O-{$vivienda_id}-{$periodo}"` (UNIQUE, NULL). Al insertar en estado `pendiente`, se setea. Al confirmar, se mantiene. Al rechazar, `clave_unica=NULL`. Extraordinarios: `clave_unica=NULL` siempre. Si el INSERT choca con UNIQUE (error 23000) → "Ya tienes un pago pendiente o aprobado para este período." También enforza la regla "no más de un aprobado por vivienda y período" a nivel de BD.

\- \*\*Idempotencia en crear acceso de inquilino y crear recaudación\*\*: `request_id` UUID v4 en la tabla (`accesos_vivienda.request_id` y `recaudaciones.request_id`, CHAR(36) UNIQUE NULL). Generado al renderizar el form con `request_id::generar()`, guardado en hidden field. Si el INSERT choca con UNIQUE → la operación ya se ejecutó → redirect a la vista de éxito con flash "Ya fue procesado". No depende de sesión.

\- \*\*Debe-Haber\*\*: `INSERT ... ON DUPLICATE KEY UPDATE` (upsert atómico). `debe_haber.periodo` es UNIQUE. Re-subida del mismo período sobrescribe registro y archivo.

\- \*\*Doble clic mitigación UX\*\*: JS deshabilita el botón submit al enviar (`onsubmit="this.querySelector('button[type=submit]').disabled=true;..."`). No elimina la race, es UX extra. La race se resuelve en servidor (clave_unica, UPDATE condicional, request_id).

\*\*Validación y errores\*\*

\- \*\*Forma B (errores por campo + preservar input)\*\* para formularios de datos: subir comprobante, crear vivienda, crear acceso, crear recaudación, subir Debe-Haber, crear usuario, configuración. Mensaje rojo debajo de cada campo inválido + resumen arriba ("Corrige N campos"). Input preservado con `$_SESSION['old']`.

\- \*\*Forma A (flash + redirect)\*\* para login, setup, activación. Un solo mensaje genérico, redirige al form vacío.

\- \*\*HTML5\*\* (`required`, `type="number"`, `maxlength`) para UX + \*\*PHP siempre re-valida\*\* en el servidor.

\- Helpers `old_set($array)`, `old_get($key, $default = '')`, `old_clear()` en `app/helpers/validation.php`. Mismo patrón que `flash.php`.

\- Flow POST inválido (Forma B): validar TODOS los campos → `flash_set('errores', $errores)` + `old_set($_POST)` + redirect. Vista: pinta error por campo con `flash_get('errores')` + preserva input con `old_get()`. POST válido: procesar + `old_clear()` + redirect con flash éxito.

\*\*Timezone\*\*

\- UTC global. `date_default_timezone_set('UTC')` en `public/index.php` (antes de `session_start()`). `SET time_zone = '+00:00'` en `db.php` tras conectar.

\- Campos DATETIME (`creado_en`, `actualizado_en`, `confirmado_en`, `subido_en`, `revocado_en`) se guardan en UTC.

\- Campos DATE (`fecha_pago`, `fecha_limite`) y VARCHAR(7) (`periodo`) NO tienen timezone; se guardan tal cual los ingresa el usuario.

\- Vistas: convertir UTC → `America/Caracas` al mostrar con `format_fecha()` / `format_fecha_corta()` (helpers en `app/helpers/format.php`).

\- Mes de inicio de cobro (DA-13): calcular en PHP convirtiendo `creado_en` de UTC a `America/Caracas`, luego `format('Y-m')`.

\## Convenciones

Variables `snake_case` · métodos `camelCase` · clases `PascalCase` · constantes `UPPER_SNAKE_CASE`. Tablas plural `snake_case`. PK `id` INT AUTO_INCREMENT. FK `<entidad_singular>_id`. Booleanos `TINYINT(1)` (\*\*NUNCA ENUM\*\*). ENUM solo para: `usuarios.rol`, `accesos_vivienda.tipo`, `pagos.tipo/metodo/estado`, `recaudaciones.estado`, `debe_haber.tipo`.

\*\*Rutas\*\* `app/config/routes.php` con array `controlador => [acciones]`. `public/index.php` valida `c` y `a` contra él. Ruta no permitida → `render_error(404)`. Toda acción nueva se agrega a `routes.php`.

**Repositorios**: `public function __construct(private PDO $pdo) {}`. Todos los métodos son de instancia (no static). Usan `$this->pdo->prepare(...)` internamente. El controlador/helper instancia con `new XRepository($pdo)` usando el PDO de `db_connect()`.

\## Roles (detalle en `docs/ARCHITECTURE.md`)

\- `admin`: \*\*único en el sistema\*\*. Gestiona usuarios, configuración, cuota ordinaria, accesos como respaldo. NO confirma pagos. Recuperación vía `scripts/reset_admin.php`.

\- `junta`: confirma/rechaza pagos, crea recaudaciones, sube Debe-Haber. Múltiples usuarios.

\- `usuario`: propietario o inquilino unificados. Sube comprobantes, consulta, descarga solvencias. Puede ser titular de viviendas (accesos_vivienda).

\## Checklist pre-commit (antes de cada commit)

Ejecutar mentalmente (o con `git diff` delante) sobre el diff del commit. Si algún ítem falla, corregir y re-commitear. Verificar solo sobre el diff del commit, no sobre archivos no tocados.

\*\*Sintaxis y calidad\*\*

\- [ ] `php -l` pasa en cada archivo `.php` tocado

\- [ ] `git diff --check` sin warnings (trailing whitespace, conflict markers)

\- [ ] Nombres siguen las convenciones (`snake_case`, `camelCase`, `PascalCase`)

\*\*SQL y datos\*\*

\- [ ] SQL solo en `/app/repositories/`

\- [ ] Toda consulta usa PDO prepared statements

\- [ ] Sin `DELETE FROM`

\- [ ] Si toca BD: tablas, campos y tipos coinciden con `docs/DATABASE.md`

\- [ ] Si toca login: lockout implementado (`intentos_fallidos`, `bloqueado_hasta`)

\- [ ] Si toca subir comprobante ordinario: `clave_unica` seteado

\- [ ] Si toca confirmar/rechazar: `UPDATE` condicional con `AND estado='pendiente'`

\- [ ] Si toca crear acceso inquilino o crear recaudación: `request_id` UNIQUE

\- [ ] Si toca Debe-Haber: `INSERT ... ON DUPLICATE KEY UPDATE`

\- [ ] Si crea método de controlador: ruta agregada a `app/config/routes.php`

\*\*Seguridad\*\*

\- [ ] `htmlspecialchars()` en toda salida de datos de usuario

\- [ ] `csrf_verify()` en todo POST

\- [ ] `auth.php` + `rol.php` al inicio del controlador (si aplica)

\- [ ] `acceso.php` en operaciones sobre viviendas (si aplica)

\- [ ] `password_hash()` / `password_verify()` (nunca texto plano)

\- [ ] Errores usan `render_error()` (no `echo` de errores PHP/PDO)

\- [ ] Redirects tras login validados contra open redirect (`^(\/|\?)`)

\*\*Lógica\*\*

\- [ ] Transacción en operaciones compuestas (ver `docs/DATABASE.md` 7)

\- [ ] PRG: sin renderizar vista tras POST

\- [ ] Validación Forma B en formularios de datos (errores por campo + `old_set`/`old_get`)

\- [ ] Invariantes de `AGENTS.md` no violadas

\*\*Commit\*\*

\- [ ] Subject `TASK-XXX: descripción breve`

\- [ ] Body con `Files:`, `php -l:`, `Notes:`

\- [ ] NO marcado el checkbox en `ROADMAP.md` (lo hace el auditor)

\## Referencias (cargar solo lo que la tarea requiera)

\- Antes de codificar una tarea, leer su definición completa (Files + Notes) en `ROADMAP.md` y consultar la sección de `docs/ARCHITECTURE.md` o `docs/DATABASE.md` que la tarea referencie.

\- Modelo de datos, diccionario, reglas de integridad → \*\*`docs/DATABASE.md`\*\*

\- Decisiones arquitectónicas, flujos, DA-01 a DA-13 → \*\*`docs/ARCHITECTURE.md`\*\*

\- Plan de construcción por fases → \*\*`ROADMAP.md`\*\*

\## Alcance MVP

\*\*SÍ\*\*: auth (3 roles) + \*\*login lockout\*\*, \*\*activación de cuenta con código de 8 hex chars\*\*, viviendas + accesos, subida de comprobantes (con idempotencia), confirmar/rechazar pagos (con `UPDATE` condicional), solvencia HTML imprimible, Debe-Haber mensual (upsert), recaudaciones extraordinarias (con `request_id`), notificaciones persistidas, setup inicial, carga masiva de viviendas y propietarios (con exportación de CSV de códigos de activación para la Junta), \*\*validación de formularios con errores por campo + preservar input\*\*, \*\*whitelist de rutas\*\*, \*\*vistas de error 403/404/500\*\*.

\*\*NO\*\*: auto-registro, recuperación de contraseña por autoservicio (admin regenera), framework PHP, Composer, JWT, PDF server-side, \*\*envío automático del código de activación por email (por definir)\*\*, tabla de auditoría separada, tablas `egresos`/`recaudacion_pagos`/`invitaciones`/`residentes_vivienda`/`password_resets`, \*\*rate limiting en activación y subir comprobante\*\* (mitigados: código 8 chars + `clave_unica`).

\## Pendientes POR DEFINIR (no inventar)

\- Hosting concreto (deferido).

\- Distribución del código de activación por email (deferido; la vía principal es la Junta con CSV exportado).

\- Comportamiento al desactivar `notificaciones_activas=0`.

\- Tamaño de página de paginación (provisional: 20 ítems).