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

\## Estructura (flujo: Controller → Model → Repository → BD)

\- `/public/` — único dir accesible por web. `index.php` (Front Controller), `archivo.php` (proxy de uploads).

\- `/app/controllers/` — orquesta, valida sesión/rol, redirige (PRG).

\- `/app/models/` — reglas de negocio y cálculos. \*\*SIN SQL.\*\*

\- `/app/repositories/` — TODO el SQL con PDO. \*\*SIN reglas.\*\*

\- `/app/views/` — presentación. \*\*SIN lógica.\*\*

\- `/app/helpers/` — `auth.php`, `rol.php`, `acceso.php`, `tasa.php`, `csrf.php`, `flash.php`.

\- `/app/config/` — `db.php`, `autoload.php`.

\- `/sql/` — `schema.sql`, `seed_inicial.sql`.

\- `/storage/` — comprobantes, debe_haber, logs. \*\*NO accesible por web.\*\*

\## Invariantes (NUNCA romper)

\*\*Datos y SQL\*\*

\- NUNCA concatenar variables en SQL. Siempre PDO con parámetros vinculados (incluye ORDER BY/LIMIT con lista blanca).

\- NUNCA SQL fuera de `/app/repositories/`.

\- NUNCA `DELETE FROM`. Desactivar con `activo=0` / `activa=0`.

\- NUNCA reglas de negocio en vistas o controladores. Viven en models.

\*\*Seguridad y autenticación\*\*

\- NUNCA autorizar acceso a vivienda por `viviendas.propietario_id`. SIEMPRE `accesos_vivienda.activo=1` para usuario en sesión.

\- NUNCA auto-registro público. Solo admin/junta/equipo crean usuarios.

\- NUNCA contraseñas en texto plano. `password_hash()` siempre.

\- NUNCA `echo`/`print` de datos de usuario sin `htmlspecialchars()`.

\- NUNCA uploads con nombre original. Nombres aleatorios + validar MIME/ext/tamaño (≤5 MB) en `/storage/` + proxy PHP (`public/archivo.php`).

\- NUNCA exponer errores PHP/PDO al usuario. Log a `/storage/logs/error.log` + mensaje genérico.

\- SIEMPRE `auth.php` + `rol.php` al inicio de cada controlador. `session_regenerate_id(true)` tras login.

\- SIEMPRE CSRF token en POST (`csrf_verify()`).

\*\*Flujo de pago y accesos\*\*

\- NUNCA confirmar pago en efectivo si `pagos.recibido_por` ≠ usuario en sesión.

\- NUNCA que pago `aprobado` vuelva a `pendiente`/`rechazado`.

\- NUNCA editar pago rechazado; usuario sube nuevo comprobante.

\- NUNCA que inquilino cree/revogue accesos (solo `tipo='titular'` o admin).

\- NUNCA mostrar credenciales de inquilino más de una vez.

\- NUNCA capturar nombre/cédula/email/teléfono del inquilino al crear acceso.

\- SIEMPRE transacción (BEGIN/COMMIT/ROLLBACK) en: confirmar pago, crear acceso, crear vivienda.

\- NUNCA renderizar vista tras POST. Siempre PRG con flash message.

\- NUNCA eliminar `notificaciones` ni `configuracion`.

\## Convenciones

Variables `snake_case` · métodos `camelCase` · clases `PascalCase` · constantes `UPPER_SNAKE_CASE`. Tablas plural `snake_case`. PK `id` INT AUTO_INCREMENT. FK `<entidad_singular>_id`. Booleanos `TINYINT(1)` (\*\*NUNCA ENUM\*\*). ENUM solo para: `usuarios.rol`, `accesos_vivienda.tipo`, `pagos.tipo/metodo/estado`, `recaudaciones.estado`, `debe_haber.tipo`.

\## Roles (detalle en `docs/[ARCHITECTURE.md](http://ARCHITECTURE.md)`)

\- `admin`: usuarios, configuración, cuota ordinaria, accesos como respaldo. NO confirma pagos.

\- `junta`: confirma/rechaza pagos, crea recaudaciones, sube Debe-Haber. Múltiples usuarios.

\- `usuario`: propietario o inquilino unificados. Sube comprobantes, consulta, descarga solvencias.

\## Referencias (cargar solo lo que la tarea requiera)

\- Modelo de datos, diccionario, reglas de integridad → \*\*`docs/[DATABASE.md](http://DATABASE.md)`\*\*

\- Decisiones arquitectónicas, flujos, DA-01 a DA-11 → \*\*`docs/[ARCHITECTURE.md](http://ARCHITECTURE.md)`\*\*

\- Plan de construcción por fases → \*\*[`ROADMAP.md`](http://ROADMAP.md)\*\*

\## Alcance MVP

\*\*SÍ\*\*: auth (3 roles), viviendas + accesos, subida de comprobantes, confirmar/rechazar pagos, solvencia HTML imprimible, Debe-Haber mensual, recaudaciones extraordinarias, notificaciones persistidas, setup inicial, carga masiva de viviendas.

\*\*NO\*\*: auto-registro, recuperación de contraseña por autoservicio (admin regenera), framework PHP, Composer, JWT, PDF server-side, email automático (por definir), tabla de auditoría separada, tablas `egresos`/`recaudacion_pagos`/`invitaciones`/`residentes_vivienda`.

\## Pendientes POR DEFINIR (no inventar)

\- Hosting concreto y mecanismo de email (deferido).

\- Patrón de primer login (provisional: contraseña temporal visible + forzar cambio).

\- Formato exacto de `solvencia_codigo` (provisional `EB-YYYY-NNNNNN`) y de códigos de vivienda — pendiente con la junta.

\- Comportamiento al desactivar notificaciones.

\- Tabla `password_resets` (provisional: no).

\- Tamaño de página de paginación.

\- Mecanismo de primer login y cambio de contraseña (creación masiva de usuarios)

\- Nombre exacto de `configuracion.cuota_ordinaria_usd`.