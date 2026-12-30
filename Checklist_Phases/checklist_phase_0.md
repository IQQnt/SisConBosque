\# Checklist Phase 0 — Verificación pre-merge

| Campo | Detalle |

| :--- | :--- |

| **Fecha** | 2026-12-29 |

| **Verificado por** | Sair |

| **Rama verificada** | develop (commit 654a87c5) |

\## Método

\- **Navegador + DevTools** (F12 → Network) para SCs HTTP.

\- **DBeaver** conectado a localhost:3306/elbosque para verificar estado BD.

\- **php -S 0.0.0.0:8000 -t public** en sandbox + sbx port publish para acceder desde el host.

\## SCs verificados

| # | SC | Método | Resultado |

| :---: | :--- | :--- | :---: |

| 2 | Login email + redirect por rol | Navegador ([admin@example.com](mailto:admin@example.com) → admin dashboard; [test@example.com](mailto:test@example.com) → usuario dashboard) | ✅ PASS |

| 3 | Logout destruye sesión | Navegador (POST logout → 302 login; Dashboard post-logout → 302) | ✅ PASS |

| 4 | .htaccess 403 | Inspección estática (grep: Require all denied=1, X-Frame-Options=1, RewriteRule=2). Verificación real diferida a TASK-065 (Apache) | ✅ PASS (estático) |

| 5 | php -l todos los archivos | TASK-001 a 072 + auditor | ✅ PASS |

| 6 | Activación completa | TASK-071 (docs/test/TEST_TASK_071.md, PASS) | ✅ PASS |

| 7 | Mensajes diferenciados activo=0 | Navegador + DBeaver (UPDATE activo=0 → "Cuenta desactivada") | ✅ PASS |

| 8 | Lockout 5 intentos / 15 min | Navegador + DBeaver (5 fallos → bloqueado_hasta NOT NULL; 6to → "Cuenta bloqueada temporalmente") | ✅ PASS |

| 9 | Sesión expirada + redirect_after_login | Navegador (GET sin sesión → 302 + flash; login → Dashboard) | ✅ PASS |

| 10 | Vistas de error 404 | Navegador (?c=RutaX&a=x → 404 renderizado, sin stack trace) | ✅ PASS |

| 11 | Whitelist | Navegador (?c=UsuarioRepository&a=listar → 404) | ✅ PASS |

| 12 | Migraciones | TASK-072 + DBeaver (9 tablas + migraciones_aplicadas=1) | ✅ PASS |

| 13 | sesion_version | Navegador + DBeaver (login OK → UPDATE +1 → siguiente request 302 + flash) | ✅ PASS |

| 14 | Método HTTP 405 | Navegador (?c=Pago&a=confirmar GET → 405) | ✅ PASS |

\## Fixtures persistentes (BD actual)

| Tipo | Datos |

| :--- | :--- |

| **Admin** | 11111111 / [admin@example.com](mailto:admin@example.com) / AdminPass123! |

| **Usuario** | 99999999 / [test@example.com](mailto:test@example.com) / TestPass123! |

| **Vivienda** | TEST001 (propietario usuario 99999999) |

| **Acceso titular activo** | usuario 99999999 → vivienda TEST001 |

| **Configuración** | id=1, cuota_ordinaria_usd=8.00, actualizado_por=1 |

| **Migración** | 001_initial.sql (1 fila en migraciones_aplicadas) |

\## Resultado: **PASS**

Phase 0 (18/18 tasks) lista para merge a main.