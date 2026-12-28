\# docs/DATABASE.md — Modelo de datos

\# Sistema Web de Registro de Pagos y Transparencia — Urbanización El Bosque

\# Se carga cuando la tarea toca base de datos, entidades, reglas de integridad o consultas.

\---

\## 1. Propósito

Este documento es la especificación completa del modelo de datos: tablas, campos, tipos, restricciones, relaciones, cardinalidades y reglas de integridad. Si vas a crear `schema.sql`, escribir un repositorio o una consulta, lee la sección correspondiente antes.

Las reglas de negocio generales y las prohibiciones críticas están en `AGENTS.md` y `docs/ARCHITECTURE.md`. Aquí solo van las reglas que afectan a \*\*los datos\*\*.

\---

\## 2. Tablas del sistema

| Tabla | Clasificación | Propósito |

| :--- | :--- | :--- |

| `usuarios` | Fuerte | Todas las cuentas del sistema (admin, junta, propietarios, inquilinos) |

| `viviendas` | Fuerte | Las 535 casas de la urbanización |

| `accesos_vivienda` | Débil / Asociativa | Relación usuario↔vivienda con permisos diferenciados |

| `recaudaciones` | Fuerte | Cobros extraordinarios aprobados en asamblea |

| `pagos` | Débil | Pagos ordinarios y extraordinarios (subidos por usuarios, confirmados por Junta) |

| `debe_haber` | Fuerte | Documento mensual de rendición de cuentas |

| `notificaciones` | Débil | Avisos persistidos para historial y contador |

| `configuracion` | Fuerte | Fila única con la cuota ordinaria vigente |

| `migraciones_aplicadas` | Meta | Registro de migraciones de schema aplicadas (tracking) |

\*\*Tablas eliminadas/descartadas (NO crear):\*\* `egresos`, `recaudacion_pagos`, `invitaciones`, `residentes_vivienda`, `password_resets`.

\---

\## 3. Relaciones y cardinalidades

Convención: `1:N` se lee "1 usuario puede tener N viviendas". La columna \*\*Tipo FK\*\* indica si la FK es obligatoria (NOT NULL) u opcional (NULL).

| # | Origen → Destino | FK | Tipo FK | Cardinalidad | Descripción |

| :--- | :--- | :--- | :--- | :--- | :--- |

| 1 | usuarios → viviendas | `viviendas.propietario_id` | NOT NULL | 1:N | Cada vivienda tiene 1 propietario titular; un usuario puede ser titular de 0 o muchas viviendas. |

| 2 | usuarios → accesos_vivienda | `accesos_vivienda.usuario_id` | NOT NULL | 1:N | Cada acceso pertenece a 1 usuario; un usuario puede tener 0 o muchos accesos. |

| 3 | usuarios → accesos_vivienda | `accesos_vivienda.creado_por` | NOT NULL | 1:N | Cada acceso fue creado por 1 usuario; un usuario puede haber creado 0 o muchos accesos. |

| 4 | viviendas → accesos_vivienda | `accesos_vivienda.vivienda_id` | NOT NULL | 1:N | Cada acceso corresponde a 1 vivienda; una vivienda puede tener 0 o muchos accesos. |

| 5 | viviendas → pagos | `pagos.vivienda_id` | NOT NULL | 1:N | Cada pago corresponde a 1 vivienda; una vivienda puede tener 0 o muchos pagos. |

| 6 | recaudaciones → pagos | `pagos.recaudacion_id` | NULL | 1:N | Cada pago puede vincularse a 0 o 1 recaudación; una recaudación puede tener 0 o muchos pagos. |

| 7 | usuarios → pagos | `pagos.creado_por` | NOT NULL | 1:N | Cada pago fue subido por 1 usuario; un usuario puede haber subido 0 o muchos pagos. |

| 8 | usuarios → pagos | `pagos.confirmado_por` | NULL | 1:N | Cada pago puede haber sido confirmado por 0 o 1 usuario; un usuario puede haber confirmado 0 o muchos pagos. |

| 9 | usuarios → pagos | `pagos.recibido_por` | NULL | 1:N | Cada pago en efectivo puede tener 0 o 1 receptor; un usuario puede haber recibido 0 o muchos pagos. |

| 10 | usuarios → recaudaciones | `recaudaciones.creado_por` | NOT NULL | 1:N | Cada recaudación fue creada por 1 usuario; un usuario puede haber creado 0 o muchas recaudaciones. |

| 11 | usuarios → debe_haber | `debe_haber.subido_por` | NOT NULL | 1:N | Cada Debe-Haber fue subido por 1 usuario; un usuario puede haber subido 0 o muchos Debe-Haber. |

| 12 | usuarios → notificaciones | `notificaciones.usuario_id` | NOT NULL | 1:N | Cada notificación pertenece a 1 usuario; un usuario puede tener 0 o muchas notificaciones. |

| 13 | usuarios → configuracion | `configuracion.actualizado_por` | \*\*NOT NULL\*\* | 1:N | Cada fila de `configuracion` fue actualizada por 1 usuario; un usuario puede haber actualizado 0 o muchas filas. |

\*\*Nota sobre el diagrama ER:\*\* la notación de pata de gallo (crow's foot) se usa en el diagrama visual (`figuras/entidad_relacion.png`). Los símbolos `||` (exactamente 1), `o|` (0 o 1), `o{` (0 o muchos) se muestran junto a cada extremo de la línea. La Figura 3 del Cuaderno de Arquitectura muestra la leyenda. La relación 13 tiene `||` en el lado `usuarios` porque `actualizado_por` es NOT NULL.

\*\*Nota sobre UNIQUE compuesto:\*\* `accesos_vivienda` tiene `UNIQUE(usuario_id, vivienda_id)` — un usuario solo puede tener un acceso por vivienda. Este UNIQUE no se muestra campo por campo en el diagrama (es compuesto); aparece como anotación `UNIQUE(usuario_id, vivienda_id)` debajo de la tabla.

\---

\## 4. Diccionario de datos

\### 4.1 `usuarios`

| Campo | Tipo | Restricción | Notas |

| :--- | :--- | :--- | :--- |

| id | INT | PK, NOT NULL, AUTO_INCREMENT | |

| username | VARCHAR(50) | UNIQUE | NULL para admin/junta/propietario. Solo inquilinos lo tienen |

| password_hash | VARCHAR(255) | NULL | NULL hasta que el usuario activa su cuenta. Tras activar: `password_hash()` de PHP |

| codigo_activacion_hash | VARCHAR(255) | NULL | Hash del código de activación (SHA-256 de 8 hex chars). NULL tras activar. Se genera en la carga masiva |

| rol | ENUM('admin','junta','usuario') | NOT NULL | |

| activo | TINYINT(1) | NOT NULL, DEFAULT 0 | 0 mientras la cuenta está pendiente de activación o desactivada |

| notificaciones_activas | TINYINT(1) | NOT NULL, DEFAULT 1 | |

| intentos_fallidos | INT | NOT NULL, DEFAULT 0 | Contador de intentos fallidos de login desde el último login exitoso o último bloqueo |

| bloqueado_hasta | DATETIME | NULL | NULL = no bloqueado. En UTC |

| sesion_version | INT | NOT NULL, DEFAULT 1 | Incrementa al resetear contraseña (admin) o cambio voluntario. Invalida sesiones activas |

| nombre | VARCHAR(100) | NULL | NULL para inquilinos |

| cedula | VARCHAR(20) | UNIQUE | NULL para inquilinos |

| email | VARCHAR(100) | UNIQUE | NULL para inquilinos |

| telefono | VARCHAR(20) | NULL | NULL para inquilinos |

| creado_en | DATETIME | NOT NULL | UTC |

\*\*Regla:\*\* al menos uno de `username`, `cedula`, `email` debe ser no NULL. Validación en aplicación.

\*\*Estados de la cuenta:\*\*

\- \*\*Pendiente de activación\*\*: `activo=0`, `password_hash=NULL`, `codigo_activacion_hash != NULL`. Se crea así en la carga masiva.

\- \*\*Activa\*\*: `activo=1`, `password_hash != NULL`, `codigo_activacion_hash=NULL`. Tras el flujo de activación.

\- \*\*Desactivada\*\*: `activo=0`, `password_hash != NULL`, `codigo_activacion_hash=NULL`. Desactivada por el admin.

\- \*\*Bloqueada temporalmente\*\*: `bloqueado_hasta > NOW()`. Tras 5 intentos fallidos de login.

\*\*Regla de login:\*\* un usuario con `activo=0` no puede iniciar sesión. Si `activo=0` y `codigo_activacion_hash != NULL` → "Cuenta pendiente de activación". Si `activo=0` sin código → "Cuenta desactivada. Contacta al administrador". Si `bloqueado_hasta > NOW()` → "Cuenta bloqueada temporalmente. Intenta de nuevo en X minutos".

\*\*Regla de lockout:\*\* 5 intentos fallidos de `password_verify()` → `bloqueado_hasta = NOW() + 15 min`, `intentos_fallidos = 0`. Login exitoso o reset de contraseña por admin → ambos campos a 0 / NULL. Los casos "pendiente de activación" y "cuenta desactivada" NO cuentan como intento fallido.

\*\*Código de activación:\*\* 8 caracteres hex en mayúsculas: `strtoupper(bin2hex(random_bytes(4)))`. Se almacena `hash('sha256', $codigo)` en `codigo_activacion_hash`. Se verifica con `hash_equals(hash('sha256', $codigo_ingresado), $hash)`.

\*\*`sesion_version`:\*\* al login se guarda en `$_SESSION['sesion_version']`. `auth.php` compara en cada petición con `usuarios.sesion_version`; si no coincide → `session_destroy()` + flash + redirect a login. Incrementa en: reset de contraseña por admin, cambio voluntario (si se implementa).

\### 4.2 `viviendas`

| Campo | Tipo | Restricción | Notas |

| :--- | :--- | :--- | :--- |

| id | INT | PK, NOT NULL, AUTO_INCREMENT | |

| codigo | VARCHAR(20) | UNIQUE, NOT NULL | Formato simple: `R10`, `R11`, etc. Definido con la junta |

| propietario_id | INT | FK → usuarios.id, NOT NULL | Titular de la solvencia |

| activa | TINYINT(1) | NOT NULL, DEFAULT 1 | |

| creado_en | DATETIME | NOT NULL | UTC. El mes de inicio de cobro se deriva de este campo (calculado en PHP) |

| actualizado_en | DATETIME | NULL | UTC |

\### 4.3 `accesos_vivienda`

| Campo | Tipo | Restricción | Notas |

| :--- | :--- | :--- | :--- |

| id | INT | PK, NOT NULL, AUTO_INCREMENT | |

| usuario_id | INT | FK → usuarios.id, NOT NULL | |

| vivienda_id | INT | FK → viviendas.id, NOT NULL | |

| tipo | ENUM('titular','inquilino') | NOT NULL | |

| activo | TINYINT(1) | NOT NULL, DEFAULT 1 | |

| creado_por | INT | FK → usuarios.id, NOT NULL | |

| creado_en | DATETIME | NOT NULL | UTC |

| revocado_en | DATETIME | NULL | NULL si está activo. UTC |

| request_id | CHAR(36) | UNIQUE, NULL | UUID v4. Idempotencia en crear acceso de inquilino. NULL si se creó fuera del flujo de form |

| — | — | \*\*UNIQUE(usuario_id, vivienda_id)\*\* | Restricción compuesta |

\### 4.4 `recaudaciones`

| Campo | Tipo | Restricción | Notas |

| :--- | :--- | :--- | :--- |

| id | INT | PK, NOT NULL, AUTO_INCREMENT | |

| titulo | VARCHAR(150) | NOT NULL | |

| descripcion | TEXT | NULL | |

| monto_usd | DECIMAL(10,2) | NOT NULL | Monto por vivienda |

| fecha_limite | DATE | NOT NULL | Sin timezone |

| estado | ENUM('activa','cerrada') | NOT NULL, DEFAULT 'activa' | |

| creado_por | INT | FK → usuarios.id, NOT NULL | |

| creado_en | DATETIME | NOT NULL | UTC |

| request_id | CHAR(36) | UNIQUE, NULL | UUID v4. Idempotencia en crear recaudación. NULL si se creó fuera del flujo de form |

\### 4.5 `pagos`

| Campo | Tipo | Restricción | Notas |

| :--- | :--- | :--- | :--- |

| id | INT | PK, NOT NULL, AUTO_INCREMENT | |

| vivienda_id | INT | FK → viviendas.id, NOT NULL | |

| recaudacion_id | INT | FK → recaudaciones.id, NULL | NULL si no vinculado a recaudación |

| creado_por | INT | FK → usuarios.id, NOT NULL | Quien subió el comprobante |

| confirmado_por | INT | FK → usuarios.id, NULL | NULL hasta confirmación |

| recibido_por | INT | FK → usuarios.id, NULL | NULL excepto si metodo = 'efectivo' |

| tipo | ENUM('ordinario','extraordinario') | NOT NULL | |

| concepto | VARCHAR(255) | NOT NULL | |

| periodo | VARCHAR(7) | NOT NULL | Formato YYYY-MM |

| monto_usd | DECIMAL(10,2) | NOT NULL | |

| tasa | DECIMAL(10,2) | NOT NULL | Tasa aplicada al momento del pago |

| monto_bs | DECIMAL(12,2) | NOT NULL | |

| fecha_pago | DATE | NOT NULL | Fecha según comprobante. Sin timezone |

| banco | VARCHAR(50) | NULL | NULL para efectivo |

| referencia | VARCHAR(4) | NULL | Últimos 4 dígitos. NULL para efectivo. SIN UNIQUE |

| metodo | ENUM('transferencia','pago_movil','efectivo') | NOT NULL | |

| estado | ENUM('pendiente','aprobado','rechazado') | NOT NULL, DEFAULT 'pendiente' | |

| motivo_rechazo | VARCHAR(255) | NULL | NULL si no rechazado |

| comprobante_url | VARCHAR(255) | NULL | NULL solo si metodo = 'efectivo' |

| solvencia_codigo | VARCHAR(20) | UNIQUE | Formato `EB-{YYYY}-{id con 6 dígitos}` (ej. `EB-2026-000123`). NULL hasta aprobación |

| clave_unica | VARCHAR(50) | UNIQUE, NULL | `O-{vivienda_id}-{periodo}` para ordinarios en estado `pendiente` o `aprobado`. NULL en extraordinarios y en rechazados. Idempotencia + enforza "no más de un aprobado por vivienda y período" |

| confirmado_en | DATETIME | NULL | NULL hasta confirmación. UTC |

| creado_en | DATETIME | NOT NULL | UTC |

\### 4.6 `debe_haber`

| Campo | Tipo | Restricción | Notas |

| :--- | :--- | :--- | :--- |

| id | INT | PK, NOT NULL, AUTO_INCREMENT | |

| periodo | VARCHAR(7) | UNIQUE, NOT NULL | YYYY-MM. Un archivo por período |

| archivo_url | VARCHAR(255) | NOT NULL | |

| tipo | ENUM('imagen','pdf') | NOT NULL | Lo determina el sistema, no el usuario |

| subido_por | INT | FK → usuarios.id, NOT NULL | |

| subido_en | DATETIME | NOT NULL | UTC |

\### 4.7 `notificaciones`

| Campo | Tipo | Restricción | Notas |

| :--- | :--- | :--- | :--- |

| id | INT | PK, NOT NULL, AUTO_INCREMENT | |

| usuario_id | INT | FK → usuarios.id, NOT NULL | |

| tipo | VARCHAR(50) | NOT NULL | Ver catálogo abajo |

| mensaje | VARCHAR(255) | NOT NULL | |

| leida | TINYINT(1) | NOT NULL, DEFAULT 0 | |

| creado_en | DATETIME | NOT NULL | UTC |

\*\*Catálogo de `tipo`:\*\* `pago_pendiente`, `pago_confirmado`, `pago_rechazado`, `solvencia_generada`, `recaudacion_nueva`, `meses_adeudados`, `pago_efectivo_asignado`.

\### 4.8 `configuracion`

| Campo | Tipo | Restricción | Notas |

| :--- | :--- | :--- | :--- |

| id | INT | PK, NOT NULL, AUTO_INCREMENT | Siempre 1 (fila única) |

| cuota_ordinaria_usd | DECIMAL(10,2) | NOT NULL | Valor vigente de la cuota ordinaria |

| actualizado_por | INT | FK → usuarios.id, NOT NULL | Admin que ejecutó el setup (primera fila) o última modificación |

| actualizado_en | DATETIME | NOT NULL | UTC |

\*\*Regla:\*\* la tabla tiene una sola fila (`id = 1`). Se crea en el setup inicial (TASK-009) junto con el admin. `actualizado_por` = admin que ejecutó el setup. Modificaciones posteriores actualizan `actualizado_por` y `actualizado_en`.

\### 4.9 `migraciones_aplicadas`

| Campo | Tipo | Restricción | Notas |

| :--- | :--- | :--- | :--- |

| nombre | VARCHAR(100) | PK, NOT NULL | ej. `001_initial`, `002_add_sesion_version` |

| aplicada_en | DATETIME | NOT NULL | UTC |

\*\*Regla:\*\* se crea en `schema.sql` y en `001_initial.sql`. `scripts/migrate.php` inserta una fila por cada migración aplicada. En producción (hosting), si se aplica manualmente vía phpMyAdmin, registrar la fila manualmente.

\---

\## 5. Reglas de integridad

\### 5.1 Restricciones UNIQUE

\- `viviendas.codigo` — formato simple: `R10`, `R11`, etc. UNIQUE.

\- `usuarios.username`, `usuarios.cedula`, `usuarios.email` — cada uno UNIQUE (nullable).

\- `pagos.solvencia_codigo` — formato `EB-{YYYY}-{id con 6 dígitos}`. UNIQUE (nullable hasta aprobación).

\- `pagos.clave_unica` — `O-{vivienda_id}-{periodo}` para ordinarios pending/approved. UNIQUE (nullable). Enforza "no más de un aprobado por vivienda y período" + idempotencia de subida.

\- `accesos_vivienda.request_id` — UUID v4. UNIQUE (nullable). Idempotencia en crear acceso de inquilino.

\- `recaudaciones.request_id` — UUID v4. UNIQUE (nullable). Idempotencia en crear recaudación.

\- `debe_haber.periodo` UNIQUE.

\- `accesos_vivienda(usuario_id, vivienda_id)` UNIQUE compuesto.

\- `migraciones_aplicadas.nombre` PK.

\- \*\*`pagos` NO tiene `UNIQUE(banco, referencia)`\*\*: la referencia son 4 dígitos, con colisión probable. La validación de duplicados se hace en aplicación (advertencia al usuario si coincide `banco + referencia + vivienda_id + periodo`).

\### 5.2 Reglas de negocio sobre los datos (validadas en aplicación)

\*\*Timezone:\*\*

\- Todos los campos `DATETIME` (`creado_en`, `actualizado_en`, `confirmado_en`, `subido_en`, `revocado_en`, `bloqueado_hasta`) se guardan en \*\*UTC\*\*.

\- Los campos `DATE` (`fecha_pago`, `fecha_limite`) y `VARCHAR(7)` (`periodo`) \*\*no tienen timezone\*\*; se guardan tal cual los ingresa el usuario.

\- El mes de inicio de cobro de cada vivienda se calcula en PHP: convertir `viviendas.creado_en` (UTC) a `America/Caracas`, luego `format('Y-m')`. \*\*No usar `DATE_FORMAT` de MySQL ni `CONVERT_TZ`.\*\*

\- Las vistas convierten UTC → `America/Caracas` al mostrar fechas con `format_fecha()` / `format_fecha_corta()`.

\*\*Pagos:\*\*

\- No puede existir más de un pago con `estado = 'aprobado'` para el mismo `(vivienda_id, periodo)` cuando `tipo = 'ordinario'`. Extraordinarios no tienen esta restricción. Se enforza en BD con `clave_unica`.

\- `clave_unica` se setea al insertar un pago ordinario: `O-{vivienda_id}-{periodo}`. Se mantiene al confirmar. Se resetea a NULL al rechazar. Extraordinarios: `clave_unica = NULL` siempre.

\- `comprobante_url` NULL solo si `metodo = 'efectivo'`. Obligatorio para transferencia y pago móvil.

\- `banco` y `referencia` obligatorios para transferencia y pago móvil; NULL para efectivo.

\- `recibido_por` solo se llena si `metodo = 'efectivo'`. NULL en otros casos.

\- `confirmado_por` solo se llena si `estado = 'aprobado'`. NULL en otros casos.

\- `confirmado_en` solo se llena si `estado = 'aprobado'`. NULL en otros casos.

\- `motivo_rechazo` solo se llena si `estado = 'rechazado'`. NULL en otros casos.

\- `solvencia_codigo` solo se llena si `estado = 'aprobado'`. NULL en otros casos.

\- Un pago `aprobado` no puede volver a `pendiente` ni a `rechazado`.

\- Un pago `rechazado` no se edita; el usuario sube uno nuevo.

\- `pagos.estado` empieza en `'pendiente'` al crearse.

\*\*Usuarios:\*\*

\- Al menos uno de `username`, `cedula`, `email` debe ser no NULL.

\- Los inquilinos solo tienen `username` (NULL `nombre`, `cedula`, `email`, `telefono`).

\- Admin, junta y propietario tienen `username = NULL` y al menos `cedula` o `email`.

\- Al crear un usuario por carga masiva: `activo=0`, `password_hash=NULL`, `codigo_activacion_hash=<hash>`.

\- Al activar: `activo=1`, `password_hash=<hash>`, `codigo_activacion_hash=NULL`.

\- Un usuario con `activo=0` no puede iniciar sesión.

\- Lockout: 5 intentos fallidos de `password_verify()` → `bloqueado_hasta = NOW() + 15 min`, `intentos_fallidos = 0`. Login exitoso o reset admin → resetean ambos campos. Los casos "pendiente de activación" y "cuenta desactivada" NO cuentan como intento fallido.

\- Código de activación: 8 hex chars uppercase. Almacenado como `hash('sha256', $codigo)` en `codigo_activacion_hash`.

\- `sesion_version`: incrementa al resetear contraseña (admin) o cambio voluntario. `auth.php` compara en cada petición con `$_SESSION['sesion_version']`; si no coincide → invalida sesión.

\*\*Accesos:\*\*

\- `UNIQUE(usuario_id, vivienda_id)` garantiza un solo acceso por usuario por vivienda.

\- Al crear una vivienda, se crea automáticamente el acceso `tipo = 'titular'` para `propietario_id`.

\- Revocación: `accesos_vivienda.activo = 0`, `revocado_en = NOW()`, `usuarios.activo = 0`. Efecto inmediato.

\- `request_id` UNIQUE en `accesos_vivienda` y `recaudaciones`: idempotencia en creación de acceso de inquilino y creación de recaudación. Generado como UUID v4 al renderizar el form; guardado en hidden field. Si el INSERT choca con UNIQUE → la operación ya se ejecutó → redirect a la vista de éxito. No depende de sesión.

\*\*Debe-Haber:\*\*

\- Re-subida del mismo período \*\*sobrescribe\*\* registro y archivo (no guarda histórico de versiones). Se implementa con `INSERT ... ON DUPLICATE KEY UPDATE` (upsert atómico).

\*\*Recaudaciones:\*\*

\- `monto_usd > 0`.

\- `fecha_limite` futura al momento de crear.

\- `request_id` UNIQUE (mismo patrón que accesos_vivienda).

\### 5.3 Eliminación

\- \*\*PROHIBIDO\*\* `DELETE FROM`. Se desactiva con `activo = 0` / `activa = 0`.

\- Los registros nunca se eliminan físicamente, ni siquiera en correcciones (el pago rechazado queda en historial; la recaudación se cierra, no se borra; el Debe-Haber se sobrescribe, no se borra).

\### 5.4 Idempotencia

| Escenario | Mecanismo |

| :--- | :--- |

| Doble clic en Confirmar/Rechazar pago | `UPDATE pagos SET ... WHERE id=:id AND estado='pendiente'`. Si `rowCount() === 0` → "Este pago ya fue procesado por otro miembro de la Junta" (sin notificación). |

| Dos miembros confirman el mismo pago simultáneamente | Igual que el anterior. |

| Doble clic en Subir comprobante ordinario | `pagos.clave_unica` UNIQUE. Si el INSERT choca con UNIQUE (error 23000) → "Ya tienes un pago pendiente o aprobado para este período." |

| Doble clic en Crear acceso de inquilino | `accesos_vivienda.request_id` UNIQUE. Si choca con UNIQUE → operación ya ejecutada → redirect a éxito. |

| Doble clic en Crear recaudación | `recaudaciones.request_id` UNIQUE. Si choca con UNIQUE → operación ya ejecutada → redirect a éxito. |

| Doble clic en Crear vivienda / Crear usuario | UNIQUE en BD (`viviendas.codigo`, `usuarios.email/cedula/username`) → el segundo INSERT falla. |

| Doble clic en Setup / Activar cuenta | Setup: 403 si ya hay admin. Activar: si ya `activo=1`, "cuenta ya activada". |

| Doble subida de Debe-Haber | `INSERT ... ON DUPLICATE KEY UPDATE` (upsert atómico). `debe_haber.periodo` UNIQUE. |

\*\*No implementado en el MVP:\*\* rate limiting en activación y subir comprobante (mitigado por código de activación de 8 chars y `clave_unica` respectivamente).

\---

\## 6. Clasificación conceptual

\*\*Entidades fuertes\*\* (existen independientemente del resto): `usuarios`, `viviendas`, `recaudaciones`, `debe_haber`, `configuracion`.

\*\*Entidades débiles\*\* (dependencia existencial con FK NOT NULL):

\- `accesos_vivienda` — depende de `usuarios` y `viviendas`.

\- `notificaciones` — depende de `usuarios`.

\- `pagos` — depende de `viviendas`.

\*\*Entidad asociativa:\*\* `accesos_vivienda` actúa como entidad asociativa entre `usuarios` y `viviendas`.

\*\*Decisión de diseño:\*\* todas las tablas usan clave primaria sustituta (`id` autoincremental) en lugar de claves compuestas. Por eso las relaciones se mantienen como \*\*no identificantes\*\* en pata de gallo (la FK no forma parte de la PK del hijo). La dependencia existencial se refuerza en aplicación mediante `UNIQUE(usuario_id, vivienda_id)` y validaciones de FK.

\*\*Nota para el diagrama:\*\* la notación de pata de gallo no tiene símbolo para "entidad débil" (eso es Chen: doble rectángulo + doble rombo). En el diagrama las entidades débiles se ven como cualquier otra; la dependencia se documenta aquí, no en el diagrama.

\---

\## 7. Transacciones obligatorias

Operaciones que DEBEN ejecutarse en `BEGIN / COMMIT / ROLLBACK`:

\- \*\*Setup inicial\*\*: insertar usuario admin (`rol='admin'`, `activo=1`, `password_hash`) + insertar fila única de `configuracion` (`id=1`, `cuota_ordinaria_usd=8.00`, `actualizado_por=<id del admin>`, `actualizado_en=NOW()`).

\- \*\*Carga masiva (por fila del CSV)\*\*: insertar `usuarios` (`rol='usuario'`, `cedula`, `nombre`, `email`, `password_hash=NULL`, `activo=0`, `codigo_activacion_hash=<hash>`) + insertar `viviendas` (`codigo`, `propietario_id=<id>`, `activa=1`, `creado_en=NOW()`) + insertar `accesos_vivienda` (`usuario_id=<id>`, `vivienda_id=<id>`, `tipo='titular'`, `activo=1`, `creado_por=<admin del setup>`). Todo o nada por fila; si una fila falla, se reporta y se aborta.

\- \*\*Confirmar pago\*\*: `UPDATE pagos SET estado='aprobado', confirmado_por=:uid, confirmado_en=NOW(), solvencia_codigo=:cod WHERE id=:id AND estado='pendiente'`. Si `rowCount() === 0` → rollback + flash "Este pago ya fue procesado". Si `rowCount() === 1` → `INSERT notificacion` (usuario que subió, tipo `pago_confirmado`). Commit.

\- \*\*Rechazar pago\*\*: `UPDATE pagos SET estado='rechazado', motivo_rechazo=:motivo, clave_unica=NULL WHERE id=:id AND estado='pendiente'`. Si `rowCount() === 0` → rollback + flash "Este pago ya fue procesado". Si `rowCount() === 1` → `INSERT notificacion` (usuario que subió, tipo `pago_rechazado`). Commit.

\- \*\*Crear acceso de inquilino\*\*: crear `usuario` (`rol='usuario'`, `username`, `password_hash`, `activo=1`) + crear `accesos_vivienda` (`tipo='inquilino'`, `activo=1`, `creado_por`=titular, `request_id`=UUID) + crear `notificacion` si aplica. Si el INSERT de `accesos_vivienda` choca con UNIQUE (`request_id` o `(usuario_id, vivienda_id)`) → rollback + redirect a éxito. (El inquilino se crea activo directamente, sin flujo de activación.)

\- \*\*Crear vivienda\*\*: crear `vivienda` + crear `accesos_vivienda` (`tipo='titular'`, `activo=1`, `creado_por`=sesión).

\- \*\*Revocar acceso\*\*: actualizar `accesos_vivienda` (`activo=0`, `revocado_en=NOW()`) + actualizar `usuario` (`activo=0`).

\- \*\*Subir pago\*\*: insertar `pagos` (con `clave_unica` si ordinario) + crear `notificacion`(es) a la Junta (todos si transferencia/pago móvil; solo `recibido_por` si efectivo). Si el INSERT de `pagos` choca con UNIQUE (`clave_unica`) → rollback + flash "Ya tienes un pago pendiente o aprobado para este período."

\- \*\*Crear recaudación\*\*: insertar `recaudacion` (con `request_id`=UUID) + crear `notificacion`(es) a usuarios con acceso activo (tipo `recaudacion_nueva`). Si choca con UNIQUE (`request_id`) → rollback + redirect a éxito.

\- \*\*Reset de contraseña (admin)\*\*: `UPDATE usuarios SET password_hash=:h, sesion_version=sesion_version+1, intentos_fallidos=0, bloqueado_hasta=NULL WHERE id=:id`. Transacción de un solo paso por consistencia.

\---

\## 8. `schema.sql` — referencia de creación

Al generar `schema.sql`:

\- Motor \*\*InnoDB\*\* en todas las tablas.

\- Charset `utf8mb4`, collation `utf8mb4_unicode_ci`.

\- Orden de creación: `usuarios` → `viviendas` → `recaudaciones` → `pagos` → `debe_haber` → `notificaciones` → `configuracion` → `accesos_vivienda` → `migraciones_aplicadas` (por las FKs).

\- FKs con `ON DELETE RESTRICT ON UPDATE CASCADE` (no se permite borrar padre con hijos).

\- Índices en FKs para acelerar JOINs (`idx_vivienda_id`, `idx_usuario_id`, etc.).

\- `pagos` tiene 5 FKs a `usuarios` (creado_por, confirmado_por, recibido_por) y 2 a otras (vivienda_id, recaudacion_id). Cada una con nombre de constraint distinto (`fk_pagos_vivienda`, `fk_pagos_creado_por`, etc.).

\- `accesos_vivienda` tiene 3 FKs a `usuarios` (usuario_id, creado_por) y 1 a `viviendas` (vivienda_id).

\- `configuracion` tiene 1 FK a `usuarios` (actualizado_por).

\- `pagos.clave_unica` UNIQUE. `accesos_vivienda.request_id` UNIQUE. `recaudaciones.request_id` UNIQUE.

\- `usuarios` tiene `intentos_fallidos INT NOT NULL DEFAULT 0`, `bloqueado_hasta DATETIME NULL`, `sesion_version INT NOT NULL DEFAULT 1`.

\- `configuracion` es single-row: `id INT PK`, `cuota_ordinaria_usd DECIMAL(10,2) NOT NULL`, `actualizado_por INT NOT NULL`, `actualizado_en DATETIME NOT NULL`. (No tiene `clave`, `valor`, `descripcion`.)

\- `migraciones_aplicadas`: `nombre VARCHAR(100) PK`, `aplicada_en DATETIME NOT NULL`.

\### 8.1 Estrategia de migraciones

`schema.sql` es el schema inicial completo (referencia para BD limpia en desarrollo o instalación nueva).

\*\*Después de la entrega inicial, `schema.sql` NO se modifica.\*\* Todo cambio de schema va como migración incremental:

sql/migrations/  
├── 001_initial.sql ← contenido idéntico a schema.sql (para tracking)  
├── 002_add_sesion_version.sql  
├── 003\_...sql



\*\*Reglas:\*\*

\- Nombre: `NNN_descripcion.sql` (número correlativo).

\- `scripts/migrate.php` (CLI) lee archivos en orden numérico, aplica los pendientes (transacción por archivo) y registra en tabla `migraciones_aplicadas`.

\- Cada migración documenta `-- rollback` en comentarios (sentencias inversas, no se ejecutan automáticamente).

\- En producción (hosting compartido): ejecutar el SQL de la migración manualmente vía phpMyAdmin y registrar la fila en `migraciones_aplicadas`.

\- `migraciones_aplicadas` se crea en `schema.sql` (y en `001_initial.sql`).

\*\*Flujo de `scripts/migrate.php`:\*\*

1\. Conecta a BD (lee `.env`).

2\. `SELECT nombre FROM migraciones_aplicadas`.

3\. Lista archivos en `sql/migrations/*.sql` ordenados numéricamente.

4\. Para cada archivo no aplicado: ejecuta el SQL (transacción por archivo), inserta en `migraciones_aplicadas`.

5\. Reporta cuántas migraciones aplicó.

\---

\## 9. Pendientes [POR DEFINIR]

\- \*\*Cambio de contraseña forzado en primer login\*\* (admin reset): cuando el admin resetea una contraseña (TASK-057), el usuario recibe una temporal. No está definido si debe forzarse el cambio en el primer login. Deferido. Si se implementa, requeriría campo `usuarios.debe_cambiar_password TINYINT(1) NOT NULL DEFAULT 0` (no añadir hasta decisión).

\- Tamaño de página de paginación (afecta a `LIMIT`/`OFFSET` en consultas). Provisional: 20 ítems.

\- Comportamiento exacto al desactivar `notificaciones_activas = 0`: ¿dejar de generar o generar pero no mostrar?

\- Distribución del código de activación por email: `[POR DEFINIR]` (la vía principal es la Junta con CSV exportado).

\- Hosting concreto (deferido).

\---

\*\*Fin de docs/DATABASE.md\*\*