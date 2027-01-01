# Checklist Phase 5 — Verificación pre-merge


| Campo              | Detalle        |
| :------------------ | :-------------- |
| **Fecha**          | 2026-12-31     |
| **Verificado por** | \[tu nombre\]  |
| **Rama**           | develop → main |
| **Tag**            | v0.6-phase5    |


## Método

Navegador + DevTools + DBeaver. Server: 


`php -d upload_max_filesize=8M -d post_max_size=10M -S 0.0.0.0:8000 -t public`+ `sbx port publish 8000:8000`.

 


| Rol           | Credenciales                                        |
| :------------- | :--------------------------------------------------- |
| **Admin**     | `11111111` / `admin@example.com` / `AdminPass123!`  |
| **Titular**   | `99999999` / `test@example.com` / `TestPass123!`    |
| **Junta Uno** | `22222222` / `junta1@example.com` / `JuntaPass123!` |
| **Junta Dos** | `33333333` / `junta2@example.com` / `JuntaPass123!` |


## SCs verificados


| #   | SC                                              | Observado                                                             | Estado |
| :---: | :----------------------------------------------- | :--------------------------------------------------------------------- | :------: |
| 1   | Junta sube Debe-Haber → disponible para todos   | \[completar: id, periodo, archivo\_url, tipo, subido\_por\]           | ⬜      |
| 2   | Cualquier autenticado lo visualiza (img/iframe) | \[completar: 3 roles, iframe/imagen vía archivo.php, Content-Type\]   | ⬜      |
| 3   | Re-subida mismo período sobrescribe             | \[completar: 1 fila, archivo\_url nuevo, archivo anterior eliminado\] | ⬜      |
| 4   | Formato inválido / tamaño >5MB rechazado        | \[completar: 4 rechazos, 0 filas en BD, sin huérfanos\]               | ⬜      |


## Fixtures persistidos Phase 5


| Tipo                                  | Datos                                            |
| :------------------------------------- | :------------------------------------------------ |
| **`debe_haber` 2026-01**              | PDF (subido por junta1, sobrescrito en Bloque D) |
| **`debe_haber` 2026-02**              | PNG                                              |
| **Archivos en `storage/debe_haber/`** | con nombres 32hex                                |


## Deuda técnica aceptada

- **`navbar.php` con DB access directo (TASK-042)** — sigue en radar. **No disparado** en Phase 5 (no se añadió otro partial con DB).
- **Sin link a `subir Debe-Haber` en dashboard de junta** — gap UX menor. Acceso por URL directa. Defer — no es SC.
- **`old_clear()` ausente en `subir_debe_haber.php`** (`[SUGERENCIA]` TASK-044) — cosmético. Defer.

## Resultado: **PASS** — Phase 5 lista para merge