\# docs/[ARCHITECTURE.md](http://ARCHITECTURE.md) — Decisiones técnicas y flujos

\# Sistema Web de Registro de Pagos y Transparencia — Urbanización El Bosque

\# Se carga cuando la tarea requiere contexto arquitectónico o un flujo concreto.

\---

\## 1. Propósito

Este documento registra las **decisiones arquitectónicas** (con sus alternativas y justificación) y los **flujos de datos** del sistema. Las restricciones críticas (los "NUNCA") viven en [`AGENTS.md`](http://AGENTS.md). El modelo de datos vive en `docs/[DATABASE.md](http://DATABASE.md)`. El plan de construcción vive en [`ROADMAP.md`](http://ROADMAP.md).

Si vas a codificar una tarea que toca arquitectura, un flujo o una decisión de diseño, lee la sección relevante antes de escribir código.

\---

\## 2. Stack tecnológico (detalle)

| Capa | Tecnología | Notas |

| :--- | :--- | :--- |

| Backend | PHP 8.x nativo | Sin framework, sin Composer |

| BD | MySQL / MariaDB (InnoDB) | Base: `elbosque` |

| Acceso a datos | PDO | Prepared statements obligatorios |

| Servidor | Apache | `.htaccess` con rewrite y deny en `/app`, `/sql`, `/storage` |

| Frontend | HTML5 + Bootstrap 5 CDN + JS vanilla | Sin build tools |

| Autenticación | Sesiones PHP + `password_hash()`/`password_verify()` | Sin JWT/OAuth |

| Solvencias | HTML imprimible con CSS `@media print` | Sin Dompdf/FPDF |

| Tasa de cambio | [dolarapi.com](http://dolarapi.com) vía cURL | `GET [https://ve.dolarapi.com/v1/dolares/oficial/ultimo](https://ve.dolarapi.com/v1/dolares/oficial/ultimo`)` |

| Control de versiones | Git + GitHub | Ramas `main`, `develop`, `feature/*` |

| Agente de codificación | OpenCode + DeepSeek V4.1 Flash Free (high) | Edita archivos del repo |

| Hosting | [POR DEFINIR] | Compartido gratuito o local |

**Restricciones del entorno:** evitar extensiones PHP poco comunes y dependencias de CLI. El despliegue se hace por FTP o panel de control.

\---

\## 3. Decisiones arquitectónicas (DA-01 a DA-11)

Cada decisión documenta: **qué se decidió**, **qué alternativa se consideró**, **por qué**, y **qué consecuencia tiene**.

\### DA-01 — PHP nativo (sin framework)

\- **Decisión**: PHP 8.x sin Laravel ni framework.

\- **Alternativa**: Laravel.

\- **Justificación**: equipo sin experiencia previa. Laravel exige dominar POO, MVC, Composer y Artisan; su despliegue en hosting compartido gratuito presenta limitaciones técnicas (versión de PHP, extensiones, CLI).

\- **Consecuencia**: código más explícito y rastreable. Se implementa manualmente lo que Laravel daría gratis: PDO, sesiones, autoload.

\### DA-02 — Arquitectura por capas con persistencia separada

\- **Decisión**: capas `/public → /controllers → /models → /repositories → BD`. Repositorios separados de modelos.

\- **Alternativa**: Clean Architecture/DDD completos; monolito sin separación; modelos que mezclan reglas y SQL.

\- **Justificación**: Clean Architecture y DDD son valiosos pero introducen sobrecarga de archivos/independencias en equipo unipersonal sin experiencia. El monolito desordenado produce código difícil de mantener. La separación de persistencia aísla el SQL de las reglas de negocio.

\- **Consecuencia**: cada capa tiene responsabilidad delimitada. Flujo: `Controlador → Modelo (reglas) → Repositorio (PDO) → BD`.

\### DA-03 — Tres roles con Junta Directiva multi-usuario

\- **Decisión**: `admin`, `junta`, `usuario` (propietario/inquilino unificados).

\- **Alternativa**: dos roles; un rol "tesorero" único.

\- **Justificación**: principio de menor privilegio. En la operación real, cualquier miembro de la junta confirma pagos. El rol operativo debe ser multi-usuario. Propietario e inquilino comparten rol y se distinguen por `accesos_vivienda.tipo`.

\- **Consecuencia**: `usuarios.rol` con tres valores. Verificación de rol en cada controlador. Propietario vs inquilino se decide por `accesos_vivienda.tipo` (titular/inquilino), no por el rol.

\### DA-04 — Autenticación con sesiones PHP + PDO

\- **Decisión**: sesiones PHP + `password_hash()`/`password_verify()` + PDO con prepared statements.

\- **Alternativa**: JWT, OAuth, ORM.

\- **Justificación**: sesiones PHP nativas son suficientes para un MVP con tres roles. `password_hash()` es estándar. PDO previene inyección SQL sin ORM.

\- **Consecuencia**: sesión con `usuario_id`, `rol`, `nombre`. Helper `auth.php` + `rol.php` en cada controlador. Para acceso a vivienda, verificación adicional con `accesos_vivienda.activo = 1`.

\### DA-05 — Bootstrap 5 CDN (frontend)

\- **Decisión**: Bootstrap 5 vía CDN, sin Tailwind, sin build tools.

\- **Alternativa**: Tailwind CSS.

\- **Justificación**: Bootstrap ofrece componentes preconstruidos. HTML más limpio y semántico para un principiante. Tailwind exige compilación y HTML con alta densidad de clases.

\- **Consecuencia**: interfaz responsive sin proceso de build.

\### DA-06 — Hosting compartido gratuito o entorno local

\- **Decisión**: hosting compartido gratuito o entorno local con Apache + PHP + MariaDB.

\- **Alternativa**: VPS, dedicado, cloud.

\- **Justificación**: presupuesto cero. El hosting compartido cubre los requisitos del MVP.

\- **Consecuencia**: evitar dependencias de CLI o extensiones exóticas. Despliegue por FTP/panel.

\### DA-07 — OpenCode con modelos gratuitos + revisión manual

\- **Decisión**: OpenCode con DeepSeek V4.1 Flash Free como asistente; revisión manual obligatoria del código generado.

\- **Alternativa**: codificación manual exclusiva; agentes de pago.

\- **Justificación**: equipo sin dominio de PHP. OpenCode es open-source y gratuito. Los agentes de IA pueden generar código inseguro; por eso la revisión manual es obligatoria.

\- **Consecuencia**: `php -l` en cada archivo. SQL revisado manualmente. Sesiones y roles probados funcionalmente.

\### DA-08 — Tasa de cambio automatizada

\- **Decisión**: consumir [dolarapi.com](http://dolarapi.com) (campo `promedio`) con fallback manual.

\- **Alternativa**: ingreso exclusivamente manual.

\- **Justificación**: API gratuita sin autenticación; reduce error humano. El fallback cubre caídas de la API.

\- **Consecuencia**: helper `tasa.php` con cURL. Usuario/Junta puede sobrescribir la tasa en el formulario. Si la API falla, campo vacío y el usuario ingresa la tasa.

\### DA-09 — Transparencia documental (Debe-Haber)

\- **Decisión**: la transparencia es un documento mensual (imagen/PDF) que la Junta sube. Se elimina la tabla `egresos`.

\- **Alternativa**: vista calculada de ingresos vs. egresos.

\- **Justificación**: en la reunión con la junta se confirmó que la transparencia es un documento contable que ellos producen. Calcular egresos duplicaría trabajo.

\- **Consecuencia**: tabla `debe_haber`; sin `egresos`. Un archivo por período, reemplazable. Cualquier usuario autenticado lo visualiza.

\### DA-10 — Acceso a viviendas desacoplado del titular

\- **Decisión**: tabla `accesos_vivienda` determina qué viviendas ve cada usuario. `viviendas.propietario_id` sigue siendo el titular de la solvencia.

\- **Alternativa**: usar solo `propietario_id`.

\- **Justificación**: el titular debe seguir apareciendo en la solvencia. El inquilino necesita acceso a la vivienda sin compartir credenciales del propietario. `accesos_vivienda` permite permisos diferenciados.

\- **Consecuencia**: las consultas de viviendas por usuario se hacen por JOIN con `accesos_vivienda.activo = 1`, no por `propietario_id`. Al crear acceso de inquilino, se generan credenciales automáticamente; no se capturan datos personales.

\### DA-11 — Flujo de pago invertido (usuario sube, Junta confirma)

\- **Decisión**: el usuario sube el comprobante; la Junta confirma o rechaza; al confirmar se genera la solvencia.

\- **Alternativa**: la Junta registra todos los pagos manualmente.

\- **Justificación**: elimina transcripción manual de la Junta. Mejor auditoría (quién subió, quién confirmó, cuándo). El usuario inicia el flujo desde cualquier dispositivo.

\- **Consecuencia**: `pagos` con `comprobante_url`, `confirmado_por`, `confirmado_en`, `recibido_por`, `motivo_rechazo`. `estado`: `pendiente` / `aprobado` / `rechazado`. `creado_por` = quien sube (usuario). `confirmado_por` = quien confirma (Junta). Si método = efectivo, `recibido_por` = miembro de Junta que recibió el dinero; solo él puede confirmar. Para transferencia/pago móvil: cola compartida, cualquier miembro confirma.

\### DA-12 — Activación de cuenta mediante código distribuido por la Junta

\- **Decisión**: los usuarios creados por carga masiva se crean con `activo=0`, `password_hash=NULL` y `codigo_activacion_hash=<hash>`. La Junta distribuye un código de activación (6-8 caracteres) por vía física o WhatsApp, usando un CSV exportado con `cedula, codigo_activacion`. El usuario activa su cuenta en un flujo público (`?c=Activacion&a=index`) donde ingresa cédula/email + código, y luego crea su propia contraseña. Al activar: `activo=1`, `password_hash=<hash>`, `codigo_activacion_hash=NULL`.

\- **Alternativa considerada**: (a) link de activación sin código (solo cédula/email); (b) auto-registro público; (c) envío automático del código por email; (d) contraseña temporal visible asignada por la Junta.

\- **Justificación**: las cédulas no son secretas; un link sin código permitiría a cualquiera activar la cuenta de otro antes que su dueño. El código de activación es un secreto de un solo uso que solo la Junta conoce y distribuye, manteniendo el principio de que solo personas autorizadas acceden al sistema. El auto-registro público se descarta porque la Junta debe controlar quién tiene cuenta (una vivienda = un titular). El envío automático por email queda como investigación posterior (no hay infraestructura de email garantizada con presupuesto cero). La contraseña temporal visible obligaría a un flujo de cambio forzado que se descartó.

\- **Consecuencia**: 

  \- `usuarios` añade `codigo_activacion_hash VARCHAR(255) NULL`; `password_hash` pasa a NULL hasta la activación.

  \- Nuevo controlador público `ActivacionController` y dos vistas (`activar_cuenta.php`, `crear_password.php`).

  \- Nuevo CU-12 "Activar cuenta".

  \- La carga masiva (TASK-012) genera el código por fila, guarda su hash y exporta un CSV aparte con el código en texto plano para la Junta.

  \- El login (`AuthController`) diferencia tres estados: activo, pendiente de activación (`activo=0` con código), desactivada (`activo=0` sin código).

  \- Riesgo aceptado: sin rate limiting en el MVP (se documenta como deuda técnica).

\### DA-13 — Mes de inicio de cobro derivado de la fecha de carga

\- **Decisión**: el mes de inicio de cobro de cada vivienda se deriva de `DATE_FORMAT(viviendas.creado_en, '%Y-%m')`. Los meses anteriores a esa fecha se muestran como "no aplica" en el estado de cuenta (CU-03). No se crea un campo extra para almacenar el mes de inicio.

\- **Alternativa considerada**: (a) columna explícita `viviendas.mes_inicio_cobro VARCHAR(7)` seteada manualmente por el admin; (b) parámetro global en `configuracion` (ej. `mes_inicio_cobro = '2026-12'`) aplicable a todas las viviendas.

\- **Justificación**: la fecha de carga masiva es el momento en que la vivienda empieza a existir en el sistema y, por tanto, el primer mes exigible de cobro. Derivarlo automáticamente evita un campo que el admin tendría que setear manualmente y que podría quedar desincronizado con la realidad. Refleja el principio de que el mes de la carga es el primer mes adeudado, sin margen para "trampas" con mensualidades anteriores. La alternativa (b) sería útil si la Junta quisiera cargar en diciembre pero cobrar desde enero; no es el caso actual, y si lo fuera, se puede migrar sin romper nada.

\- **Consecuencia**:

  \- No se añade ningún campo nuevo a `viviendas` ni a `configuracion`.

  \- CU-03 (estado de cuenta) marca los meses anteriores a `DATE_FORMAT(viviendas.creado_en, '%Y-%m')` como "no aplica" (badge gris), no como "adeudado".

  \- El cálculo se hace en la vista (o en el repositorio) al construir el array de 12 meses; no requiere persistencia.

  \- Si en el futuro la Junta necesita un desfase (cargar en diciembre, cobrar desde enero), se evalúa introducir la columna explícita `mes_inicio_cobro` (opción a) sin romper el modelo actual.

\---

\## 4. Capas y responsabilidades

| Capa | Ruta | Responsabilidad | PROHIBIDO |

| :--- | :--- | :--- | :--- |

| Punto de entrada | `/public/` | Front Controller + assets + proxy de uploads | Lógica de negocio |

| Controladores | `/app/controllers/` | Validar sesión/rol/CSRF/acceso; orquestar; redirigir (PRG) o cargar vista | SQL directo; lógica de negocio; HTML embebido salvo redirección |

| Modelos | `/app/models/` | Entidades, reglas de negocio, cálculos | SQL; `$_SESSION`/`$_POST`; HTML |

| Repositorios | `/app/repositories/` | TODO el SQL con PDO; CRUD; transacciones | Reglas de negocio; HTML |

| Vistas | `/app/views/` | Presentación HTML/PHP; reciben variables preparadas | SQL; reglas; acceso a PDO |

| Helpers | `/app/helpers/` | `auth`, `rol`, `acceso`, `tasa`, `csrf`, `flash` | Lógica de negocio de un módulo |

| Config | `/app/config/` | `db.php`, `autoload.php` | Lógica de negocio |

**Flujo obligatorio:** `Controlador → Modelo → Repositorio → BD`. Las vistas no llaman a repositorios. Los modelos no llaman a la BD directamente.

**Repositorios:** `UsuarioRepository`, `ViviendaRepository`, `AccesoViviendaRepository`, `PagoRepository`, `RecaudacionRepository`, `DebeHaberRepository`, `NotificacionRepository`, `ConfiguracionRepository`.

**Controladores:** `AuthController`, `SetupController`, `ActivacionController`, `UsuarioController`, `ViviendaController`, `AccesoViviendaController`, `PagoController`, `SolvenciaController`, `RecaudacionController`, `DebeHaberController`, `NotificacionController`, `ConfiguracionController`.

\---

\## 5. Infraestructura

\### 5.1 Routing del Front Controller

\- Query string: `public/index.php?c=Auth&a=login`

\- `c` = controlador sin sufijo `Controller` (`Auth` → `AuthController`)

\- `a` = método/acción (`login` → `AuthController::login()`)

\- Valores por defecto si faltan: `c=Auth`, `a=login`

\- Validar que controlador y método existan; si no, 404

\- Instanciación: `new {$c}Controller()` → `->{$a}()`

\- Lista blanca de controladores y acciones permitidas (para evitar instanciación arbitraria)

\### 5.2 Autoload

`app/config/autoload.php` con `spl_autoload_register`. Mapeo por sufijo:

\- `*Controller` → `/app/controllers/{Clase}.php`

\- `*Repository` → `/app/repositories/{Clase}.php`

\- Resto → `/app/models/{Clase}.php`

\- Helpers se cargan con `require_once` (no son clases)

\### 5.3 `.htaccess` (raíz)

\- RewriteRule todo a `public/index.php` con condiciones `!-f` y `!-d`

\- `Require all denied` para `/app`, `/sql`, `/storage`

\- `Options -Indexes`

\- `php_flag display_errors Off` en producción

\### 5.4 Configuración de sesión

En `public/index.php` antes de `session_start()`:

\- `session.cookie_httponly = 1`

\- `session.cookie_samesite = Lax`

\- `session.use_strict_mode = 1`

\- `session.use_only_cookies = 1`

\- `session.gc_maxlifetime = 7200`

\- `session.cookie_secure = 1` en producción (HTTPS), `0` en local

Tras login exitoso: `session_regenerate_id(true)`.

\### 5.5 CSRF

\- Token único por sesión en `$_SESSION['csrf_token']`

\- `csrf_token()`: genera con `random_bytes(32)` si no existe

\- `csrf_field()`: imprime `<input type="hidden" name="csrf_token" value="...">`

\- `csrf_verify()`: en todo POST, compara con `hash_equals()`; fallo → 403 + log

\- Token se regenera tras login exitoso

\### 5.6 Flash messages

\- `flash_set('error', 'mensaje')` → `$_SESSION['flash']['error']`

\- `flash_set('exito', 'mensaje')` → `$_SESSION['flash']['exito']`

\- `flash_get('error')` / `flash_get('exito')`: lee y limpia

\- Patrón PRG: POST → proceso → redirect con flash → GET muestra vista

\### 5.7 Logging

\- `error_log()` a `/storage/logs/error.log`

\- `error_reporting(E_ALL)`

\- `display_errors=Off` en producción, `On` en local

\- Front controller captura excepciones no manejadas: log con stack trace + mensaje genérico "Error interno"

\### 5.8 Uploads

\- Directorio: `/storage/comprobantes/` y `/storage/debe_haber/`

\- Nombres aleatorios (ej. `bin2hex(random_bytes(16)) . '.' . $ext`)

\- Validar MIME real (finfo) + extensión + tamaño (≤5 MB)

\- Servir vía proxy `public/archivo.php?id=XYZ` que valida sesión y autorización antes de `readfile()`

\### 5.9 Setup inicial

\- Si no existe ningún usuario con `rol = 'admin'`, redirigir a `?c=Setup&a=index`

\- Formulario: nombre, cédula, email, contraseña del primer admin

\- Al crear: `rol = 'admin'`, `activo = 1`

\- Tras crear el admin: setup queda bloqueado (403 o redirección al login)

\### 5.10 Carga inicial de viviendas y propietarios

\- Después del setup (TASK-009), ejecutar el script de carga masiva (`sql/seed_inicial.sql` o `scripts/carga_masiva.php` si se prefiere PHP CLI para leer CSV).

\- El script lee un CSV proporcionado por la junta (convertido desde Excel) con columnas: `codigo_vivienda`, `cedula_propietario`, `nombre_propietario`, `email_propietario`. Formato de `codigo_vivienda`: `R1`, `R2`, etc.

\- Por cada fila del CSV, en transacción:

  1\. `INSERT usuarios` (`rol='usuario'`, `cedula`, `nombre`, `email`, `password_hash=NULL`, `activo=0`, `codigo_activacion_hash=<hash>`)

  2\. `INSERT viviendas` (`codigo`, `propietario_id=<id del propietario>`, `activa=1`, `creado_en=NOW()`)

  3\. `INSERT accesos_vivienda` (`usuario_id=<id>`, `vivienda_id=<id>`, `tipo='titular'`, `activo=1`, `creado_por=<admin del setup>`)

\- Si una fila falla, se reporta y se aborta. No queda ninguno de los tres registros a medias (transacción).

\- El script NO inserta `configuracion` (ya lo hace el setup en TASK-009).

\- El script exporta un CSV aparte con `cedula, codigo_activacion` (código en texto plano) para que la junta lo distribuya (físico o WhatsApp).

\- Los propietarios quedan en estado **pendiente de activación** (`activo=0`, `password_hash=NULL`, `codigo_activacion_hash != NULL`) hasta que completen el flujo de activación (CU-12).

\- El mes de inicio de cobro de cada vivienda se deriva de `DATE_FORMAT(viviendas.creado_en, '%Y-%m')`, que corresponde al mes de la carga masiva.

\- **\[POR DEFINIR\]:** distribución del código de activación por email (la distribución principal es la junta con el CSV exportado).

\---

\## 6. Flujos detallados

\### 6.1 Petición HTTP

Navegador → Apache + .htaccess → public/index.php  
├─ Configura sesión  
├─ Carga config/autoload + helpers  
├─ Lee c (controlador) y a (acción) de $\_GET  
├─ Valida contra lista blanca  
├─ Instancia Controlador → llama acción  
│  
Controlador:  
│ ├─ auth.php (sesión activa)  
│ ├─ rol.php (rol permitido)  
│ ├─ acceso.php (accesos_vivienda.activo=1) si aplica  
│ ├─ csrf_verify() si POST  
│ ├─ Recibe datos del formulario  
│ ├─ Invoca Modelo/Repositorio  
│ ├─ Redirige (PRG) con flash O carga vista  
│  
Modelo → Repositorio → BD (PDO prepared)



\### 6.2 Autenticación

1\. Usuario accede a `public/index.php` → si no hay sesión, redirige a `?c=Auth&a=login`

2\. Ingresa email, cédula o username + contraseña

3\. Query única: `SELECT * FROM usuarios WHERE email = :id OR cedula = :id OR username = :id LIMIT 2`

4\. Si `num_rows === 1`:

   \- Verifica `password_verify()` contra `password_hash`

   \- Verifica `activo = 1`

   \- Si `activo = 0` y `codigo_activacion_hash IS NOT NULL` → "Cuenta pendiente de activación. Revisa tu código de activación."

   \- Si `activo = 0` y `codigo_activacion_hash IS NULL` → "Cuenta desactivada. Contacta al administrador."

   \- Si `password_hash IS NULL` (cuenta pendiente de activación) → "Cuenta pendiente de activación. Revisa tu código de activación."

   \- Si `password_verify()` falla → "Credenciales inválidas" (mensaje genérico)

5\. Si `num_rows === 0` → "Credenciales inválidas" (mismo mensaje, no revelar si el usuario existe)

6\. Crea sesión: `$_SESSION['usuario_id']`, `['rol']`, `['nombre']`

7\. `session_regenerate_id(true)`

8\. Redirige a dashboard según rol: `dashboard/admin`, `dashboard/junta`, `dashboard/usuario`

9\. Cada petición posterior: `auth.php` + `rol.php`

**Reglas:**

\- Un usuario con `activo = 0` no puede iniciar sesión. Los mensajes de error diferencian "pendiente de activación" de "desactivada".

\- La pantalla de login muestra un link público "Activar cuenta" → `?c=Activacion&a=index` para que los usuarios creados por carga masiva puedan activar su cuenta.

\- Mensaje genérico "Credenciales inválidas" cuando el usuario no existe o la contraseña es incorrecta (no revelar cuál falló).

\### 6.3 Integración [dolarapi.com](http://dolarapi.com)

\- Endpoint: `GET [https://ve.dolarapi.com/v1/dolares/oficial/ultimo](https://ve.dolarapi.com/v1/dolares/oficial/ultimo`)` (sin auth)

\- Respuesta JSON: campo `promedio` (tasa oficial BCV) + `fechaActualizacion`

\- Helper `tasa.php`: `obtenerTasaOficial()` con cURL → devuelve `promedio` o `null`

\- Se usa al cargar el formulario de subida de comprobante (CU-02)

\- Usuario puede sobrescribir la tasa antes de guardar

\- Si `null`: campo vacío, valor por defecto (0 o último conocido); usuario ingresa manualmente

\- Tasa aplicada se guarda en `pagos.tasa`

\### 6.4 Subida de comprobante de pago (CU-02)

1\. Usuario con `accesos_vivienda.activo = 1` accede a "Subir comprobante de pago"

2\. Formulario: vivienda (solo accesos activos), tipo (ordinario/extraordinario), período (YYYY-MM), monto USD, tasa (precargada desde [dolarapi.com](http://dolarapi.com), editable), monto Bs (calculado), referencia, método (transferencia/pago móvil/efectivo), comprobante (imagen/PDF), "Recibido por" (visible solo si efectivo)

3\. Si tipo = ordinario: precarga concepto y monto desde `configuracion.cuota_ordinaria_usd`. Verifica que no exista pago aprobado para `(vivienda_id, periodo)`

4\. Si tipo = extraordinario: selector opcional de recaudaciones activas; si selecciona, precarga concepto y monto

5\. Valida formato/tamaño (JPG, PNG, PDF, ≤5 MB). Almacena con nombre aleatorio en `/storage/comprobantes/`

6\. Inserta `pagos` con `estado = 'pendiente'`, `creado_por` = sesión, `recibido_por` = seleccionado (si efectivo). En transacción

7\. Crea notificación a la Junta (todos o solo `recibido_por` según método). En la misma transacción

8\. Redirige con flash de éxito

\### 6.5 Confirmación / rechazo de pago (CU-10)

1\. Miembro de Junta ve cola de pagos `pendiente`

   \- Si `recibido_por` está definido (efectivo): solo ve los que le corresponden

   \- Si no (transferencia/pago móvil): ve todos

2\. Selecciona un pago. Ve detalle: vivienda, propietario, tipo, período, montos, tasa, referencia, método, comprobante (vía proxy), usuario que subió, fecha

3\. Confirma o rechaza

4\. **Confirmar**:

   \- Valida que no exista pago `aprobado` para `(vivienda_id, periodo)` en ordinarios

   \- Genera `solvencia_codigo` único (formato provisional `EB-YYYY-NNNNNN`)

   \- Actualiza `estado = 'aprobado'`, `confirmado_por`, `confirmado_en`

   \- Notifica al usuario que subió

   \- Transacción

5\. **Rechazar**:

   \- Exige `motivo_rechazo`

   \- Actualiza `estado = 'rechazado'`

   \- Notifica al usuario que subió

   \- Transacción

6\. Redirige a cola de pendientes con flash

\### 6.6 Subida de Debe-Haber (CU-06)

1\. Miembro de Junta accede a "Subir Debe-Haber"

2\. Selecciona período (YYYY-MM). Adjunta imagen o PDF

3\. Valida formato/tamaño (JPG, PNG, PDF, ≤5 MB)

4\. Determina `tipo` ('imagen' | 'pdf') automáticamente

5\. Si ya existe archivo para ese período: **sobrescribe** registro y archivo (no guarda histórico)

6\. Inserta/actualiza en `debe_haber` con `subido_por` = sesión

7\. Redirige con flash

\### 6.7 Consulta de estado de cuenta y solvencia (CU-03)

1\. Usuario autenticado (cualquier rol con `accesos_vivienda.activo = 1`) accede a su dashboard

2\. Consulta viviendas donde `accesos_vivienda.activo = 1` para `usuario_id`

3\. Si una sola vivienda: la muestra. Si varias: selector

4\. Consulta pagos de esa vivienda para el año en curso

5\. **Determina el mes de inicio de cobro**: `DATE_FORMAT(viviendas.creado_en, '%Y-%m')`. Los meses anteriores a esa fecha se muestran como **"no aplica"** (no adeudado)

6\. Vista de 12 meses: `pagado` (pago aprobado), `pendiente de validación` (pago pendiente), `adeudado` (sin pago), `no aplica` (mes anterior al inicio de cobro)

7\. Clic en mes pagado → solvencia con: código, período, monto USD, monto Bs, fecha, referencia, nombre del propietario (desde `viviendas.propietario_id`), código de vivienda, "Confirmado por: [nombre]" (desde `pagos.confirmado_por`)

8\. Descarga como HTML imprimible (CSS `@media print`)

**Reglas:**

\- El mes de inicio de cobro se deriva de `viviendas.creado_en` (fecha de carga masiva). No hay campo extra; no hay que setear nada manualmente.

\- Meses anteriores al inicio de cobro → badge "no aplica" (gris). No cuentan como deuda.

\- Solo se puede descargar solvencia de meses en estado `pagado`. Meses `pendiente` o `adeudado` no generan solvencia.

\- Un usuario con acceso activo a la vivienda puede consultar el estado de cuenta y descargar solvencias, sin importar su rol (`usuario`, `junta`, `admin`).

\### 6.8 Gestión de accesos de inquilino (CU-11)

1\. Titular (o Admin) accede a una de sus viviendas → "Gestionar accesos"

2\. Ve accesos actuales

3\. **Crear acceso**:

   \- Sistema genera `username` único y contraseña aleatoria

   \- Crea usuario con `rol = 'usuario'`, `username`, `password_hash`, `activo = 1`, `debe_cambiar_password = 1`

   \- Sin `nombre`, `cedula`, `email`, `telefono`

   \- Crea `accesos_vivienda` con `tipo = 'inquilino'`, `activo = 1`, `creado_por` = titular

   \- Transacción

   \- Muestra credenciales UNA SOLA VEZ con botón "Copiar" y advertencia

4\. **Revocar acceso**:

   \- `accesos_vivienda.activo = 0`, `revocado_en = NOW()`, `usuarios.activo = 0`

   \- Transacción

   \- Efecto inmediato

\### 6.9 Notificaciones

Persistidas en `notificaciones`. Eventos que las generan:

| Evento | Destinatario | Tipo |

| :--- | :--- | :--- |

| Pago subido (transferencia/pago móvil) | Todos los miembros de Junta | `pago_pendiente` |

| Pago subido (efectivo) | Solo `recibido_por` | `pago_efectivo_asignado` |

| Pago confirmado | Usuario que subió | `pago_confirmado` |

| Pago rechazado | Usuario que subió | `pago_rechazado` |

| Solvencia generada | Usuario | `solvencia_generada` |

| Recaudación creada | Usuarios con acceso activo | `recaudacion_nueva` |

| Meses adeudados | Usuario | `meses_adeudados` |

\- Activas por defecto (`usuarios.notificaciones_activas = 1`)

\- Desactivables por el usuario desde su perfil

\- Historial con `leida = 0/1` y contador de no leídas

\- Comportamiento al desactivar: [POR DEFINIR]

\### 6.10 Activación de cuenta

Flujo público (sin sesión) por el cual un usuario creado por carga masiva establece su contraseña y activa su cuenta.

1\. Usuario accede a `?c=Activacion&a=index` (link público visible en la pantalla de login).

2\. Formulario: cédula o email + código de activación (6-8 caracteres).

3\. Sistema busca usuario por cédula o email. Verifica:

   \- `usuarios.activo = 0`

   \- `usuarios.codigo_activacion_hash IS NOT NULL`

   \- `hash_equals(hash('sha256', $codigo_ingresado), $codigo_activacion_hash)` — o `password_verify()` si se usa `password_hash()` para el código

4\. Si OK: redirige a `?c=Activacion&a=crearPassword&token=<token_temporal>` (o guarda el `usuario_id` en sesión temporal).

5\. Formulario: contraseña + confirmar contraseña. Valida longitud mínima y coincidencia.

6\. Al guardar: `UPDATE usuarios SET password_hash=:h, codigo_activacion_hash=NULL, activo=1 WHERE id=:id`.

7\. Muestra mensaje "¡Cuenta activada! Ingresa aquí →" con link a `?c=Auth&a=login`.

**Flujos alternativos:**

\- Usuario no existe → "Credenciales de activación inválidas" (mensaje genérico, no revelar si la cédula existe).

\- Código incorrecto → mismo mensaje genérico.

\- Usuario ya activo (`activo=1`, `codigo_activacion_hash=NULL`) → "Esta cuenta ya está activada. Ingresa aquí →" (link a login).

\- Usuario desactivado por admin (`activo=0`, `codigo_activacion_hash=NULL`) → "Cuenta desactivada. Contacta al administrador."

\- Contraseñas no coinciden o no cumplen longitud mínima → error de validación en el formulario de crear contraseña.

**Reglas de negocio:**

\- El código de activación se genera en la carga masiva (TASK-012) y se guarda hasheado en `usuarios.codigo_activacion_hash`.

\- El código en texto plano se exporta en un CSV aparte (`cedula, codigo_activacion`) que la junta distribuye (físico o WhatsApp).

\- Una vez activada la cuenta, `codigo_activacion_hash` queda NULL. El código no se puede reutilizar.

\- El link público de activación es visible en la pantalla de login para cualquier visitante (no requiere sesión).

\- **Sin rate limiting en el MVP.** Se documenta como deuda técnica en riesgos.

\---

\## 7. Restricciones del proyecto

\- Presupuesto cero: solo open-source y planes gratuitos

\- Equipo unipersonal

\- Hosting compartido gratuito o local

\- Revisión manual de todo código generado por IA + `php -l` antes de integrar

\- SQL revisado manualmente (PDO con parámetros vinculados)

\- Sesiones y roles probados funcionalmente por iteración

\- Git + GitHub; respaldos periódicos de BD (exportación SQL)

\- Metodología OpenUP: Incepción, Elaboración, Construcción, Transición

\- Artefactos: Visión, Lista de Elementos de Trabajo (NO se actualiza), Cuaderno de Arquitectura, Casos de Uso (CU-01, 02, 03, 06, 07, 10, 11 detallados; CU-04, 05, 08, 09 preliminares)

\---

\## 8. Pendientes [POR DEFINIR]

Consolidados en [`AGENTS.md`](http://AGENTS.md) (sección "Pendientes"). Este documento asume las decisiones provisionales allí indicadas y no debe inventar soluciones para lo que esté marcado como pendiente.

\---

**Fin de docs/[ARCHITECTURE.md](http://ARCHITECTURE.md)**