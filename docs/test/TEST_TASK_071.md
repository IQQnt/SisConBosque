# TEST TASK-071 — Flujo de activación end-to-end

**Resultado:** PASS

## Entorno

- Fecha: 2026-12-29
- PHP: 8.4.29 (CLI + servidor embebido `php -S 127.0.0.1:8000 -t public`)
- BD: MariaDB en `host.docker.internal:3306`, base `elbosque`
- Cliente HTTP: `curl` con cookie jar y token CSRF por formulario
- Script de carga: `scripts/carga_masiva.php`

## Prerrequisitos

### P1. BD migrada
`SHOW TABLES` devolvió 9 tablas:
`accesos_vivienda`, `configuracion`, `debe_haber`, `migraciones_aplicadas`, `notificaciones`, `pagos`, `recaudaciones`, `usuarios`, `viviendas`.

`SELECT COUNT(*) FROM migraciones_aplicadas` → `1`.

### P2. Administrador inicial
Al inicio `SELECT COUNT(*) FROM usuarios WHERE rol='admin'` → `0`.
Se ejecutó el setup web en `?c=Setup&a=index` y se creó el admin inicial:

- Cédula: `11111111`
- Email: `admin@example.com`
- Nombre: `Administrador`
- Contraseña: `AdminPass123!`
- Rol: `admin`, activo=1

También se creó la fila única de `configuracion` (`id=1`, `cuota_ordinaria_usd=8.00`, `actualizado_por=1`).

### P3. Script de carga masiva
`scripts/carga_masiva.php` existe y es ejecutable por CLI.

## CSV de entrada

`/tmp/test_activacion.csv`:

```csv
codigo_vivienda,cedula_propietario,nombre_propietario,email_propietario
TEST001,99999999,Test User,test@example.com
```

## Carga masiva

Comando:

```bash
php scripts/carga_masiva.php /tmp/test_activacion.csv /tmp/codigos_activacion_test071.csv
```

Salida (incluye avisos `Deprecated` no fatales de PHP 8.4 sobre `fgetcsv`/`fputcsv` sin parámetro `$escape`):

```text
Carga masiva completada: 1 fila(s) insertada(s).
CSV de códigos de activación generado en: /tmp/codigos_activacion_test071.csv
```

CSV de códigos:

```csv
cedula,codigo_activacion
99999999,D2930758
```

Código de activación usado para la cédula `99999999`: **D2930758**.

## Estado BD tras carga masiva

| Tabla | Datos |
|---|---|
| `usuarios` | `id=2`, `cedula=99999999`, `nombre=Test User`, `email=test@example.com`, `rol=usuario`, `activo=0`, `password_hash IS NULL=1`, `codigo_activacion_hash IS NOT NULL=1` |
| `viviendas` | `id=1`, `codigo=TEST001`, `propietario_id=2`, `activa=1` |
| `accesos_vivienda` | `id=1`, `usuario_id=2`, `vivienda_id=1`, `tipo=titular`, `activo=1` |

## Flujo HTTP

Servidor levantado con `php -S 127.0.0.1:8000 -t public` (PID guardado en `/tmp/php_server_test071.pid`).

| Paso | Petición | Resultado |
|---|---|---|
| a | `GET ?c=Activacion&a=index` | `200 OK`, formulario con `csrf_token` |
| b | `POST ?c=Activacion&a=verificarCodigo` (`identificador=99999999`, `codigo=D2930758`) | `302 Found`, `Location: ?c=Activacion&a=crearPassword` |
| c | `GET ?c=Activacion&a=crearPassword` (misma sesión) | `200 OK`, formulario con `csrf_token` |
| d | `POST ?c=Activacion&a=crearPassword` (`password=TestPass123!`, `confirmar_password=TestPass123!`) | `302 Found`, `Location: ?c=Auth&a=login` |
| f | `GET ?c=Auth&a=login` | `200 OK`, formulario con `csrf_token` |
| g | `POST ?c=Auth&a=login` (`identifier=99999999`, `password=TestPass123!`) | `302 Found`, `Location: ?c=Dashboard&a=index` |
| h | `GET ?c=Dashboard&a=index` (con sesión) | `200 OK`, contiene `Test User` (`Bienvenido, Test User`) |

## Estado BD tras activación (paso e)

| Campo | Valor |
|---|---|
| `activo` | `1` |
| `password_hash IS NOT NULL` | `1` |
| `LENGTH(password_hash)` | `60` |
| Prefijo hash | `$2y$` (bcrypt) |
| `codigo_activacion_hash IS NULL` | `1` |

## Resultado final

**PASS** — Todos los pasos del flujo de activación, login y dashboard se completaron con los estados de BD esperados.

El servidor embebido se detuvo con `kill $PID`.

## Fixtures persistidos

- Usuario admin: `id=1`, cédula `11111111`, email `admin@example.com`, rol `admin`.
- Usuario de prueba: `id=2`, cédula `99999999`, email `test@example.com`, rol `usuario`, activo=1, contraseña `TestPass123!`.
- Vivienda: `id=1`, código `TEST001`, propietario `id=2`.
- Acceso titular activo: `id=1`, usuario `id=2`, vivienda `id=1`.
- Configuración: fila `id=1`.
- Migración aplicada: `001_initial.sql`.
