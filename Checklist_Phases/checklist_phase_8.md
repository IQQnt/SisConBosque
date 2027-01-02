# Checklist Phase 8 — Verificación pre-merge


| Campo          | Detalle                                                                                                                                               |
| :-------------- | :----------------------------------------------------------------------------------------------------------------------------------------------------- |
| Fecha          | 2027-01-01                                                                                                                                            |
| Verificado por | Sair                                                                                                                                                  |
| Rama           | `develop` → `main`                                                                                                                                    |
| Tag            | `v0.9-phase8`                                                                                                                                         |
| Método         | Navegador + DevTools + DBeaver. Server: `php -d upload_max_filesize=8M -d post_max_size=10M -S 0.0.0.0:8000 -t public` + `sbx port publish 8000:8000` |



| Rol       | Credenciales                                        |
| :--------- | :--------------------------------------------------- |
| Admin     | `11111111` / `admin@example.com` / `AdminPass123!`  |
| Junta Uno | `22222222` / `junta1@example.com` / `JuntaPass123!` |
| Titular   | `99999999` / `test@example.com` / `TestPass123!`    |

## SCs verificados (TASK-058 a TASK-060)


| #   | SC                                                       | Observado                                                                                                                                 | Estado |
| :--- | :-------------------------------------------------------- | :----------------------------------------------------------------------------------------------------------------------------------------- | :------: |
| 1   | Admin actualiza `cuota_ordinaria_usd` (`TASK-058`/`059`) | Respuestas esperadas. PRG OK; en BD `configuracion` (`id=1`) actualiza `cuota_ordinaria_usd`, `actualizado_por` y `actualizado_en` (UTC). | ✅      |
| 2   | Validación Forma B (vacío, `0`, negativo, no numérico)   | Respuestas esperadas. Error en campo, `old_get()` preservado y BD intacta.                                                                | ✅      |
| 3   | Permisos (`junta`/`usuario` reciben `403`)               | Respuestas esperadas.                                                                                                                     | ✅      |
| 4   | Uso dinámico en comprobante ordinario (`TASK-060`)       | Respuestas esperadas. Formulario precarga `data-cuota` y rechaza monto anterior server-side.                                              | ✅      |


Resultado: PASS — Phase 8 lista para merge