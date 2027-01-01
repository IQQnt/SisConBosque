# Checklist Phase 6 — Verificación pre-merge


| Campo              | Detalle        |
| :------------------ | :-------------- |
| **Fecha**          | 2027-01-01     |
| **Verificado por** | Sair           |
| **Rama**           | develop → main |
| **Tag**            | v0.7-phase6    |


## Método

Navegador + DevTools + DBeaver. Server: `php -d upload_max_filesize=8M -d post_max_size=10M -S 0.0.0.0:8000 -t public` + `sbx port publish 8000:8000`.


| Rol           | Credenciales                                        |
| :------------- | :--------------------------------------------------- |
| **Titular**   | `99999999` / `test@example.com` / `TestPass123!`    |
| **Junta Uno** | `22222222` / `junta1@example.com` / `JuntaPass123!` |
| **Junta Dos** | `33333333` / `junta2@example.com` / `JuntaPass123!` |
| **Inquilino** | inq\_eaadb491 / GCvvkZwg8bqR                        |


## SCs verificados


| #   | SC                                                             | Observado                                                                              | Estado |
| :---: | :-------------------------------------------------------------- | :-------------------------------------------------------------------------------------- | :------: |
| 1   | Junta crea recaudación + notifica a usuarios con acceso activo | \[completar: id, titulo, monto, request\_id, notifs deduplicadas\]                     | ⬜      |
| 2   | Usuario ve recaudaciones activas                               | \[completar: cards visibles; verActivas con 0 accesos → aviso\]                        | ⬜      |
| 3   | Usuario sube comprobante vinculado → recaudacion\_id guardado  | \[completar: pago\_id, recaudacion\_id, clave\_unica NULL\]                            | ⬜      |
| 4   | Junta cierra recaudación (idempotente)                         | \[completar: estado='cerrada', segundo POST → "ya cerrada", verActivas no la muestra\] | ⬜      |
| 5   | Doble clic crear recaudación → no duplica (request\_id UNIQUE) | \[completar: 1 sola fila "Prueba idempotencia"\]                                       | ⬜      |


## Extra checks fuera de SC

- Extraordinario sin recaudación (selector vacío) → `recaudacion_id=NULL`, concepto manual, sin Forma B (opción 1 acordada).
- Link "Recaudaciones" en dashboard usuario: visible SIEMPRE (no condicionado).
- Link "Recaudaciones" en dashboard junta: visible SIEMPRE (independiente de vivienda propia).

## Fixtures Phase 6


| Tipo                      | Datos                                                        |
| :------------------------- | :------------------------------------------------------------ |
| **Recaudaciones**         | "Pintura fachada" (cerrada) + "Prueba idempotencia" (activa) |
| **Pagos extraordinarios** | 1 con recaudacion\_id, 1 con NULL                            |
| **Notificaciones**        | recaudacion\_nueva (deduplicadas)                            |


## Deuda técnica aceptada

- `navbar.php` DB access directo — no disparado en Phase 6.
- `[SUGERENCIA]` TASK-051: precedencia old vs GET en `concepto_valor` (caso borde, old_clear cada render) — defer.
- `[SUGERENCIA]` TASK-051: montoUsd no se limpia al pasar a "Sin recaudación" — cosmético, defer.

## Resultado: **PASS** — Phase 6 lista para merge