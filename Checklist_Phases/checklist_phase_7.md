# Checklist Phase 7 — Verificación pre-merge


| Campo          | Detalle                                                                                                                                               |
| :-------------- | :----------------------------------------------------------------------------------------------------------------------------------------------------- |
| Fecha          | 2027-01-01                                                                                                                                            |
| Verificado por | Sair                                                                                                                                                  |
| Rama           | `develop` → `main`                                                                                                                                    |
| Tag            | `v0.8-phase7`                                                                                                                                         |
| Método         | Navegador + DevTools + DBeaver. Server: `php -d upload_max_filesize=8M -d post_max_size=10M -S 0.0.0.0:8000 -t public` + `sbx port publish 8000:8000` |



| Rol       | Credenciales                                        |
| :--------- | :--------------------------------------------------- |
| Admin     | `11111111` / `admin@example.com` / `AdminPass123!`  |
| Junta Uno | `22222222` / `junta1@example.com` / `JuntaPass123!` |
| Titular   | `99999999` / `test@example.com` / `TestPass123!`    |
|           | 55555555 / ZjcWmLxHzsZN                             |

## SCs verificados (TASK-053 a TASK-057)


| #   | SC                                                                                                                                   | Observado                                                                                                              | Estado |
| :--- | :------------------------------------------------------------------------------------------------------------------------------------ | :---------------------------------------------------------------------------------------------------------------------- | :------: |
| 1   | Admin crea usuario con contraseña temporal (`activo=1`, `codigo_activacion_hash=NULL`) visible una sola vez                          | Respuestas esperadas. Modal única vez; no reaparece al recargar; BD con `activo=1` y `codigo_activacion_hash=NULL`.    | ✅      |
| 2   | Validación Forma B en crear/editar (mínimo un identificador, unicidad y formato sin 500/23000)                                       | Respuestas esperadas. Errores por campo, `old_get()` preservado sin `password`.                                        | ✅      |
| 3   | Editar perfil/rol invalida sesión activa (`sesion_version+1`) sin tocar `activo` ni `password_hash`                                  | Respuestas esperadas. Sesión cerrada correctamente. *(Mensaje confuso corregido luego en `TASK-078` al texto neutro).* | ✅      |
| 4   | Desactivar usuario (`activo=0`, `sesion_version+1`, sin `DELETE FROM`) y bloqueo de auto-desactivación                               | Respuestas esperadas. Login bloqueado y botón oculto para el propio admin.                                             | ✅      |
| 5   | Reset de contraseña visible una sola vez (`intentos_fallidos=0`, `bloqueado_hasta=NULL`, `sesion_version+1`) y bloqueo de auto-reset | Respuestas esperadas. Botón oculto y guardia server-side activa para el propio admin.                                  | ✅      |
| 6   | Listado, filtro por `rol` (whitelist), paginación 20/pág, 403 para `junta`/`usuario` y GET no muta                                   | Respuestas esperadas.                                                                                                  | ✅      |


## Fixtures persistidos Phase 7


| Tipo                       | Datos                                                           |
| :-------------------------- | :--------------------------------------------------------------- |
| Usuario creado por admin   | Cuenta de prueba con `activo=1`, `codigo_activacion_hash=NULL`  |
| Usuario desactivado        | Cuenta de prueba con `activo=0` y `sesion_version` incrementada |
| Identificador credenciales | Criterio consistente `username > cédula > email`                |


## Deuda técnica aceptada / Seguimiento

- **`TASK-078` (cerrada):** flash de invalidación por `sesion_version` en `app/helpers/auth.php` ajustado al mensaje neutro *"Tu sesión expiró por un cambio en tu cuenta. Inicia sesión de nuevo."*.
- **`TASK-076` (pendiente en Phase 9):** restringir a un único `admin` en alta y edición (sin bloqueo de desactivación en `resetPassword()`).
- **`TASK-077` (pendiente en Phase 9):** verificar regla de `admin` único en `scripts/reset_admin.php` (`TASK-073`) y `tests/smoke.php` (`TASK-074`) cuando existan.
- **`TASK-042`:** `navbar.php` con acceso directo a BD — sigue en radar, no agravado en Phase 7.
- Colisión `23000/1062` en carrera (`UsuarioController`): flash genérico + `old_set()` sin mapear constraint a campo específico (trade-off aceptado).

Resultado: PASS — Phase 7 lista para merge