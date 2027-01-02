\# docs/ARCHITECTURE.md — Decisiones técnicas y flujos

\# Sistema Web de Registro de Pagos y Transparencia — Urbanización El Bosque

\# Se carga cuando la tarea requiere contexto arquitectónico o un flujo concreto.

\---

\## 1. Propósito

Este documento registra las \*\*decisiones arquitectónicas\*\* (con sus alternativas y justificación) y los \*\*flujos de datos\*\* del sistema. Las restricciones críticas (los "NUNCA") viven en `AGENTS.md`. El modelo de datos vive en `docs/DATABASE.md`. El plan de construcción vive en `ROADMAP.md`.

Si vas a codificar una tarea que toca arquitectura, un flujo o una decisión de diseño, lee la sección relevante antes de escribir código.

\---

\## 2. Stack tecnológico (detalle)

| Capa | Tecnología | Notas |

| :--- | :--- | :--- |

| Backend | PHP 8.x nativo | Sin framework, sin Composer |

| BD | MySQL / MariaDB (InnoDB) | Base: `elbosque` |

| Acceso a datos | PDO | Prepared statements obligatorios |

| Servidor | Apache | `.htaccess` con rewrite + deny + security headers |

| Frontend | HTML5 + Bootstrap 5 CDN + JS vanilla | Sin build tools |

| Autenticación | Sesiones PHP + `password_hash()`/`password_verify()` | Sin JWT/OAuth. Lockout + `sesion_version` |

| Solvencias | HTML imprimible con CSS `@media print` | Sin Dompdf/FPDF |

| Tasa de cambio | dolarapi.com vía cURL | ``GET ``[`https://ve.dolarapi.com/v1/dolares/oficial/ultimo`](https://ve.dolarapi.com/v1/dolares/oficial/ultimo`) |

| Control de versiones | Git + GitHub | Ramas `main`, `develop`, `feature/*` |

| CI | GitHub Actions | `.github/workflows/ci.yml` — lint + smoke tests |

| Agente de codificación | OpenCode + DeepSeek V4.1 Flash Free (high) | Edita archivos del repo |

| Hosting | [POR DEFINIR] | Compartido gratuito o local |

\*\*Restricciones del entorno:\*\* evitar extensiones PHP poco comunes y dependencias de CLI. El despliegue se hace por FTP o panel de control.

\*\*Timezone global:\*\* UTC. `date_default_timezone_set('UTC')` en `public/index.php`. `SET time_zone = '+00:00'` en `db.php`. Vistas convierten a `America/Caracas` al mostrar.

\---

\## 3. Decisiones arquitectónicas (DA-01 a DA-15)

Cada decisión documenta: \*\*qué se decidió\*\*, \*\*qué alternativa se consideró\*\*, \*\*por qué\*\*, y \*\*qué consecuencia tiene\*\*.

\### DA-01 — PHP nativo (sin framework)

\- \*\*Decisión\*\*: PHP 8.x sin Laravel ni framework.

\- \*\*Alternativa\*\*: Laravel.

\- \*\*Justificación\*\*: equipo sin experiencia previa. Laravel exige dominar POO, MVC, Composer y Artisan; su despliegue en hosting compartido gratuito presenta limitaciones técnicas (versión de PHP, extensiones, CLI).

\- \*\*Consecuencia\*\*: código más explícito y rastreable. Se implementa manualmente lo que Laravel daría gratis: PDO, sesiones, autoload.

\### DA-02 — Arquitectura por capas con persistencia separada

\- \*\*Decisión\*\*: capas `/public → /controllers → /models → /repositories → BD`. Repositorios separados de modelos.

\- \*\*Alternativa\*\*: Clean Architecture/DDD completos; monolito sin separación; modelos que mezclan reglas y SQL.

\- \*\*Justificación\*\*: Clean Architecture y DDD son valiosos pero introducen sobrecarga de archivos/independencias en equipo unipersonal sin experiencia. El monolito desordenado produce código difícil de mantener. La separación de persistencia aísla el SQL de las reglas de negocio.

\- \*\*Consecuencia\*\*: cada capa tiene responsabilidad delimitada. Flujo: `Controlador → Modelo (reglas) → Repositorio (PDO) → BD`.

\### DA-03 — Tres roles con `admin` único y Junta Directiva multi-usuario

\- \*\*Decisión\*\*: `admin` (único en el sistema), `junta` (múltiples usuarios), `usuario` (propietario/inquilino unificados).

\- \*\*Alternativa\*\*: dos roles; un rol "tesorero" único; múltiples administradores.

\- \*\*Justificación\*\*: principio de menor privilegio. El administrador es único para centralizar usuarios/configuración y evitar privilegios administrativos dispersos; su recuperación es vía CLI (`scripts/reset_admin.php`). En la operación real, cualquier miembro de la junta confirma pagos, por lo que el rol operativo debe ser multi-usuario. Propietario e inquilino comparten rol y se distinguen por `accesos_vivienda.tipo`.

\- \*\*Consecuencia\*\*: `usuarios.rol` con tres valores. Solo puede existir un usuario con `rol='admin'`: `SetupController` se bloquea si ya existe (`UsuarioRepository::existeAdmin()`), y alta/edición de usuarios deben impedir crear o promover un segundo `admin`, así como degradar o desactivar al admin único desde la UI (recuperación vía `scripts/reset_admin.php`). Verificación/ajuste en TASK-076/TASK-077. Verificación de rol en cada controlador. Propietario vs inquilino se decide por `accesos_vivienda.tipo` (titular/inquilino), no por el rol.

\### DA-04 — Autenticación con sesiones PHP + PDO

\- \*\*Decisión\*\*: sesiones PHP + `password_hash()`/`password_verify()` + PDO con prepared statements.

\- \*\*Alternativa\*\*: JWT, OAuth, ORM.

\- \*\*Justificación\*\*: sesiones PHP nativas son suficientes para un MVP con tres roles. `password_hash()` es estándar. PDO previene inyección SQL sin ORM.

\- \*\*Consecuencia\*\*: sesión con `usuario_id`, `rol`, `nombre`, `sesion_version`. Helper `auth.php` + `rol.php` en cada controlador. Para acceso a vivienda, verificación adicional con `accesos_vivienda.activo = 1`.

\### DA-05 — Bootstrap 5 CDN (frontend)

\- \*\*Decisión\*\*: Bootstrap 5 vía CDN, sin Tailwind, sin build tools.

\- \*\*Alternativa\*\*: Tailwind CSS.

\- \*\*Justificación\*\*: Bootstrap ofrece componentes preconstruidos. HTML más limpio y semántico para un principiante. Tailwind exige compilación y HTML con alta densidad de clases.

\- \*\*Consecuencia\*\*: interfaz responsive sin proceso de build.

\### DA-06 — Hosting compartido gratuito o entorno local

\- \*\*Decisión\*\*: hosting compartido gratuito o entorno local con Apache + PHP + MariaDB.

\- \*\*Alternativa\*\*: VPS, dedicado, cloud.

\- \*\*Justificación\*\*: presupuesto cero. El hosting compartido cubre los requisitos del MVP.

\- \*\*Consecuencia\*\*: evitar dependencias de CLI o extensiones exóticas. Despliegue por FTP/panel.

\### DA-07 — OpenCode con modelos gratuitos + revisión manual

\- \*\*Decisión\*\*: OpenCode con DeepSeek V4.1 Flash Free como asistente; revisión manual obligatoria del código generado.

\- \*\*Alternativa\*\*: codificación manual exclusiva; agentes de pago.

\- \*\*Justificación\*\*: equipo sin dominio de PHP. OpenCode es open-source y gratuito. Los agentes de IA pueden generar código inseguro; por eso la revisión manual es obligatoria.

\- \*\*Consecuencia\*\*: `php -l` en cada archivo. SQL revisado manualmente. Sesiones y roles probados funcionalmente.

\### DA-08 — Tasa de cambio automatizada

\- \*\*Decisión\*\*: consumir dolarapi.com (campo `promedio`) con fallback manual.

\- \*\*Alternativa\*\*: ingreso exclusivamente manual.

\- \*\*Justificación\*\*: API gratuita sin autenticación; reduce error humano. El fallback cubre caídas de la API.

\- \*\*Consecuencia\*\*: helper `tasa.php` con cURL. Usuario/Junta puede sobrescribir la tasa en el formulario. Si la API falla, campo vacío y el usuario ingresa la tasa.

\### DA-09 — Transparencia documental (Debe-Haber)

\- \*\*Decisión\*\*: la transparencia es un documento mensual (imagen/PDF) que la Junta sube. Se elimina la tabla `egresos`.

\- \*\*Alternativa\*\*: vista calculada de ingresos vs. egresos.

\- \*\*Justificación\*\*: en la reunión con la junta se confirmó que la transparencia es un documento contable que ellos producen. Calcular egresos duplicaría trabajo.

\- \*\*Consecuencia\*\*: tabla `debe_haber`; sin `egresos`. Un archivo por período, reemplazable. Cualquier usuario autenticado lo visualiza.

\### DA-10 — Acceso a viviendas desacoplado del titular

\- \*\*Decisión\*\*: tabla `accesos_vivienda` determina qué viviendas ve cada usuario. `viviendas.propietario_id` sigue siendo el titular de la solvencia.

\- \*\*Alternativa\*\*: usar solo `propietario_id`.

\- \*\*Justificación\*\*: el titular debe seguir apareciendo en la solvencia. El inquilino necesita acceso a la vivienda sin compartir credenciales del propietario. `accesos_vivienda` permite permisos diferenciados.

\- \*\*Consecuencia\*\*: las consultas de viviendas por usuario se hacen por JOIN con `accesos_vivienda.activo = 1`, no por `propietario_id`. Al crear acceso de inquilino, se generan credenciales automáticamente; no se capturan datos personales.

\### DA-11 — Flujo de pago invertido (usuario sube, Junta confirma)

\- \*\*Decisión\*\*: el usuario sube el comprobante; la Junta confirma o rechaza; al confirmar se genera la solvencia.

\- \*\*Alternativa\*\*: la Junta registra todos los pagos manualmente.

\- \*\*Justificación\*\*: elimina transcripción manual de la Junta. Mejor auditoría (quién subió, quién confirmó, cuándo). El usuario inicia el flujo desde cualquier dispositivo.

\- \*\*Consecuencia\*\*: `pagos` con `comprobante_url`, `confirmado_por`, `confirmado_en`, `recibido_por`, `motivo_rechazo`. `estado`: `pendiente` / `aprobado` / `rechazado`. `creado_por` = quien sube (usuario). `confirmado_por` = quien confirma (Junta). Si método = efectivo, `recibido_por` = miembro de Junta que recibió el dinero; solo él puede confirmar. Para transferencia/pago móvil: cola compartida, cualquier miembro confirma.

\### DA-12 — Activación de cuenta mediante código distribuido por la Junta

\- \*\*Decisión\*\*: los usuarios creados por carga masiva se crean con `activo=0`, `password_hash=NULL` y `codigo_activacion_hash=<hash>`. La Junta distribuye un código de activación (8 caracteres hex en mayúsculas: `strtoupper(bin2hex(random_bytes(4)))`) por vía física o WhatsApp, usando un CSV exportado con `cedula, codigo_activacion`. El usuario activa su cuenta en un flujo público (`?c=Activacion&a=index`) donde ingresa cédula/email + código, y luego crea su propia contraseña. Al activar: `activo=1`, `password_hash=<hash>`, `codigo_activacion_hash=NULL`.

\- \*\*Alternativa considerada\*\*: (a) link de activación sin código (solo cédula/email); (b) auto-registro público; (c) envío automático del código por email; (d) contraseña temporal visible asignada por la Junta.

\- \*\*Justificación\*\*: las cédulas no son secretas; un link sin código permitiría a cualquiera activar la cuenta de otro antes que su dueño. El código de activación es un secreto de un solo uso que solo la Junta conoce y distribuye, manteniendo el principio de que solo personas autorizadas acceden al sistema. El auto-registro público se descarta porque la Junta debe controlar quién tiene cuenta (una vivienda = un titular). El envío automático por email queda como investigación posterior (no hay infraestructura de email garantizada con presupuesto cero). La contraseña temporal visible obligaría a un flujo de cambio forzado que se descartó.

\- \*\*Consecuencia\*\*:

  \- `usuarios` añade `codigo_activacion_hash VARCHAR(255) NULL`; `password_hash` pasa a NULL hasta la activación.

  \- Nuevo controlador público `ActivacionController` y dos vistas (`activar_cuenta.php`, `crear_password.php`).

  \- Nuevo CU-12 "Activar cuenta".

  \- La carga masiva (TASK-012) genera el código por fila, guarda su hash y exporta un CSV aparte con el código en texto plano para la Junta.

  \- El login (`AuthController`) diferencia tres estados: activo, pendiente de activación (`activo=0` con código), desactivada (`activo=0` sin código).

  \- Riesgo aceptado: sin rate limiting en el flujo de activación (mitigado por código de 8 hex chars, 4.3 mil millones de combinaciones). El login sí tiene lockout (ver DA-14).

\### DA-13 — Mes de inicio de cobro derivado de la fecha de carga

\- \*\*Decisión\*\*: el mes de inicio de cobro de cada vivienda se calcula en PHP: convertir `viviendas.creado_en` (UTC) a `America/Caracas`, luego `format('Y-m')`. Los meses anteriores a esa fecha se muestran como "no aplica" en el estado de cuenta (CU-03). No se crea un campo extra.

\- \*\*Alternativa considerada\*\*: (a) columna explícita `viviendas.mes_inicio_cobro VARCHAR(7)` seteada manualmente por el admin; (b) parámetro global en `configuracion` aplicable a todas las viviendas; (c) `DATE_FORMAT(viviendas.creado_en, '%Y-%m')` directo en MySQL.

\- \*\*Justificación\*\*: la fecha de carga masiva es el momento en que la vivienda empieza a existir en el sistema y, por tanto, el primer mes exigible de cobro. Derivarlo automáticamente evita un campo que el admin tendría que setear manualmente y que podría quedar desincronizado con la realidad. Refleja el principio de que el mes de la carga es el primer mes adeudado. \*\*No se usa `DATE_FORMAT` de MySQL\*\* porque `creado_en` está en UTC y el mes debe calcularse en hora Venezuela; `CONVERT_TZ` requiere la tabla de timezones cargada en MySQL (puede no estar en hosting compartido). La alternativa (b) sería útil si la Junta quisiera cargar en diciembre pero cobrar desde enero; no es el caso actual.

\- \*\*Consecuencia\*\*:

  \- No se añade ningún campo nuevo a `viviendas` ni a `configuracion`.

  \- CU-03 (estado de cuenta) marca los meses anteriores al mes de inicio de cobro como "no aplica" (badge gris), no como "adeudado".

  \- El cálculo se hace en PHP al construir el array de 12 meses; no requiere persistencia.

  \- Si en el futuro la Junta necesita un desfase (cargar en diciembre, cobrar desde enero), se evalúa introducir la columna explícita `mes_inicio_cobro` (opción a) sin romper el modelo actual.

\### DA-14 — Login lockout por intentos fallidos

\- \*\*Decisión\*\*: 5 intentos fallidos de `password_verify()` → bloqueo de 15 minutos. Campos `usuarios.intentos_fallidos` (INT, DEFAULT 0) y `usuarios.bloqueado_hasta` (DATETIME, NULL, UTC).

\- \*\*Alternativa considerada\*\*: (a) sin lockout (aceptar deuda técnica); (b) lockout con rate limiting por IP; (c) CAPTCHA.

\- \*\*Justificación\*\*: el login sin lockout permite fuerza bruta de contraseñas contra cédulas/emails conocidos. Un lockout de 5 intentos / 15 min es la mitigación mínima viable sin infraestructura adicional (no hay rate limiting por IP en PHP nativo sin Redis/memcached). El umbral 5/15min es estándar de la industria.

\- \*\*Consecuencia\*\*:

  \- Login exitoso o reset de contraseña por admin → `intentos_fallidos = 0`, `bloqueado_hasta = NULL`.

  \- Si `bloqueado_hasta > NOW()` → "Cuenta bloqueada temporalmente. Intenta de nuevo en X minutos."

  \- El mensaje de bloqueo revela que la cuenta existe. Trade-off aceptado (documentado en riesgos).

  \- Los casos "pendiente de activación" y "cuenta desactivada" NO cuentan como intento fallido (no se ejecuta `password_verify()`).

  \- El lockout se evalúa antes de `password_verify()` (si está bloqueado, no se verifica contraseña).

  \- \*\*No hay rate limiting en activación ni en subir comprobante\*\* (decisión): activación mitigada por código de 8 hex chars; subir comprobante mitigado por `clave_unica`.

\### DA-15 — Invalidación de sesión por cambio de cuenta (`sesion_version`)

\- \*\*Decisión\*\*: `usuarios.sesion_version INT NOT NULL DEFAULT 1`. Al login se guarda en `$_SESSION['sesion_version']`. `auth.php` compara en cada petición (SELECT). Incrementa `sesion_version` cualquier cambio de cuenta que deba invalidar sesiones: reset de contraseña (admin), cambio de rol y desactivación del usuario (y cambio voluntario si se implementa). Si no coincide → sesión destruida + redirect a login con flash neutro \*\*"Tu sesión expiró por un cambio en tu cuenta. Inicia sesión de nuevo."\*\* (no revela si fue contraseña, rol o desactivación). Detalle de comparación en 5.4.

\- \*\*Alternativa considerada\*\*: (a) no invalidar sesiones (deuda de seguridad); (b) destruir sesiones recorriendo archivos de sesión del servidor (complejo, requiere acceso a filesystem de sesiones); (c) usar Redis/memcached (fuera de alcance, presupuesto cero).

\- \*\*Justificación\*\*: si un admin resetea la contraseña de un usuario comprometido, cambia su rol o lo desactiva, el atacante con sesión activa sigue dentro hasta que expire `gc_maxlifetime` (2h). La invalidación inmediata es seguridad básica. `sesion_version` es la solución mínima sin infraestructura extra.

\- \*\*Consecuencia\*\*: 1 SELECT extra por request en `auth.php`. Columna nueva en `usuarios`. Incrementan el campo: reset de contraseña (TASK-057), cambio de rol y desactivación (TASK-053/TASK-056), y cambio voluntario (si se implementa). Ver `docs/ARCHITECTURE.md` 5.4 y `docs/DATABASE.md` 4.1.

\---

\## 4. Capas y responsabilidades

| Capa | Ruta | Responsabilidad | PROHIBIDO |

| :--- | :--- | :--- | :--- |

| Punto de entrada | `/public/` | Front Controller + assets + proxy de uploads | Lógica de negocio |

| Controladores | `/app/controllers/` | Validar sesión/rol/CSRF/acceso; orquestar; redirigir (PRG) o cargar vista | SQL directo; lógica de negocio; HTML embebido salvo redirección |

| Modelos | `/app/models/` | Entidades, reglas de negocio, cálculos | SQL; `$_SESSION`/`$_POST`; HTML |

| Repositorios | `/app/repositories/` | TODO el SQL con PDO; CRUD; transacciones | Reglas de negocio; HTML |

| Vistas | `/app/views/` | Presentación HTML/PHP; reciben variables preparadas | SQL; reglas; acceso a PDO |

| Helpers | `/app/helpers/` | `auth`, `rol`, `acceso`, `tasa`, `csrf`, `flash`, `upload`, `validation`, `error`, `format`, `request_id` | Lógica de negocio de un módulo |

| Config | `/app/config/` | `db.php`, `autoload.php`, `env.php`, `config.php`, `routes.php` | Lógica de negocio |

\*\*Flujo obligatorio:\*\* `Controlador → Modelo → Repositorio → BD`. Las vistas no llaman a repositorios. Los modelos no llaman a la BD directamente.

\*\*Repositorios:\*\* `UsuarioRepository`, `ViviendaRepository`, `AccesoViviendaRepository`, `PagoRepository`, `RecaudacionRepository`, `DebeHaberRepository`, `NotificacionRepository`, `ConfiguracionRepository`.

\*\*Controladores:\*\* `AuthController`, `SetupController`, `ActivacionController`, `DashboardController`, `UsuarioController`, `ViviendaController`, `AccesoViviendaController`, `PagoController`, `SolvenciaController`, `RecaudacionController`, `DebeHaberController`, `NotificacionController`, `ConfiguracionController`.

\---

\## 5. Infraestructura

\### 5.1 Routing del Front Controller (method-aware)

\- Query string: `public/index.php?c=Auth&a=login`

\- `c` = controlador sin sufijo `Controller` (`Auth` → `AuthController`)

\- `a` = método/acción (`login` → `AuthController::login()`)

\- Valores por defecto si faltan: `c=Auth`, `a=login`

\- \*\*Whitelist de rutas\*\* en `app/config/routes.php`. Array `controlador => ['accion' => ['GET', 'POST']]`.

\- `public/index.php` valida `c` y `a` contra la whitelist. Si la ruta no está permitida → `render_error(404)`.

\- \*\*Validación de método HTTP\*\*: `$_SERVER['REQUEST_METHOD']` debe estar en la lista de métodos permitidos para la acción. Si no → `render_error(405)`.

\- Instanciación: `new {$c}Controller()` → `->{$a}()`

\- Toda acción nueva de controlador debe agregarse a `routes.php`. El auditor verifica la correspondencia.

\*\*Contenido de `app/config/routes.php`:\*\*

\`\`\`php

&lt;?php

return [

'Auth'           =&gt; \['login' =&gt; \['GET', 'POST'\], 'logout' =&gt; \['POST'\]\],

'Setup'          =&gt; \['index' =&gt; \['GET', 'POST'\], 'crear' =&gt; \['POST'\]\],

'Activacion'     =&gt; \['index' =&gt; \['GET'\], 'verificarCodigo' =&gt; \['POST'\], 'crearPassword' =&gt; \['GET', 'POST'\]\],

'Dashboard'      =&gt; \['index' =&gt; \['GET'\]\],

'Usuario'        =&gt; \['listar' =&gt; \['GET'\], 'crear' =&gt; \['GET', 'POST'\], 'editar' =&gt; \['GET', 'POST'\], 'desactivar' =&gt; \['POST'\], 'resetPassword' =&gt; \['GET', 'POST'\]\],

'Vivienda'       =&gt; \['listar' =&gt; \['GET'\], 'crear' =&gt; \['GET', 'POST'\], 'editar' =&gt; \['GET', 'POST'\]\],

'AccesoVivienda' =&gt; \['crearInquilino' =&gt; \['POST'\], 'revocar' =&gt; \['POST'\]\],

'Pago'           =&gt; \['subirComprobante' =&gt; \['GET', 'POST'\], 'confirmar' =&gt; \['POST'\], 'rechazar' =&gt; \['POST'\]\],

'Solvencia'      =&gt; \['ver' =&gt; \['GET'\], 'estadoCuenta' =&gt; \['GET'\]\],

'Recaudacion'    =&gt; \['crear' =&gt; \['GET', 'POST'\], 'listar' =&gt; \['GET'\], 'cerrar' =&gt; \['POST'\], 'verActivas' =&gt; \['GET'\]\],

'DebeHaber'      =&gt; \['subir' =&gt; \['GET', 'POST'\], 'ver' =&gt; \['GET'\]\],

'Notificacion'   =&gt; \['listar' =&gt; \['GET'\], 'marcarLeida' =&gt; \['POST'\]\],

'Configuracion'  =&gt; \['index' =&gt; \['GET', 'POST'\], 'actualizar' =&gt; \['POST'\]\],

];

### 5.2 Autoload

`app/config/autoload.php` con `spl_autoload_register`. Mapeo por sufijo:

- `*Controller` → `/app/controllers/{Clase}.php`
- `*Repository` → `/app/repositories/{Clase}.php`
- Resto → `/app/models/{Clase}.php`
- Helpers se cargan con `require_once` (no son clases)

### 5.3 `.htaccess` (raíz)

- RewriteRule todo a `public/index.php` con condiciones `!-f` y `!-d`
- `Require all denied` para `/app`, `/sql`, `/storage`, `/scripts`
- `Options -Indexes`
- `php_flag display_errors Off` en producción
- **Security headers**:
  - `Header set X-Frame-Options "DENY"`
  - `Header set X-Content-Type-Options "nosniff"`
  - `Header set Referrer-Policy "strict-origin-when-cross-origin"`
  - `Header set Permissions-Policy "geolocation=(), microphone=(), camera=()"`
  - ``Header set Content-Security-Policy "default-src 'self'; style-src 'self' ``[`https://cdn.jsdelivr.net`](https://cdn.jsdelivr.net)`; script-src 'self'"`

### 5.4 Configuración de sesión

En `public/index.php` antes de `session_start()`:

- `date_default_timezone_set('UTC')`
- `session.cookie_httponly = 1`
- `session.cookie_samesite = Lax`
- `session.use_strict_mode = 1`
- `session.use_only_cookies = 1`
- `session.gc_maxlifetime = 7200`
- `session.cookie_secure = 1` en producción (HTTPS), `0` en local

En `app/config/db.php` tras conectar:

- `$pdo->exec("SET time_zone = '+00:00'")`

Tras login exitoso: `session_regenerate_id(true)`.

`sesion_version` **(invalidación de sesión)**: tras login exitoso, `$_SESSION['sesion_version'] = $usuario['sesion_version']`. `auth.php` después de verificar sesión activa, consulta `SELECT sesion_version FROM usuarios WHERE id = :id` y compara con `$_SESSION['sesion_version']`. Si no coincide → `session_destroy()` + flash "Tu sesión expiró por un cambio en tu cuenta. Inicia sesión de nuevo." + redirect a login. El mensaje es neutro ante cambios de cuenta (contraseña, rol o desactivación); ver DA-15. Costo: 1 SELECT por request. Aceptable para MVP.

### 5.5 CSRF

- Token único por sesión en `$_SESSION['csrf_token']`
- `csrf_token()`: genera con `random_bytes(32)` si no existe
- `csrf_field()`: imprime `<input type="hidden" name="csrf_token" value="...">`
- `csrf_verify()`: en todo POST, compara con `hash_equals()`; fallo → `render_error(403)` + log
- Token se regenera tras login exitoso

### 5.6 Flash messages

- `flash_set('error', 'mensaje')` → `$_SESSION['flash']['error']`
- `flash_set('exito', 'mensaje')` → `$_SESSION['flash']['exito']`
- `flash_get('error')` / `flash_get('exito')`: lee y limpia
- Patrón PRG: POST → proceso → redirect con flash → GET muestra vista

### 5.7 Logging

- `error_log()` a `/storage/logs/error.log`
- `error_reporting(E_ALL)`
- `display_errors=Off` en producción, `On` en local
- Front controller captura excepciones no manejadas: log con stack trace + `render_error(500)`

### 5.8 Uploads

- Directorio: `/storage/comprobantes/` y `/storage/debe_haber/`
- Nombres aleatorios (ej. `bin2hex(random_bytes(16)) . '.' . $ext`)
- Validar MIME real (finfo) + extensión + tamaño (≤5 MB)
- Servir vía proxy `public/archivo.php?id=XYZ` que valida sesión y autorización antes de `readfile()`
- Helper `upload.php` con `validarYGuardar($file, $subcarpeta)`
- **Límites PHP vs límite de negocio**: el límite de negocio es 5 MB (validado en `upload.php`). PHP requiere `upload_max_filesize >= 8M` y `post_max_size >= 10M` para que archivos >5MB lleguen al validador (que los rechaza con "El archivo excede 5 MB"). Configurar en:
  - Sandbox: `php -d upload_max_filesize=8M -d post_max_size=10M -S 0.0.0.0:8000 -t public`
  - Producción (hosting): `php.ini` del panel o `.htaccess` con `php_value upload_max_filesize 8M` / `php_value post_max_size 10M` (si el hosting permite `.htaccess` con `mod_php`; en PHP-FPM, `php.ini` del pool o panel).

### 5.9 Setup inicial

- Si no existe ningún usuario con `rol = 'admin'`, redirigir a `?c=Setup&a=index`
- Formulario: nombre, cédula, email, contraseña del primer admin
- Al crear, en transacción:
  1. `INSERT usuarios` (`rol='admin'`, `activo=1`, `password_hash`)
  2. `INSERT configuracion` (`id=1`, `cuota_ordinaria_usd=8.00`, `actualizado_por=<id del admin>`, `actualizado_en=NOW()`)
- Tras crear el admin: setup queda bloqueado (403 o redirección al login)

### 5.10 Carga inicial de viviendas y propietarios

- Después del setup (TASK-009), ejecutar el script de carga masiva (`sql/seed_inicial.sql` o `scripts/carga_masiva.php` si se prefiere PHP CLI para leer CSV).
- El script lee un CSV proporcionado por la junta (convertido desde Excel) con columnas: `codigo_vivienda`, `cedula_propietario`, `nombre_propietario`, `email_propietario`. Formato de `codigo_vivienda`: `R1`, `R2`, etc.
- Por cada fila del CSV, en transacción:
  1. `INSERT usuarios` (`rol='usuario'`, `cedula`, `nombre`, `email`, `password_hash=NULL`, `activo=0`, `codigo_activacion_hash=<hash>`)
  2. `INSERT viviendas` (`codigo`, `propietario_id=<id del propietario>`, `activa=1`, `creado_en=NOW()`)
  3. `INSERT accesos_vivienda` (`usuario_id=<id>`, `vivienda_id=<id>`, `tipo='titular'`, `activo=1`, `creado_por=<admin del setup>`)
- Si una fila falla, se reporta y se aborta. No queda ninguno de los tres registros a medias (transacción).
- El script NO inserta `configuracion` (ya lo hace el setup en TASK-009).
- El script exporta un CSV aparte con `cedula, codigo_activacion` (código en texto plano) para que la junta lo distribuya (físico o WhatsApp).
- Los propietarios quedan en estado **pendiente de activación** (`activo=0`, `password_hash=NULL`, `codigo_activacion_hash != NULL`) hasta que completen el flujo de activación (CU-12).
- El mes de inicio de cobro de cada vivienda se calcula en PHP: convertir `creado_en` (UTC) a `America/Caracas`, luego `format('Y-m')`. Corresponde al mes de la carga masiva.
- **\[POR DEFINIR\]:** distribución del código de activación por email (la distribución principal es la junta con el CSV exportado).

### 5.11 Sesión expirada y redirect

- `auth.php` detecta sesión expirada (`!isset($_SESSION['usuario_id'])`):
  - Si el método es GET: guarda `$_SERVER['REQUEST_URI']` en `$_SESSION['redirect_after_login']`.
  - Si el método es POST: NO guarda (el POST se pierde; el usuario vuelve a llenar el formulario).
  - Flash: `"Tu sesión expiró. Inicia sesión de nuevo."`
  - Redirige a `?c=Auth&a=login` (no aplica `render_error`).
- `AuthController::login` exitoso: si `$_SESSION['redirect_after_login']` existe, redirige ahí; si no, al dashboard. Limpia la variable.
- **Open redirect**: validar el redirect con regex `^(\/|\?)`. Si falla → dashboard.

### 5.12 Manejo de errores HTTP

- Helper `app/helpers/error.php` con `render_error($code, $debug_info = null)`:
  - `http_response_code($code)`
  - `require __DIR__ . "/../views/errors/{$code}.php"`
  - `exit`
- Vistas en `/app/views/errors/`: `403.php`, `404.php`, `405.php`, `500.php`.
- Cada vista:
  - Usa navbar si hay sesión (`$_SESSION['usuario_id']` existe), standalone con link "Ir al login" si no hay sesión.
  - Mensaje claro y honesto (sin stack trace).
  - Link "Volver al inicio" o "Volver a mi dashboard".
- **Códigos**:
  - `403`: denegación (rol, acceso a vivienda, CSRF, setup ya existe admin).
  - `404`: ruta no permitida en whitelist, recurso inexistente (ej. `pago_id` no encontrado).
  - `405`: método HTTP no permitido para la acción (ej. GET a `Pago/confirmar`).
  - `500`: excepción no capturada, error de BD, error de PHP.
- **Debug (solo** `APP_ENV=local`**)**: `render_error(500, $debug_info)` muestra clase, mensaje, archivo y línea debajo del mensaje genérico. En `APP_ENV=production`: nunca.
- `error_log()` siempre, independientemente de `APP_ENV`.

### 5.13 Validación de formularios

**Dos formas de respuesta ante errores:**

| Forma                                             | Cuándo se usa                                                                                                                            | Cómo funciona                                                                                                                                                                                                                                   |
| ------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Forma B** (errores por campo + preservar input) | Formularios de datos: subir comprobante, crear vivienda, crear acceso, crear recaudación, subir Debe-Haber, crear usuario, configuración | Valida TODOS los campos. Acumula errores en array. `flash_set('errores', $errores)` + `old_set($_POST)` + redirect. Vista: mensaje rojo debajo de cada campo inválido + resumen arriba ("Corrige N campos") + input preservado con `old_get()`. |
| **Forma A** (flash + redirect)                    | Login, setup, activación                                                                                                                 | Un solo mensaje genérico. Redirige al form vacío.                                                                                                                                                                                               |

**HTML5** (`required`, `type="number"`, `maxlength`) para UX + **PHP siempre re-valida** en el servidor.

**Helpers** `app/helpers/validation.php`:

- `old_set($array)` → `$_SESSION['old'] = $array`
- `old_get($key, $default = '')` → `$_SESSION['old'][$key] ?? $default`
- `old_clear()` → `unset($_SESSION['old'])`

**Flujo POST inválido (Forma B):**

1. Controlador valida TODOS los campos → `$errores = ['monto_usd' => '...', 'referencia' => '...']`
2. `flash_set('errores', $errores)` + `old_set($_POST)` + `redirect(?c=Pago&a=subirComprobante)`
3. Vista: `$errores = flash_get('errores')` → pinta error por campo. `old_get('monto_usd', '')` → preserva input.

**Flujo POST válido (Forma B):**

1. Procesar
2. `old_clear()`
3. Redirect con flash de éxito

### 5.14 Timezone

- **UTC global.** `date_default_timezone_set('UTC')` en `public/index.php` (antes de `session_start()`). `SET time_zone = '+00:00'` en `db.php` tras conectar.
- Campos `DATETIME` (`creado_en`, `actualizado_en`, `confirmado_en`, `subido_en`, `revocado_en`, `bloqueado_hasta`) se guardan en **UTC**.
- Campos `DATE` (`fecha_pago`, `fecha_limite`) y `VARCHAR(7)` (`periodo`) **no tienen timezone**; se guardan tal cual los ingresa el usuario.
- **Vistas**: convertir UTC → `America/Caracas` al mostrar con `format_fecha()` / `format_fecha_corta()` (helpers en `app/helpers/format.php`).
- **Mes de inicio de cobro (DA-13)**: calcular en PHP convirtiendo `creado_en` (UTC) a `America/Caracas`, luego `format('Y-m')`. **No usar** `DATE_FORMAT` **de MySQL ni** `CONVERT_TZ`**.**
- Ejemplo: pago subido el 31 de diciembre 2026 a las 22:00 hora Venezuela → `creado_en` en BD = `2027-01-01 02:00:00` (UTC). En vista: `format_fecha()` → `31/12/2026 22:00`. `periodo` (`2026-12`) lo ingresa el usuario y se guarda tal cual. `fecha_pago` (`2026-12-31`) se guarda tal cual. Mes de inicio de cobro: PHP convierte `creado_en` a `America/Caracas` → `2026-12`.

### 5.15 Idempotencia

Ver `docs/DATABASE.md` sección 5.4 para el detalle completo. Resumen:

- **Confirmar/rechazar pago**: `UPDATE pagos SET ... WHERE id=:id AND estado='pendiente'`. Si `rowCount() === 0` → flash "Este pago ya fue procesado por otro miembro de la Junta". Sin notificación.
- **Subir comprobante ordinario**: `pagos.clave_unica = "O-{vivienda_id}-{periodo}"` (UNIQUE). Si el INSERT choca con UNIQUE → flash "Ya tienes un pago pendiente o aprobado para este período."
- **Crear acceso de inquilino**: `accesos_vivienda.request_id` UUID v4 UNIQUE. Si choca con UNIQUE → redirect a éxito.
- **Crear recaudación**: `recaudaciones.request_id` UUID v4 UNIQUE. Si choca con UNIQUE → redirect a éxito.
- **Crear vivienda / crear usuario**: UNIQUE en BD (`viviendas.codigo`, `usuarios.email/cedula/username`) → el segundo INSERT falla.
- **Setup / Activar cuenta**: bloqueado por lógica.
- **Debe-Haber**: `INSERT ... ON DUPLICATE KEY UPDATE` (upsert atómico).
- **Doble clic mitigación UX**: JS deshabilita el botón submit al enviar (`onsubmit="this.querySelector('button[type=submit]').disabled=true;..."`). No elimina la race, es UX extra.
- **No implementado**: rate limiting en activación y subir comprobante (mitigados por código 8 hex chars y `clave_unica`).

**Helper** `app/helpers/request_id.php`: `generar()` (UUID v4), `field()` (input hidden con `name="_request_id"`). Aplicado solo a crear acceso de inquilino y crear recaudación.

### 5.16 Rate limiting (login lockout)

Ver DA-14. Detalle de implementación:

- Campos: `usuarios.intentos_fallidos` (INT, DEFAULT 0), `usuarios.bloqueado_hasta` (DATETIME, NULL, UTC).
- Umbral: **5 intentos fallidos** → bloqueo **15 minutos**.
- Flujo en `AuthController::login`:
  1. Buscar usuario (query única, LIMIT 2).
  2. Si no existe → "Credenciales inválidas" (genérico, no toca contador).
  3. Si `password_hash IS NULL` o (`activo=0` y `codigo_activacion_hash != NULL`) → "Cuenta pendiente de activación" (no cuenta como intento).
  4. Si `activo=0` y `codigo_activacion_hash IS NULL` → "Cuenta desactivada" (no cuenta como intento).
  5. Si `bloqueado_hasta > NOW()` → "Cuenta bloqueada temporalmente. Intenta de nuevo en X minutos."
  6. `password_verify()`:
     - Si OK → reset `intentos_fallidos=0`, `bloqueado_hasta=NULL`. Crea sesión. Redirect.
     - Si falla → incrementa `intentos_fallidos`. Si ≥5: setea `bloqueado_hasta = NOW() + 15 min`, resetea `intentos_fallidos = 0`. Devuelve "Credenciales inválidas".
- Reset admin (TASK-057): también resetea `intentos_fallidos=0, bloqueado_hasta=NULL` e incrementa `sesion_version`.
- Trade-off aceptado: el mensaje de bloqueo revela que la cuenta existe.
- **Sin rate limiting en activación ni en subir comprobante.**

### 5.17 Migraciones

- `sql/schema.sql`: schema inicial completo (referencia). Se ejecuta UNA VEZ en BD limpia.
- `sql/migrations/NNN_descripcion.sql`: cambios incrementales de schema posteriores a la entrega inicial.
- `scripts/migrate.php`: CLI que aplica migraciones pendientes en orden numérico. Registra en tabla `migraciones_aplicadas`.
- **Regla**: después de la entrega inicial, `schema.sql` NO se modifica. Todo cambio va como migración.
- En producción (hosting): ejecutar el SQL manualmente vía phpMyAdmin y registrar la fila en `migraciones_aplicadas`.
- Cada migración incluye `-- rollback` documentado en comentarios.

**Flujo de** `scripts/migrate.php`**:**

1. Conecta a BD (lee `.env`).
2. `SELECT nombre FROM migraciones_aplicadas`.
3. Lista archivos en `sql/migrations/*.sql` ordenados numéricamente.
4. Para cada archivo no aplicado: ejecuta el SQL (transacción por archivo), inserta en `migraciones_aplicadas`.
5. Reporta cuántas migraciones aplicó.

### 5.18 Testing y CI

**Smoke tests** (`tests/smoke.php`):

- Script PHP CLI que pega a endpoints clave con cURL.
- Verifica: `?c=Auth&a=login` (GET 200), `?c=RutaX&a=x` (GET 404), `?c=Setup&a=index` (GET 200 en BD limpia / 403 si hay admin), `/app/config/db.php` directo (403), `?c=Activacion&a=index` (GET 200), `?c=Pago&a=confirmar` por GET (405).
- Se ejecuta manualmente antes de cada release o vía CI.

**CI** (`.github/workflows/ci.yml`):

- Trigger: push a `main`/`develop`, pull requests.
- Steps: checkout → `php -v` → `find . -name '*.php' -exec php -l {} \;` → `git diff --check` → (opcional) levantar MariaDB + Apache + ejecutar `smoke.php`.
- No es CI completa con deploy. Es lint + smoke.

**Lo que NO hay:**

- Sin tests unitarios (PHPUnit/Pest). El auditor revisa código manualmente.
- Sin tests de integración automatizados. Las pruebas funcionales son manuales.
- El auditor (agente IA) es la capa de revisión entre commits.

### 5.19 Recuperación de admin

Si el admin olvida su contraseña o se bloquea tras 5 intentos fallidos:

- `scripts/reset_admin.php` (CLI, requiere SSH/terminal al servidor).
- Uso: `php scripts/reset_admin.php <email_o_cedula>`
- Hace: `UPDATE usuarios SET password_hash=:nuevo, sesion_version=sesion_version+1, intentos_fallidos=0, bloqueado_hasta=NULL WHERE (email=:x OR cedula=:x) AND rol='admin'`. Muestra la nueva contraseña UNA SOLA VEZ.
- No hay UI web (riesgo de seguridad). En hosting compartido: ejecutar el SQL equivalente vía phpMyAdmin.

---

## 6. Flujos detallados

### 6.1 Petición HTTP

Navegador → Apache + .htaccess → public/index.php

├─ Configura sesión + timezone UTC

├─ Carga config/autoload + env + config + db + helpers

├─ Lee c (controlador) y a (acción) de $\_GET

├─ Valida contra whitelist (routes.php) → 404 si no permitida

├─ Valida método HTTP contra routes.php → 405 si no permitido

├─ Instancia Controlador → llama acción

│

Controlador:

│ ├─ auth.php (sesión activa; compara sesion\_version; guarda redirect\_after\_login en GET si expiró)

│ ├─ rol.php (rol permitido)

│ ├─ acceso.php (accesos\_vivienda.activo=1) si aplica

│ ├─ csrf\_verify() si POST

│ ├─ Recibe datos del formulario

│ ├─ Invoca Modelo/Repositorio

│ ├─ Redirige (PRG) con flash O carga vista

│

Modelo → Repositorio → BD (PDO prepared)

### 6.2 Autenticación

1. Usuario accede a `public/index.php` → si no hay sesión, redirige a `?c=Auth&a=login`
2. Ingresa email, cédula o username + contraseña
3. Query única: `SELECT * FROM usuarios WHERE email = :id OR cedula = :id OR username = :id LIMIT 2`
4. Si `num_rows === 1`:
   - Si `bloqueado_hasta > NOW()` → "Cuenta bloqueada temporalmente. Intenta de nuevo en X minutos."
   - Si `password_hash IS NULL` o (`activo = 0` y `codigo_activacion_hash IS NOT NULL`) → "Cuenta pendiente de activación. Revisa tu código de activación."
   - Si `activo = 0` y `codigo_activacion_hash IS NULL` → "Cuenta desactivada. Contacta al administrador."
   - Si `password_verify()` falla → incrementa `intentos_fallidos`. Si ≥5: `bloqueado_hasta = NOW() + 15 min`, `intentos_fallidos = 0`. Devuelve "Credenciales inválidas" (genérico).
   - Si `password_verify()` OK → reset `intentos_fallidos=0`, `bloqueado_hasta=NULL`. Crea sesión.
5. Si `num_rows === 0` → "Credenciales inválidas" (mismo mensaje, no revelar si el usuario existe)
6. Crea sesión: `$_SESSION['usuario_id']`, `['rol']`, `['nombre']`, `['sesion_version']`
7. `session_regenerate_id(true)`
8. Si `$_SESSION['redirect_after_login']` existe (validado con regex `^(\/|\?)`), redirige ahí. Limpia la variable. Si no, redirige a dashboard según rol: `dashboard/admin`, `dashboard/junta`, `dashboard/usuario`.
9. Cada petición posterior: `auth.php` (compara `sesion_version`) + `rol.php`

**Reglas:**

- Un usuario con `activo = 0` no puede iniciar sesión. Los mensajes de error diferencian "pendiente de activación" de "desactivada".
- La pantalla de login muestra un link público "Activar cuenta" → `?c=Activacion&a=index` para que los usuarios creados por carga masiva puedan activar su cuenta.
- Mensaje genérico "Credenciales inválidas" cuando el usuario no existe o la contraseña es incorrecta (no revelar cuál falló).
- Lockout: ver DA-14 y sección 5.16.
- Sesión expirada: ver sección 5.11.
- `sesion_version`: ver DA-15 y sección 5.4.

### 6.3 Integración [dolarapi.com](https://dolarapi.com/)

- Endpoint: ``GET ``[`https://ve.dolarapi.com/v1/dolares/oficial/ultimo`](https://ve.dolarapi.com/v1/dolares/oficial/ultimo) (sin auth)
- Respuesta JSON: campo `promedio` (tasa oficial BCV) + `fechaActualizacion`
- Helper `tasa.php`: `obtenerTasaOficial()` con cURL → devuelve `promedio` o `null`
- Se usa al cargar el formulario de subida de comprobante (CU-02)
- Usuario puede sobrescribir la tasa antes de guardar
- Si `null`: campo vacío, valor por defecto (0 o último conocido); usuario ingresa manualmente
- Tasa aplicada se guarda en `pagos.tasa`

### 6.4 Subida de comprobante de pago (CU-02)

1. Usuario con `accesos_vivienda.activo = 1` accede a "Subir comprobante de pago"
2. Formulario (Forma B: errores por campo + preservar input): vivienda (solo accesos activos), tipo (ordinario/extraordinario), período (YYYY-MM), monto USD, tasa (precargada desde [dolarapi.com](https://dolarapi.com/), editable), monto Bs (calculado), referencia (últimos 4), banco, método (transferencia/pago móvil/efectivo), comprobante (imagen/PDF), "Recibido por" (visible solo si efectivo)
3. Si tipo = ordinario: precarga concepto y monto desde `configuracion.cuota_ordinaria_usd`. Verifica que no exista pago aprobado para `(vivienda_id, periodo)`. Setea `clave_unica = "O-{vivienda_id}-{periodo}"`.
4. Si tipo = extraordinario: selector opcional de recaudaciones activas; si selecciona, precarga concepto y monto. `clave_unica = NULL`.
5. Valida formato/tamaño (JPG, PNG, PDF, ≤5 MB). Almacena con nombre aleatorio en `/storage/comprobantes/`
6. Inserta `pagos` con `estado = 'pendiente'`, `creado_por` = sesión, `recibido_por` = seleccionado (si efectivo), `clave_unica` (si ordinario). En transacción.
   - Si el INSERT choca con UNIQUE (`clave_unica`) → rollback + flash "Ya tienes un pago pendiente o aprobado para este período."
7. Crea notificación a la Junta (todos o solo `recibido_por` según método). En la misma transacción.
8. Redirige con flash de éxito

**Validación Forma B:** si hay errores → `flash_set('errores', $errores)` + `old_set($_POST)` + redirect al form. Vista pinta error por campo + preserva input.

### 6.5 Confirmación / rechazo de pago (CU-10)

1. Miembro de Junta ve cola de pagos `pendiente`
   - Si `recibido_por` está definido (efectivo): solo ve los que le corresponden
   - Si no (transferencia/pago móvil): ve todos
2. Selecciona un pago. Ve detalle: vivienda, propietario, tipo, período, montos, tasa, referencia, método, comprobante (vía proxy), usuario que subió, fecha
3. Confirma o rechaza
4. **Confirmar**:
   - `UPDATE pagos SET estado='aprobado', confirmado_por=:uid, confirmado_en=NOW(), solvencia_codigo=:cod WHERE id=:id AND estado='pendiente'`
   - `solvencia_codigo` = `'EB-' . date('Y') . '-' . str_pad($id, 6, '0', STR_PAD_LEFT)` (formato `EB-2026-000123`)
   - Si `rowCount() === 0` → rollback + flash "Este pago ya fue procesado por otro miembro de la Junta". Sin notificación.
   - Si `rowCount() === 1` → `INSERT notificacion` (usuario que subió, tipo `pago_confirmado`). Commit.
   - Valida: si `metodo='efectivo'` y `recibido_por != sesión` → `render_error(403)`.
   - `clave_unica` se mantiene (no se toca).
5. **Rechazar**:
   - Exige `motivo_rechazo` no vacío
   - `UPDATE pagos SET estado='rechazado', motivo_rechazo=:motivo, clave_unica=NULL WHERE id=:id AND estado='pendiente'`
   - Si `rowCount() === 0` → rollback + flash "Este pago ya fue procesado". Sin notificación.
   - Si `rowCount() === 1` → `INSERT notificacion` (usuario que subió, tipo `pago_rechazado`). Commit.
6. Redirige a cola de pendientes con flash

### 6.6 Subida de Debe-Haber (CU-06)

1. Miembro de Junta accede a "Subir Debe-Haber"
2. Selecciona período (YYYY-MM). Adjunta imagen o PDF
3. Valida formato/tamaño (JPG, PNG, PDF, ≤5 MB)
4. Determina `tipo` ('imagen' | 'pdf') automáticamente según MIME real
5. **Upsert atómico**: `INSERT INTO debe_haber (periodo, archivo_url, tipo, subido_por, subido_en) VALUES (...) ON DUPLICATE KEY UPDATE archivo_url=VALUES(archivo_url), tipo=VALUES(tipo), subido_por=VALUES(subido_por), subido_en=VALUES(subido_en)`. `debe_haber.periodo` es UNIQUE. Re-subida del mismo período sobrescribe registro y archivo.
6. Redirige con flash

### 6.7 Consulta de estado de cuenta y solvencia (CU-03)

1. Usuario autenticado (cualquier rol con `accesos_vivienda.activo = 1`) accede a su dashboard
2. Consulta viviendas donde `accesos_vivienda.activo = 1` para `usuario_id`
3. Si una sola vivienda: la muestra. Si varias: selector
4. Consulta pagos de esa vivienda para el año en curso
5. **Calcula el mes de inicio de cobro en PHP**: `(new DateTime($vivienda['creado_en'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('America/Caracas'))->format('Y-m')`. Los meses anteriores a esa fecha se muestran como **"no aplica"** (no adeudado). **No usar** `DATE_FORMAT` **de MySQL ni** `CONVERT_TZ`**.**
6. Vista de 12 meses: `pagado` (pago aprobado), `pendiente de validación` (pago pendiente), `adeudado` (sin pago), `no aplica` (mes anterior al inicio de cobro, badge gris)
7. Clic en mes pagado → solvencia con: código, período, monto USD, monto Bs, fecha, referencia, nombre del propietario (desde `viviendas.propietario_id`), código de vivienda, "Confirmado por: \[nombre\]" (desde `pagos.confirmado_por`)
8. Descarga como HTML imprimible (CSS `@media print`)

**Reglas:**

- El mes de inicio de cobro se calcula en PHP. No hay campo extra.
- Meses anteriores al inicio de cobro → badge "no aplica" (gris). No cuentan como deuda.
- Solo se puede descargar solvencia de meses en estado `pagado`. Meses `pendiente` o `adeudado` no generan solvencia.
- Un usuario con acceso activo a la vivienda puede consultar el estado de cuenta y descargar solvencias, sin importar su rol (`usuario`, `junta`, `admin`).
- Fechas mostradas con `format_fecha()` / `format_fecha_corta()` (convierten UTC → America/Caracas).

### 6.8 Gestión de accesos de inquilino (CU-11)

1. Titular (o Admin) accede a una de sus viviendas → "Gestionar accesos"
2. Ve accesos actuales
3. **Crear acceso**:
   - Sistema genera `username` único y contraseña aleatoria
   - Genera `request_id` (UUID v4) para idempotencia
   - Crea usuario con `rol = 'usuario'`, `username`, `password_hash`, `activo = 1`. Sin `nombre`, `cedula`, `email`, `telefono`.
   - Crea `accesos_vivienda` con `tipo = 'inquilino'`, `activo = 1`, `creado_por` = titular, `request_id` = UUID
   - Transacción
   - Si el INSERT de `accesos_vivienda` choca con UNIQUE (`request_id` o `(usuario_id, vivienda_id)`) → rollback + redirect a éxito (operación ya ejecutada)
   - Muestra credenciales UNA SOLA VEZ con botón "Copiar" y advertencia
4. **Revocar acceso**:
   - `accesos_vivienda.activo = 0`, `revocado_en = NOW()`, `usuarios.activo = 0`
   - Transacción
   - Efecto inmediato

### 6.9 Notificaciones

Persistidas en `notificaciones`. Eventos que las generan:

| Evento                                 | Destinatario                | Tipo                     |
| -------------------------------------- | --------------------------- | ------------------------ |
| Pago subido (transferencia/pago móvil) | Todos los miembros de Junta | `pago_pendiente`         |
| Pago subido (efectivo)                 | Solo `recibido_por`         | `pago_efectivo_asignado` |
| Pago confirmado                        | Usuario que subió           | `pago_confirmado`        |
| Pago rechazado                         | Usuario que subió           | `pago_rechazado`         |
| Solvencia generada                     | Usuario                     | `solvencia_generada`     |
| Recaudación creada                     | Usuarios con acceso activo  | `recaudacion_nueva`      |
| Meses adeudados                        | Usuario                     | `meses_adeudados`        |

- Activas por defecto (`usuarios.notificaciones_activas = 1`)
- Desactivables por el usuario desde su perfil
- Historial con `leida = 0/1` y contador de no leídas
- Comportamiento al desactivar: \[POR DEFINIR\]

### 6.10 Activación de cuenta

Flujo público (sin sesión) por el cual un usuario creado por carga masiva establece su contraseña y activa su cuenta.

1. Usuario accede a `?c=Activacion&a=index` (link público visible en la pantalla de login).
2. Formulario: cédula o email + código de activación (**8 caracteres hex en mayúsculas**, ej. `A3F9C2E1`).
3. Sistema busca usuario por cédula o email. Verifica:
   - `usuarios.activo = 0`
   - `usuarios.codigo_activacion_hash IS NOT NULL`
   - `hash_equals(hash('sha256', $codigo_ingresado), $codigo_activacion_hash)`
4. Si OK: guarda `$_SESSION['activacion_usuario_id'] = $usuario['id']` y redirige a `?c=Activacion&a=crearPassword`.
5. Formulario: contraseña + confirmar contraseña. Valida coincidencia y longitud mínima (8).
6. Al guardar: `UPDATE usuarios SET password_hash=:h, codigo_activacion_hash=NULL, activo=1 WHERE id=:id`.
7. Muestra mensaje "¡Cuenta activada! Ingresa aquí →" con link a `?c=Auth&a=login`.

**Flujos alternativos:**

- Usuario no existe → "Credenciales de activación inválidas" (mensaje genérico, no revelar si la cédula existe).
- Código incorrecto → mismo mensaje genérico.
- Usuario ya activo (`activo=1`, `codigo_activacion_hash=NULL`) → "Esta cuenta ya está activada. Ingresa aquí →" (link a login).
- Usuario desactivado por admin (`activo=0`, `codigo_activacion_hash=NULL`) → "Cuenta desactivada. Contacta al administrador."
- Contraseñas no coinciden o no cumplen longitud mínima → error de validación en el formulario de crear contraseña.

**Reglas de negocio:**

- El código de activación se genera en la carga masiva (TASK-012) y se guarda hasheado en `usuarios.codigo_activacion_hash`.
- Formato del código: 8 caracteres hex en mayúsculas (`strtoupper(bin2hex(random_bytes(4)))`). 4.3 mil millones de combinaciones → fuerza bruta inviable.
- El código en texto plano se exporta en un CSV aparte (`cedula, codigo_activacion`) que la junta distribuye (físico o WhatsApp).
- Una vez activada la cuenta, `codigo_activacion_hash` queda NULL. El código no se puede reutilizar.
- El link público de activación es visible en la pantalla de login para cualquier visitante (no requiere sesión).
- **Sin rate limiting en el flujo de activación** (mitigado por código de 8 hex chars). Se documenta como riesgo aceptado.

---

## 7. Restricciones del proyecto

- Presupuesto cero: solo open-source y planes gratuitos
- Equipo unipersonal
- Hosting compartido gratuito o local
- Revisión manual de todo código generado por IA + `php -l` antes de integrar
- SQL revisado manualmente (PDO con parámetros vinculados)
- Sesiones y roles probados funcionalmente por iteración
- Git + GitHub; respaldos periódicos de BD (exportación SQL)
- Metodología OpenUP: Incepción, Elaboración, Construcción, Transición
- Artefactos: Visión, Lista de Elementos de Trabajo (NO se actualiza), Cuaderno de Arquitectura, Casos de Uso (CU-01, 02, 03, 06, 07, 10, 11 detallados; CU-04, 05, 08, 09 preliminares)

---

## 8. Riesgos arquitectónicos aceptados

| Riesgo                                          | Mitigación                                                                                                             | Trade-off aceptado                                            |
| ----------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------- |
| Fuerza bruta al login                           | Login lockout (5 intentos / 15 min). Ver DA-14.                                                                        | El mensaje de bloqueo revela que la cuenta existe.            |
| Fuerza bruta al código de activación            | Código de 8 hex chars (4.3 mil millones de combinaciones). Sin rate limiting.                                          | Fuerza bruta inviable; no se implementa rate limiting.        |
| Doble clic / race conditions                    | Idempotencia en servidor (`clave_unica`, `UPDATE` condicional, `request_id`, UNIQUE). JS disable button como UX extra. | —                                                             |
| Los form nonces dependen de sesión              | Reemplazados por `request_id` UNIQUE en tabla. Sin dependencia de sesión.                                              | —                                                             |
| Subida de archivos maliciosos                   | Validar MIME real + extensión + tamaño. Nombres aleatorios. Almacenar fuera del document root. Servir por proxy PHP.   | —                                                             |
| Acceso no autorizado a viviendas                | `accesos_vivienda.activo=1` verificado en cada operación.                                                              | —                                                             |
| Confirmación duplicada de pago                  | `UPDATE ... WHERE estado='pendiente'` + `rowCount()`. `clave_unica` para ordinarios.                                   | —                                                             |
| Pérdida de BD o código                          | Git + GitHub. Respaldos periódicos de BD (exportación SQL).                                                            | —                                                             |
| API [dolarapi.com](https://dolarapi.com/) caída | Helper `tasa.php` devuelve `null`. Form muestra campo vacío. Usuario ingresa tasa manualmente.                         | —                                                             |
| Hosting bloquea funcionalidad                   | Validar entorno antes de Transición. Entorno local como respaldo.                                                      | —                                                             |
| Sesión activa tras reset de contraseña          | `sesion_version` comparada en `auth.php`; incrementa al resetear. Sesión invalidada en la siguiente petición.          | +1 SELECT por request.                                        |
| Admin bloqueado / pierde contraseña             | `scripts/reset_admin.php` (CLI, SSH/terminal).                                                                         | Requiere acceso al servidor.                                  |
| Cambios de schema a mitad del proyecto          | Migraciones incrementales en `sql/migrations/`. `scripts/migrate.php` aplica pendientes.                               | —                                                             |
| Ejecución de acción por GET no protegida        | Método HTTP validado en front controller contra `routes.php`. POST-only para acciones que modifican estado.            | —                                                             |
| Falta de tests automáticos                      | `tests/smoke.php` + GitHub Action (lint + smoke).                                                                      | No es suite unitaria; revisión manual sigue siendo necesaria. |
| Falta de security headers                       | `.htaccess` con X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy, CSP básico.              | —                                                             |

---

## 9. Pendientes \[POR DEFINIR\]

Consolidados en `AGENTS.md` (sección "Pendientes"). Este documento asume las decisiones provisionales allí indicadas y no debe inventar soluciones para lo que esté marcado como pendiente.