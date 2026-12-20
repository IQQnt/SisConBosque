\# docs/[DATABASE.md](http://DATABASE.md) — Modelo de datos

\# Sistema Web de Registro de Pagos y Transparencia — Urbanización El Bosque

\# Se carga cuando la tarea toca base de datos, entidades, reglas de integridad o consultas.

\---

\## 1. Propósito

Este documento es la especificación completa del modelo de datos: tablas, campos, tipos, restricciones, relaciones, cardinalidades y reglas de integridad. Si vas a crear `schema.sql`, escribir un repositorio o una consulta, lee la sección correspondiente antes.

Las reglas de negocio generales y las prohibiciones críticas están en [`AGENTS.md`](http://AGENTS.md) y `docs/[ARCHITECTURE.md](http://ARCHITECTURE.md)`. Aquí solo van las reglas que afectan a \*\*los datos\*\*.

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

| `configuracion` | Fuerte | Parámetros configurables (cuota ordinaria, etc.) |

\*\*Tablas eliminadas/descartadas (NO crear):\*\* `egresos`, `recaudacion_pagos`, `invitaciones`, `residentes_vivienda`.

\---

\## 3. Relaciones y cardinalidades

Convención: `1:N` se lee "1 usuario puede tener N viviendas". La columna \*\*Tipo FK\*\* indica si la FK es obligatoria (NOT NULL) u opcional (NULL).

| # | Origen → Destino | FK | Tipo FK | Cardinalidad | Descripción |

| :--- | :--- | :--- | :--- | :--- | :--- |

| 1 | usuarios → viviendas | `viviendas.propietario_id` | NOT NULL | 1:N | Cada vivienda tiene 1 propietario titular; un usuario puede ser titular de 0 o muchas viviendas. |

| 2 | usuarios → accesos\_vivienda | `accesos_vivienda.usuario_id` | NOT NULL | 1:N | Cada acceso pertenece a 1 usuario; un usuario puede tener 0 o muchos accesos. |

| 3 | usuarios → accesos\_vivienda | `accesos_vivienda.creado_por` | NOT NULL | 1:N | Cada acceso fue creado por 1 usuario; un usuario puede haber creado 0 o muchos accesos. |

| 4 | viviendas → accesos\_vivienda | `accesos_vivienda.vivienda_id` | NOT NULL | 1:N | Cada acceso corresponde a 1 vivienda; una vivienda puede tener 0 o muchos accesos. |

| 5 | viviendas → pagos | `pagos.vivienda_id` | NOT NULL | 1:N | Cada pago corresponde a 1 vivienda; una vivienda puede tener 0 o muchos pagos. |

| 6 | recaudaciones → pagos | `pagos.recaudacion_id` | NULL | 1:N | Cada pago puede vincularse a 0 o 1 recaudación; una recaudación puede tener 0 o muchos pagos. |

| 7 | usuarios → pagos | `pagos.creado_por` | NOT NULL | 1:N | Cada pago fue subido por 1 usuario; un usuario puede haber subido 0 o muchos pagos. |

| 8 | usuarios → pagos | `pagos.confirmado_por` | NULL | 1:N | Cada pago puede haber sido confirmado por 0 o 1 usuario; un usuario puede haber confirmado 0 o muchos pagos. |

| 9 | usuarios → pagos | `pagos.recibido_por` | NULL | 1:N | Cada pago en efectivo puede tener 0 o 1 receptor; un usuario puede haber recibido 0 o muchos pagos. |

| 10 | usuarios → recaudaciones | `recaudaciones.creado_por` | NOT NULL | 1:N | Cada recaudación fue creada por 1 usuario; un usuario puede haber creado 0 o muchas recaudaciones. |

| 11 | usuarios → debe\_haber | `debe_haber.subido_por` | NOT NULL | 1:N | Cada Debe-Haber fue subido por 1 usuario; un usuario puede haber subido 0 o muchos Debe-Haber. |

| 12 | usuarios → notificaciones | `notificaciones.usuario_id` | NOT NULL | 1:N | Cada notificación pertenece a 1 usuario; un usuario puede tener 0 o muchas notificaciones. |

| 13 | usuarios → configuracion | `configuracion.actualizado_por` | NULL | 1:N | Cada parámetro puede haber sido actualizado por 0 o 1 usuario; un usuario puede haber actualizado 0 o muchos parámetros. |

\*\*Nota sobre el diagrama ER:\*\* la notación de pata de gallo (crow's foot) se usa en el diagrama visual (`figuras/entidad_relacion.png`). Los símbolos `||` (exactamente 1), `o|` (0 o 1), `o{` (0 o muchos) se muestran junto a cada extremo de la línea. La Figura 3 del Cuaderno de Arquitectura muestra la leyenda.

\*\*Nota sobre UNIQUE compuesto:\*\* `accesos_vivienda` tiene `UNIQUE(usuario_id, vivienda_id)` — un usuario solo puede tener un acceso por vivienda. Este UNIQUE no se muestra campo por campo en el diagrama (es compuesto); aparece como anotación `UNIQUE(usuario_id, vivienda_id)` debajo de la tabla.

\---

\## 4. Diccionario de datos

\### 4.1 `usuarios`

| Campo | Tipo | Restricción | Notas |

| :--- | :--- | :--- | :--- |

| id | INT | PK, NOT NULL, AUTO\_INCREMENT | |

| username | VARCHAR(50) | UNIQUE | NULL para admin/junta/propietario. Solo inquilinos lo tienen |

| password\_hash | VARCHAR(255) | NOT NULL | `password_hash()` de PHP |

| rol | ENUM('admin','junta','usuario') | NOT NULL | |

| activo | TINYINT(1) | NOT NULL, DEFAULT 1 | |

| notificaciones\_activas | TINYINT(1) | NOT NULL, DEFAULT 1 | |

| nombre | VARCHAR(100) | NULL | NULL para inquilinos |

| cedula | VARCHAR(20) | UNIQUE | NULL para inquilinos |

| email | VARCHAR(100) | UNIQUE | NULL para inquilinos |

| telefono | VARCHAR(20) | NULL | NULL para inquilinos |

| creado\_en | DATETIME | NOT NULL | |

\*\*Regla:\*\* al menos uno de `username`, `cedula`, `email` debe ser no NULL. Validación en aplicación.

\*\*\[POR DEFINIR\]:\*\* `debe_cambiar_password TINYINT(1) NOT NULL DEFAULT 0` — el mecanismo de primer login y cambio de contraseña está pendiente de definir. No añadir hasta decisión.

\### 4.2 `viviendas`

| Campo | Tipo | Restricción | Notas |

| :--- | :--- | :--- | :--- |

| id | INT | PK, NOT NULL, AUTO\_INCREMENT | |

| codigo | VARCHAR(20) | UNIQUE, NOT NULL | Formato \[POR DEFINIR\] con la junta |

| propietario\_id | INT | FK → [usuarios.id](http://usuarios.id), NOT NULL | Titular de la solvencia |

| activa | TINYINT(1) | NOT NULL, DEFAULT 1 | |

| creado\_en | DATETIME | NOT NULL | |

| actualizado\_en | DATETIME | NULL | |

\### 4.3 `accesos_vivienda`

| Campo | Tipo | Restricción | Notas |

| :--- | :--- | :--- | :--- |

| id | INT | PK, NOT NULL, AUTO\_INCREMENT | |

| usuario\_id | INT | FK → [usuarios.id](http://usuarios.id), NOT NULL | |

| vivienda\_id | INT | FK → [viviendas.id](http://viviendas.id), NOT NULL | |

| tipo | ENUM('titular','inquilino') | NOT NULL | |

| activo | TINYINT(1) | NOT NULL, DEFAULT 1 | |

| creado\_por | INT | FK → [usuarios.id](http://usuarios.id), NOT NULL | |

| creado\_en | DATETIME | NOT NULL | |

| revocado\_en | DATETIME | NULL | NULL si está activo |

| — | — | \*\*UNIQUE(usuario\_id, vivienda\_id)\*\* | Restricción compuesta |

\### 4.4 `recaudaciones`

| Campo | Tipo | Restricción | Notas |

| :--- | :--- | :--- | :--- |

| id | INT | PK, NOT NULL, AUTO\_INCREMENT | |

| titulo | VARCHAR(150) | NOT NULL | |

| descripcion | TEXT | NULL | |

| monto\_usd | DECIMAL(10,2) | NOT NULL | Monto por vivienda |

| fecha\_limite | DATE | NOT NULL | |

| estado | ENUM('activa','cerrada') | NOT NULL, DEFAULT 'activa' | |

| creado\_por | INT | FK → [usuarios.id](http://usuarios.id), NOT NULL | |

| creado\_en | DATETIME | NOT NULL | |

\### 4.5 `pagos`

| Campo | Tipo | Restricción | Notas |

| :--- | :--- | :--- | :--- |

| id | INT | PK, NOT NULL, AUTO\_INCREMENT | |

| vivienda\_id | INT | FK → [viviendas.id](http://viviendas.id), NOT NULL | |

| recaudacion\_id | INT | FK → [recaudaciones.id](http://recaudaciones.id), NULL | NULL si no vinculado a recaudación |

| creado\_por | INT | FK → [usuarios.id](http://usuarios.id), NOT NULL | Quien subió el comprobante |

| confirmado\_por | INT | FK → [usuarios.id](http://usuarios.id), NULL | NULL hasta confirmación |

| recibido\_por | INT | FK → [usuarios.id](http://usuarios.id), NULL | NULL excepto si metodo = 'efectivo' |

| tipo | ENUM('ordinario','extraordinario') | NOT NULL | |

| concepto | VARCHAR(255) | NOT NULL | |

| periodo | VARCHAR(7) | NOT NULL | Formato YYYY-MM |

| monto\_usd | DECIMAL(10,2) | NOT NULL | |

| tasa | DECIMAL(10,2) | NOT NULL | Tasa aplicada al momento del pago |

| monto\_bs | DECIMAL(12,2) | NOT NULL | |

| fecha\_pago | DATE | NOT NULL | Fecha según comprobante |

| banco | VARCHAR(50) | NULL | NULL para efectivo |

| referencia | VARCHAR(4) | NULL | Últimos 4 dígitos. NULL para efectivo. SIN UNIQUE |

| metodo | ENUM('transferencia','pago\_movil','efectivo') | NOT NULL | |

| estado | ENUM('pendiente','aprobado','rechazado') | NOT NULL, DEFAULT 'pendiente' | |

| motivo\_rechazo | VARCHAR(255) | NULL | NULL si no rechazado |

| comprobante\_url | VARCHAR(255) | NULL | NULL solo si metodo = 'efectivo' |

| solvencia\_codigo | VARCHAR(20) | UNIQUE | NULL hasta aprobación |

| confirmado\_en | DATETIME | NULL | NULL hasta confirmación |

| creado\_en | DATETIME | NOT NULL | |

\### 4.6 `debe_haber`

| Campo | Tipo | Restricción | Notas |

| :--- | :--- | :--- | :--- |

| id | INT | PK, NOT NULL, AUTO\_INCREMENT | |

| periodo | VARCHAR(7) | UNIQUE, NOT NULL | YYYY-MM. Un archivo por período |

| archivo\_url | VARCHAR(255) | NOT NULL | |

| tipo | ENUM('imagen','pdf') | NOT NULL | Lo determina el sistema, no el usuario |

| subido\_por | INT | FK → [usuarios.id](http://usuarios.id), NOT NULL | |

| subido\_en | DATETIME | NOT NULL | |

\### 4.7 `notificaciones`

| Campo | Tipo | Restricción | Notas |

| :--- | :--- | :--- | :--- |

| id | INT | PK, NOT NULL, AUTO\_INCREMENT | |

| usuario\_id | INT | FK → [usuarios.id](http://usuarios.id), NOT NULL | |

| tipo | VARCHAR(50) | NOT NULL | Ver catálogo abajo |

| mensaje | VARCHAR(255) | NOT NULL | |

| leida | TINYINT(1) | NOT NULL, DEFAULT 0 | |

| creado\_en | DATETIME | NOT NULL | |

\*\*Catálogo de `tipo`:\*\* `pago_pendiente`, `pago_confirmado`, `pago_rechazado`, `solvencia_generada`, `recaudacion_nueva`, `meses_adeudados`, `pago_efectivo_asignado`.

\### 4.8 `configuracion`

| Campo | Tipo | Restricción | Notas |

| :--- | :--- | :--- | :--- |

| id | INT | PK, NOT NULL, AUTO\_INCREMENT | |

| clave | VARCHAR(100) | UNIQUE, NOT NULL | ej. `cuota_ordinaria_usd` |

| valor | VARCHAR(255) | NOT NULL | ej. `8.00` |

| descripcion | VARCHAR(255) | NULL | |

| actualizado\_por | INT | FK → [usuarios.id](http://usuarios.id), NULL | |

| actualizado\_en | DATETIME | NOT NULL | |

\*\*Claves iniciales:\*\* `cuota_ordinaria_usd` = `8.00`.

\---

\## 5. Reglas de integridad

\### 5.1 Restricciones UNIQUE

\- `viviendas.codigo` — formato simple: R10, R11, etc. UNIQUE.

\- `usuarios.username`, `usuarios.cedula`, [`usuarios.email`](http://usuarios.email) — cada uno UNIQUE (nullable).

\- `pagos.solvencia_codigo` — formato EB-{YYYY}-{id del pago con 6 dígitos} (ej. EB-2026-000123). UNIQUE (nullable hasta aprobación).

\- `debe_haber.periodo` UNIQUE.

\- `configuracion.clave` UNIQUE.

\- `accesos_vivienda(usuario_id, vivienda_id)` UNIQUE compuesto.

\- \*\*`pagos` NO tiene `UNIQUE(banco, referencia)`\*\*: la referencia son 4 dígitos, con colisión probable. La validación de duplicados se hace en aplicación (advertencia al usuario si coincide `banco + referencia + vivienda_id + periodo`).

\### 5.2 Reglas de negocio sobre los datos (validadas en aplicación)

\*\*Pagos:\*\*

\- No puede existir más de un pago con `estado = 'aprobado'` para el mismo `(vivienda_id, periodo)` cuando `tipo = 'ordinario'`. Extraordinarios no tienen esta restricción.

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

\*\*Accesos:\*\*

\- `UNIQUE(usuario_id, vivienda_id)` garantiza un solo acceso por usuario por vivienda.

\- Al crear una vivienda, se crea automáticamente el acceso `tipo = 'titular'` para `propietario_id`.

\- Revocación: `accesos_vivienda.activo = 0`, `revocado_en = NOW()`, `usuarios.activo = 0`. Efecto inmediato.

\*\*Debe-Haber:\*\*

\- Re-subida del mismo período \*\*sobrescribe\*\* registro y archivo (no guarda histórico de versiones).

\*\*Recaudaciones:\*\*

\- `monto_usd > 0`.

\- `fecha_limite` futura al momento de crear.

\### 5.3 Eliminación

\- \*\*PROHIBIDO\*\* `DELETE FROM`. Se desactiva con `activo = 0` / `activa = 0`.

\- Los registros nunca se eliminan físicamente, ni siquiera en correcciones (el pago rechazado queda en historial; la recaudación se cierra, no se borra; el Debe-Haber se sobrescribe, no se borra).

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

\- \*\*Confirmar pago\*\*: actualizar `pagos` (estado, confirmado\_por, confirmado\_en, solvencia\_codigo) + crear `notificacion`.

\- \*\*Rechazar pago\*\*: actualizar `pagos` (estado, motivo\_rechazo) + crear `notificacion`.

\- \*\*Crear acceso de inquilino\*\*: crear `usuario` (rol=usuario, username, password\_hash) + crear `accesos_vivienda` (tipo=inquilino) + crear `notificacion` si aplica.

\- \*\*Crear vivienda\*\*: crear `vivienda` + crear `accesos_vivienda` (tipo=titular).

\- \*\*Revocar acceso\*\*: actualizar `accesos_vivienda` (activo=0, revocado\_en) + actualizar `usuario` (activo=0).

\- \*\*Subir pago\*\*: insertar `pagos` + crear `notificacion`(es) a la Junta.

\- \*\*Crear recaudación\*\*: insertar `recaudacion` + crear `notificacion`(es) a usuarios con acceso activo.

\---

\## 8. `schema.sql` — referencia de creación

Al generar `schema.sql`:

\- Motor \*\*InnoDB\*\* en todas las tablas.

\- Charset `utf8mb4`, collation `utf8mb4_unicode_ci`.

\- Orden de creación: `usuarios` → `viviendas` → `recaudaciones` → `pagos` → `debe_haber` → `notificaciones` → `configuracion` → `accesos_vivienda` (por las FKs).

\- FKs con `ON DELETE RESTRICT ON UPDATE CASCADE` (no se permite borrar padre con hijos).

\- Índices en FKs para acelerar JOINs (`idx_vivienda_id`, `idx_usuario_id`, etc.).

\- `pagos` tiene 5 FKs a `usuarios` (creado\_por, confirmado\_por, recibido\_por) y 2 a otras (vivienda\_id, recaudacion\_id). Cada una con nombre de constraint distinto (`fk_pagos_vivienda`, `fk_pagos_creado_por`, etc.).

\- `accesos_vivienda` tiene 3 FKs a `usuarios` (usuario\_id, creado\_por) y 1 a `viviendas` (vivienda\_id).

\---

\## 9. Pendientes \[POR DEFINIR\]

\- `usuarios.debe_cambiar_password` — mecanismo de primer login y cambio forzado de contraseña (deferido).

\- `password_resets` — tabla para token de activación (deferido; provisional: no).

\- Si `configuracion` se incluye en el modelo o se resuelve de otra forma (recomendación: sí incluirla).

\- Tamaño de página de paginación (afecta a `LIMIT`/`OFFSET` en consultas).

\- Comportamiento exacto al desactivar `notificaciones_activas = 0`: ¿dejar de generar o generar pero no mostrar?

\---

\*\*Fin de docs/[DATABASE.md](http://DATABASE.md)\*\*