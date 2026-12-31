# Checklist Phase 3 — Verificación pre-merge


| Campo              | Detalle        |
| :------------------ | :-------------- |
| **Fecha**          | 2026-12-31     |
| **Verificado por** | Sair           |
| **Rama**           | develop → main |
| **Tag**            | v0.4-phase3    |


## Método

Navegador + DevTools + DBeaver. Server: `php -S 0.0.0.0:8000 -t public` + `sbx port publish 8000:8000`.


| Rol         | Credenciales                                              |
| :----------- | :--------------------------------------------------------- |
| **Titular** | `99999999` / `TestPass123!` (viviendas TEST001 + TEST002) |
| **Admin**   | `11111111` / `admin@example.com` / `AdminPass123!`        |


## SCs verificados


| #   | SC                                                                    | Observado                                                                                                          | Estado      |
| :---: | :--------------------------------------------------------------------- | :------------------------------------------------------------------------------------------------------------------ | :-----------: |
| 1   | Usuario ve 12 meses con estado correcto                               | Login 99999999 → `?c=Solvencia&a=estadoCuenta` → grid de 12 meses con badges (pagado/pendiente/adeudado/no aplica) | ✅           |
| 2   | Clic en mes pagado → solvencia                                        | Link "Ver solvencia" solo en meses `pagado` → `?c=Solvencia&a=ver&pago_id=X` muestra la solvencia                  | ✅           |
| 3   | Selector de vivienda si >1                                            | 99999999 tiene TEST001 + TEST002 → selector visible en estado\_cuenta                                              | ✅           |
| 4   | Sin acceso a vivienda solicitada → 403                                | `?c=Solvencia&a=estadoCuenta&vivienda_id=X` con X no accesible → 403                                               | ✅           |
| 5   | Meses anteriores al inicio de cobro → "no aplica" (gris)              | Calculado en PHP con DateTime UTC→America/Caracas; badge gris, no adeudado                                         | ✅           |
| 6   | Admin/junta titular consulta estado de cuenta                         | Diferido a TASK-046 (Phase 5) — link "Mi vivienda" en dashboards admin/junta                                       | ⏸️ diferido |
| 7   | Fechas: `fecha_pago` DATE sin timezone; DATETIME con `format_fecha()` | `fecha_pago` mostrada tal cual (15/01/2026); `creado_en`/etc. convertidas con `format_fecha_corta()`               | ✅           |


## Observaciones UX (defer, no bloqueantes)

- **Botón "Estado de cuenta" solo visible si `$_SESSION['vivienda_actual']` está seteado.** En el primer login con >1 vivienda, el dashboard muestra selector pero no auto-selecciona → botón no aparece hasta que se visita `?c=Solvencia&a=estadoCuenta` (que auto-selecciona) o se elige vivienda. Comportamiento correcto según TASK-022/036/038 pero UX confusa. Defer — si se reporta confusión, mini-fix: mover el botón fuera del `if ($vivienda_actual)`.

## Resultado: **PASS** — Phase 3 lista para merge