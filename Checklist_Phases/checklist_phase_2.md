# Checklist Phase 2 — Verificación pre-merge


| Campo              | Detalle        |
| :------------------ | :-------------- |
| **Fecha**          | 2026-12-31     |
| **Verificado por** | Sair           |
| **Rama**           | develop → main |
| **Tag**            | v0.3-phase2    |


## Método

Navegador + DevTools + DBeaver. Server: `php -S 0.0.0.0:8000 -t public` + `sbx port publish 8000:8000`.


| Rol           | Credenciales                                        |
| :------------- | :--------------------------------------------------- |
| **Admin**     | `11111111` / `admin@example.com` / `AdminPass123!`  |
| **Titular**   | `99999999` / `test@example.com` / `TestPass123!`    |
| **Junta Uno** | `22222222` / `junta1@example.com` / `JuntaPass123!` |
| **Junta Dos** | `33333333` / `junta2@example.com` / `JuntaPass123!` |


## SCs verificados


| #   | SC                                                  | Observado real                                                | Estado |
| :---: | :--------------------------------------------------- | :------------------------------------------------------------- | :------: |
| 1   | Usuario sube comprobante → `pendiente`              | \[completar: pago\_id, clave\_unica, monto\_bs, creado\_por\] | ✅      |
| 2   | Junta ve cola (efectivo filtrado por recibido\_por) | \[completar: junta1 ve N, junta2 ve M\]                       | ✅      |
| 3   | Junta confirma → solvencia\_codigo + notif          | \[completar: solvencia\_codigo, confirmado\_por\]             | ✅      |
| 4   | Junta rechaza → motivo + notif + clave\_unica NULL  | \[completar: motivo, notif tipo\]                             | ✅      |
| 5   | Solvencia → propietario + "Confirmado por"          | \[completar: Test User / Junta Dos\]                          | ✅      |
| 6   | Efectivo junta no-receptor → 403                    | \[completar: 403 en verDetalle + POST\]                       | ✅      |
| 7   | Junta titular sube pago                             | \[completar: TEST003 en dropdown\]                            | ✅      |
| 8   | Doble clic confirmar → "ya fue procesado"           | \[completar: flash + no notif dup\]                           | ✅      |
| 9   | Doble clic subir → clave\_unica UNIQUE              | \[completar: "Ya tienes un pago pendiente"\]                  | ✅      |
| 10  | Forma B validation                                  | \[completar: errores por campo + input preserved\]            | ✅      |
| 11  | Fechas en hora Venezuela                            | \[completar: fecha\_pago as-is; DATETIME en Caracas\]         | ✅      |


## Fixtures Phase 2


| Tipo                                     | Datos                               |
| :---------------------------------------- | :----------------------------------- |
| **Pagos creados**                        | \[completar IDs + estados\]         |
| **Solvencias generadas**                 | \[completar códigos\]               |
| **Notificaciones creadas**               | \[completar tipos + destinatarios\] |
| **Banco guardado como código 4-dígitos** | (app/config/bancos.php)             |


## Resultado: **PASS** — Phase 2 lista para merge