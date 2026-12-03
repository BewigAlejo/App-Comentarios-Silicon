# Trazabilidad del curso

Este documento inventaria los artefactos verificables disponibles en el repositorio y en el
entorno local. No reconstruye resultados faltantes ni presenta como ejecutado lo que solo fue
especificado.

## Criterios

- **Artefacto verificable:** archivo, commit, rama, worktree o Skill que puede inspeccionarse.
- **Evidencia de ejecución:** registro con comandos, salidas, resultados y conclusiones.
- **Sin evidencia:** no se crea carpeta ni se inventa un registro.
- Las copias publicadas en `docs/evidencias/` son versiones saneadas; los originales se conservan
  intactos y fuera del control de versiones.

## Semanas

| Semana | Objetivo | Artefactos disponibles | Evidencia verificable | Estado real | Ubicación propuesta |
|---|---|---|---|---|---|
| 1 | Proyecto base de la App de Comentarios | Commit `aa9d205`; `README.md`; `api/comments.php`; `sql/schema.sql`; `index.html`; `css/style.css`; `js/app.js` | Commit base del repositorio del docente | Completada | Raíz del repositorio y `sql/` |
| 2–5 | Actividades intermedias del trayecto | No hay artefactos de esas semanas en este repositorio | No disponible | Sin evidencia en este repositorio | No se crea carpeta |
| 6 | Revalidación F-RES-001 / CA-1 | `../Evidencias-Semana-6/FRES001-CA1-evidencia-RUN-20261128_010027.md` | Registro de ejecución HTTP, SQL, GET y verificación visual | Completada; original conservado sin rastrear | `docs/evidencias/semana-06/` (copia saneada) |
| 7 | MCP MySQL y controles de seguridad | `evidencia-semana-7.md` | Registro de conexión, identidad restringida, grants y prueba de escritura rechazada | Completada; original conservado sin rastrear | `docs/evidencias/semana-07/` (copia saneada) |
| 8 | Skill de validación de datos | `.opencode/skills/validacion-datos/SKILL.md` | Skill disponible y utilizable; no hay registro completo de ejecución de la semana | Artefacto disponible; ejecución no documentada | `.opencode/skills/validacion-datos/SKILL.md` (sin cambios) |
| 9 | Preparación multiagente | Commit `a6f6eb5`; ramas `feature/seguridad-validacion` y `feature/respuestas-ui`; worktrees `backend-worker` y `frontend-worker` | Evidencia estructural de Git; no hay pruebas ni ejecuciones registradas en este repositorio | Estructura verificable; pruebas no documentadas | Ramas y worktrees existentes (no se copian) |
| 10 | Memoria y Human in the Loop | `evidencia-semana-10.md`; memorias Engram #1–#3 | Registro de verificación de Engram, memorias y controles | Completada; original conservado sin rastrear | `docs/evidencias/semana-10/` (copia saneada) |
| 11 | Organización integral, calidad y auditorías automáticas de seguridad | `README.md`; `.github/workflows/ci.yml`; pruebas nativas; spec-002; evidencia de Semana 11; PR #1 | Fase 1.1 confirmada por captura del usuario con 2/2 checks en 26 segundos; Fase 2 implementada localmente con SAST, Gitleaks, Dependency Review y cron, todavía sin ejecución remota | En curso: Fase 1.1 publicada; Fase 2 pendiente de revisión humana y ejecución remota | `docs/evidencias/semana-11/`, `.github/workflows/ci.yml`, `tests/`, `spec-002-seguridad/` |
| 12 | Defensa | No hay artefactos de defensa en este repositorio | No disponible | Pendiente | No se crea carpeta |

## Integridad de evidencias

### Originales (sin rastrear)

| Original | SHA256 antes | SHA256 después |
|---|---|---|
| `evidencia-semana-7.md` | `867BB41F6D1C832395080E30ECD6DEA504193F9B131E39888907C8B59743BABB` | `867BB41F6D1C832395080E30ECD6DEA504193F9B131E39888907C8B59743BABB` |
| `evidencia-semana-10.md` | `74E26099E48AAF532041624CC9C69C0F9BCA18C04F45C9E2DA60D3F3A177911E` | `74E26099E48AAF532041624CC9C69C0F9BCA18C04F45C9E2DA60D3F3A177911E` |
| `../Evidencias-Semana-6/FRES001-CA1-evidencia-RUN-20261128_010027.md` | `F0D790C76717CA2AE35CC17FFB96E1D1CEE0AFA63A066DA01E59E746B5E7E9F0` | `F0D790C76717CA2AE35CC17FFB96E1D1CEE0AFA63A066DA01E59E746B5E7E9F0` |

### Copias saneadas para publicación

| Copia | SHA256 |
|---|---|
| `docs/evidencias/semana-06/FRES001-CA1-evidencia-RUN-20261128_010027.md` | `7CCEF9D58BBD5BC339C3771AE6AAF80A777CC2DD6F7183A8640EF168F111CBF8` |
| `docs/evidencias/semana-07/evidencia-semana-07.md` | `3304573404FEF0C41E3B90374F3D78F169B1A76D8ED38E9945C77C609B33A0CD` |
| `docs/evidencias/semana-10/evidencia-semana-10.md` | `9E5B2F4E371D98C6B6B0A8C05FA8AC26979717C4C9D25D63648F080D13B74BE1` |

Las copias saneadas conservan comandos, fechas, commits, identificadores de requisitos,
resultados y conclusiones. Se redactaron rutas personales, nombres de cuentas locales y
verificadores de contraseña. No se modificaron resultados ni códigos de salida.

## Estado de Git al momento del inventario

- HEAD inicial de Fase 2: `a55bdf201077febffa61276ba8170f1b78f97d1a`
- Rama de trabajo: `feature/semana-11-organizacion-ci`
- `origin/main`: `aa9d205`
- `semana11/main`: `aa9d205`
- Worktrees: `Sprint-de-Vibe-Coding-Fallido` (`feature/semana-11-organizacion-ci`), `backend-worker`
  (`feature/seguridad-validacion`), `frontend-worker` (`feature/respuestas-ui`)

## Limitaciones

- La ejecución remota confirmada corresponde a Fase 1.1; los jobs de seguridad de Fase 2 no se
  ejecutaron todavía.
- Semgrep y Dependency Review no están disponibles localmente y no se instalaron dependencias
  adicionales para simularlos.
- No hay dependencias de aplicación; este inventario vacío no es una auditoría SCA ejecutada.
- No hay required checks, protección de rama ni `CODEOWNERS` configurados.
- Las semanas 2–5, 8, 9 y 12 no cuentan con un registro completo de ejecución.
- La evidencia de Semana 9 es estructural (commit, ramas y worktrees), no funcional.
- Las copias saneadas no sustituyen a los originales ni a las pruebas.
