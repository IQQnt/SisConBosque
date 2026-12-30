\# Checklist Phase 1 — Verificación pre-merge

| Campo | Detalle |

| :--- | :--- |

| **Fecha** | 2026-12-30 |

| **Verificado por** | Sair |

| **Rama** | develop → main |

| **Tag** | v0.2-phase1 |

\## Método

Navegador + DevTools (F12 → Network) + DBeaver. Server: `php -S 0.0.0.0:8000 -t public` + `sbx port publish 8000:8000`.

| Rol | Credenciales |

| :--- | :--- |

| **Admin** | `11111111` / [`admin@example.com`](mailto:admin@example.com) / `AdminPass123!` |

| **Titular** | `99999999` / [`test@example.com`](mailto:test@example.com) / `TestPass123!` (viviendas TEST001 + TEST002) |

| **Inquilino** | username/password generados en Bloque 2 (guardar) |

\## SCs verificados

| SC | Qué se verificó | Resultado observado | Estado |

| :--- | :--- | :--- | :---: |

| 1 | Admin crea vivienda → acceso titular automático | [tu observación real: código TEST002, propietario_id=2, accesos_vivienda tipo='titular' activo=1] | ✅ |

| 2 | Titular crea acceso inquilino → credenciales UNA SOLA VEZ | [tu observación: username=..., modal aparece, F5 → desaparece, DBeaver confirma usuario+acceso con request_id UUID] | ✅ |

| 3 | Titular revoca acceso → inquilino pierde acceso inmediato | [tu observación: accesos_vivienda.activo=0, revocado_en NOT NULL, usuarios.activo=0, inquilino con sesión abierta recibe 403 al operar] | ✅ |

| 4 | Usuario con >1 vivienda ve selector; con 1 ve directo | [tu observación: titular ve selector TEST001+TEST002; inquilino ve TEST001 directo] | ✅ |

| 5 | Inquilino solo ve su vivienda asignada | [tu observación: login inquilino → solo TEST001, no TEST002] | ✅ |

| 6 | Doble clic crear acceso → request_id UNIQUE idempotente | [tu observación: 2do POST mismo request_id → "ya fue procesado", sin credenciales re-mostradas, solo 1 inquilino en DBeaver] | ✅ |

\## Fixtures persistentes

| Tipo | Datos |

| :--- | :--- |

| **Admin** | `11111111` / [`admin@example.com`](mailto:admin@example.com) |

| **Titular** | `99999999` / [`test@example.com`](mailto:test@example.com) (TEST001 + TEST002) |

| **Inquilino** | `username=...` / `password=...` (creado en Bloque 2, revocado en Bloque 5) |

| **Viviendas** | TEST001 (id=1), TEST002 (id=?) |

| **Migración** | `001_initial.sql` |

&gt; **Nota TASK-065 (deploy):** BD del sandbox queda con fixtures. Producción arranca con BD fresca.

\## Resultado: **PASS** — Phase 1 lista para merge