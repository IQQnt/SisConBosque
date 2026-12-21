\# [AGENTS.md](http://AGENTS.md) — Sistema Web de Registro de Pagos y Transparencia

\# Urbanización El Bosque, Cumaná, Venezuela

\## Proyecto

Plataforma web para ASOBOSQUE (535 viviendas). MVP académico, equipo unipersonal, presupuesto cero. Usuarios suben comprobantes de pago; Junta Directiva confirma/rechaza y genera solvencias; todos visualizan el Debe-Haber mensual.

\*\*Terminología obligatoria (no traducir ni renombrar):\*\* solvencia, cuota ordinaria, recaudación extraordinaria, Debe-Haber, titular, acceso de vivienda, recibido por.

\## Stack

PHP 8.x nativo · MySQL (PDO) · Apache · Bootstrap 5 CDN · JS vanilla · sesiones PHP + `password_hash()` · [dolarapi.com](http://dolarapi.com) (cURL) · HTML imprimible para solvencias.

\*\*Prohibido:\*\* frameworks PHP (Laravel/Symfony), Composer, Tailwind, npm/webpack/vite, JWT/OAuth, Dompdf/FPDF, `DELETE FROM`.

\## Comandos

\- Verificar sintaxis PHP: `php -l archivo.php`

\- Conectar a BD local: `mysql -u root -p elbosque`

\## Commits (handoff al auditor)

Al terminar una TASK, commitear con este formato. El commit ES el handoff — no se crean archivos de handoff extra.

**Subject:** `TASK-XXX: descripción breve de lo hecho` (una línea)

**Body:**   
Files: archivo1.php, archivo2.php  
php -l: OK  
Notes: decisiones tomadas, \[POR DEFINIR\] encontrados, dependencias

**Reglas:**

\- `Files:` lista todos los archivos tocados.

\- `php -l:` resultado de verificar sintaxis en cada archivo.

\- `Notes:` lo que el auditor debe saber (decisiones, dudas, `[POR DEFINIR]`).

\- **NO marcar el checkbox** de la TASK en [`ROADMAP.md`](http://ROADMAP.md). Lo marca el auditor tras verificar el commit.

\## Estructura (flujo: Controller → Model → Repository → BD)

\- `/public/` — único dir accesible por web. `index.php` (Front Controller), `archivo.php` (proxy de uploads).

\- `/app/controllers/` — orquesta, valida sesión/rol, redirige (PRG).

\- `/app/models/` — reglas de negocio y cálculos. \*\*SIN SQL.\*\*

\- `/app/repositories/` — TODO el SQL con PDO. \*\*SIN reglas.\*\*

\- `/app/views/` — presentación. \*\*SIN lógica.\*\*

  \- `/auth/` (login, activar_cuenta, crear_password), `/setup/`, `/admin/`, `/junta/`, `/usuario/`, `/solvencias/`, `/layouts/`, `/notificaciones/`.

\- `/app/helpers/` — `auth.php`, `rol.php`, `acceso.php`, `tasa.php`, `csrf.php`, `flash.php`, `upload.php`.

\- `/app/config/` — `db.php`, `autoload.php`, `env.php`, `config.php`, `.env` (gitignored), `.env.example`.

\- `/sql/` — `schema.sql`, `seed_inicial.sql`.

\- `/scripts/` — `carga_masiva.php` (lector CSV, opcional).

\- `/storage/` — `comprobantes/`, `debe_haber/`, `logs/`. \*\*NO accesible por web.\*\*

\- Raíz: `.htaccess`, `.gitignore`, [`README.md`](http://README.md).

\## Invariantes (NUNCA romper)

\*\*Datos y SQL\*\*

\- NUNCA concatenar variables en SQL. Siempre PDO con parámetros vinculados (incluye ORDER BY/LIMIT con lista blanca).

\- NUNCA SQL fuera de `/app/repositories/`.

\- NUNCA `DELETE FROM`. Desactivar con `activo=0` / `activa=0`.

\- NUNCA reglas de negocio en vistas o controladores. Viven en models.

\- El mes de inicio de cobro de cada vivienda es `DATE_FORMAT(viviendas.creado_en, '%Y-%m')`. Meses anteriores → \*\*"no aplica"\*\* en estado de cuenta (no adeudado). Sin campo extra.

\*\*Seguridad y autenticación\*\*

\- NUNCA autorizar acceso a vivienda por `viviendas.propietario_id`. SIEMPRE `accesos_vivienda.activo=1` para usuario en sesión.

\- NUNCA auto-registro público. Solo admin/junta/equipo crean usuarios.

\- NUNCA contraseñas en texto plano. `password_hash()` siempre.

\- NUNCA `echo`/`print` de datos de usuario sin `htmlspecialchars()`.

\- NUNCA uploads con nombre original. Nombres aleatorios + validar MIME/ext/tamaño (≤5 MB) en `/storage/` + proxy PHP (`public/archivo.php`).

\- NUNCA exponer errores PHP/PDO al usuario. Log a `/storage/logs/error.log` + mensaje genérico.

\- SIEMPRE `auth.php` + `rol.php` al inicio de cada controlador. `session_regenerate_id(true)` tras login.

\- SIEMPRE CSRF token en POST (`csrf_verify()`).

\- \*\*NUNCA permitir login con `activo=0` o `password_hash IS NULL`.\*\*

\- \*\*Mensajes de login diferenciados\*\*: `activo=0` + `codigo_activacion_hash != NULL` → "Cuenta pendiente de activación"; `activo=0` + código NULL → "Cuenta desactivada. Contacta al administrador"; contraseña incorrecta o usuario inexistente → "Credenciales inválidas" (genérico).

\- \*\*Rol y `accesos_vivienda` son ortogonales\*\*: un usuario de cualquier rol (`admin`, `junta`, `usuario`) puede ser titular de una o más viviendas y operar sobre ellas como propietario (subir comprobante, ver estado de cuenta, descargar solvencia). Las funciones de "usuario" se autorizan por `accesos_vivienda.activo=1`, no por el rol.

\- \*\*Carga masiva\*\*: al crear usuario → `activo=0`, `password_hash=NULL`, `codigo_activacion_hash=<hash>`. Al activar → `activo=1`, `password_hash=<hash>`, `codigo_activacion_hash=NULL`.

\- \*\*Activación\*\*: NUNCA revelar si la cédula/email existe en el flujo de activación (mismo mensaje genérico "Credenciales de activación inválidas" para usuario inexistente y código incorrecto).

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

\## Convenciones

Variables `snake_case` · métodos `camelCase` · clases `PascalCase` · constantes `UPPER_SNAKE_CASE`. Tablas plural `snake_case`. PK `id` INT AUTO_INCREMENT. FK `<entidad_singular>_id`. Booleanos `TINYINT(1)` (\*\*NUNCA ENUM\*\*). ENUM solo para: `usuarios.rol`, `accesos_vivienda.tipo`, `pagos.tipo/metodo/estado`, `recaudaciones.estado`, `debe_haber.tipo`.

\## Roles (detalle en `docs/`[`ARCHITECTURE.md`](http://ARCHITECTURE.md))

\- `admin`: usuarios, configuración, cuota ordinaria, accesos como respaldo. NO confirma pagos.

\- `junta`: confirma/rechaza pagos, crea recaudaciones, sube Debe-Haber. Múltiples usuarios.

\- `usuario`: propietario o inquilino unificados. Sube comprobantes, consulta, descarga solvencias. Puede ser titular de viviendas (accesos_vivienda).

\## Referencias (cargar solo lo que la tarea requiera)

\- Antes de codificar una tarea, leer su definición completa (Files + Notes) en [ROADMAP.md](http://ROADMAP.md) y consultar la sección de docs/[ARCHITECTURE.md](http://ARCHITECTURE.md) o docs/[DATABASE.md](http://DATABASE.md) que la tarea referencie.

\- Modelo de datos, diccionario, reglas de integridad → \*\*`docs/DATABASE.md`\*\*

\- Decisiones arquitectónicas, flujos, \*\*DA-01 a DA-13\*\* → \*\*`docs/ARCHITECTURE.md`\*\*

\- Plan de construcción por fases → \*\*`docs/ROADMAP.md`\*\*

\## Alcance MVP

\*\*SÍ\*\*: auth (3 roles), \*\*activación de cuenta con código\*\*, viviendas + accesos, subida de comprobantes, confirmar/rechazar pagos, solvencia HTML imprimible, Debe-Haber mensual, recaudaciones extraordinarias, notificaciones persistidas, setup inicial, carga masiva de viviendas y propietarios (con exportación de CSV de códigos de activación para la Junta).

\*\*NO\*\*: auto-registro, recuperación de contraseña por autoservicio (admin regenera), framework PHP, Composer, JWT, PDF server-side, \*\*envío automático del código de activación por email (por definir)\*\*, tabla de auditoría separada, tablas `egresos`/`recaudacion_pagos`/`invitaciones`/`residentes_vivienda`/`password_resets`.

\## Pendientes POR DEFINIR (no inventar)

\- Hosting concreto (deferido).

\- Distribución del código de activación por email (deferido; la vía principal es la Junta con CSV exportado).

\- Comportamiento al desactivar `notificaciones_activas=0`.

\- Tamaño de página de paginación (provisional: 20 ítems).

\- Rate limiting en el flujo de activación (deuda técnica aceptada para el MVP).