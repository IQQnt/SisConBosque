# Checklist Phase 4 — Verificación pre-merge


| Campo              | Detalle        |
| :------------------ | :-------------- |
| **Fecha**          | 2026-12-31     |
| **Verificado por** | Sair           |
| **Rama**           | develop → main |
| **Tag**            | v0.5-phase4    |


## Método

Navegador + DevTools + DBeaver. Server: `php -S 0.0.0.0:8000 -t public` + `sbx port publish 8000:8000`.


| Rol           | Credenciales                                        |
| :------------- | :--------------------------------------------------- |
| **Titular**   | `99999999` / `test@example.com` / `TestPass123!`    |
| **Junta Uno** | `22222222` / `junta1@example.com` / `JuntaPass123!` |
| **Junta Dos** | `33333333` / `junta2@example.com` / `JuntaPass123!` |


> **Nota:** las queries de DBeaver usan `usuario_id` (PK autoincrement, ej. 99999999 → id=2), NO la cédula. JOIN con `usuarios.cedula` para lookup.

## SCs verificados


| #   | SC                                                     | Observado                                                                                                                                                                                                                       | Estado |
| :---: | :------------------------------------------------------ | :------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | :------: |
| 1   | Notificaciones no se mezclan entre usuarios            | 99999999 ve solo las suyas (pago\_confirmado, pago\_rechazado, pago\_confirmado); junta1 ve las suyas (pago\_efectivo\_asignado, pago\_pendiente, pago\_efectivo\_asignado); junta2 las suyas                                   | ✅      |
| 2   | Contador de no leídas visible en navbar                | Badge rojo en navbar; coincide con `COUNT(*) WHERE usuario_id=<id_real> AND leida=0` en DBeaver                                                                                                                                 | ✅      |
| 3   | Marcar como leída funciona y actualiza contador        | Botón "Marcar como leída" visible solo en notifs `leida=0` → POST → flash + badge baja 1 + DBeaver `leida=1`. Idempotente (repetir POST → flash informativo). No marca ajenas                                                   | ✅      |
| 4   | Notif al confirmar/rechazar llega al usuario que subió | Pago confirmado → `pago_confirmado` al `creado_por`. Pago rechazado → `pago_rechazado` al `creado_por`. Efectivo → solo a `recibido_por` (`pago_efectivo_asignado`); transferencia/pago\_movil → todos junta (`pago_pendiente`) | ✅      |


## Deuda técnica aceptada

- **`navbar.php` con `db_connect()` + repositorios directos (TASK-042, `[SUGERENCIA]`):** view→repository rompe capas. Aceptado porque está centralizado en 1 parcial, es read-only + defensivo (try/catch + error_log). **Trigger de refactor:** segundo partial/helper con DB access directo → base controller o middleware (no helper `nav_data()`).

## Resultado: **PASS** — Phase 4 lista para merge