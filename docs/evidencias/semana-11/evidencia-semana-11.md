# Evidencia — Semana 11, Fases 1, 1.1 y 2: quality gates y auditorías de seguridad

## 1. Metadatos

| Campo | Valor |
|---|---|
| Fecha de ejecución | 2026-12-03 |
| Modelo inicial registrado | `opencode/deepseek-v4.1-flash-free` |
| Modelo de continuación de Fase 2 | `openai/gpt-5.6-sol` |
| Rama de trabajo | `feature/semana-11-organizacion-ci` |
| Commit base | `4cad52e1330b6aa4b952c9980b142ed925b57bdf` |
| Fecha del commit base | 2026-12-03 07:39:18 -0300 |
| Remoto de trabajo | `semana11/feature/semana-11-organizacion-ci` = `4cad52e` |
| Remoto docente | `origin/main` = `aa9d205` (sin modificar) |
| PHP | 8.2.12 (cli, ZTS, Visual C++ 2019 x64) |
| Node.js | v24.19.0 |
| Gitleaks | 8.30.1 |
| Pull request | [PR #1](https://github.com/BewigAlejo/App-Comentarios-Silicon/pull/1) hacia `main` del fork personal |
| Ejecución remota | Fase 1.1 confirmada por captura del usuario: 2/2 checks, 26 segundos; Fase 2 no ejecutada remotamente |

La rama local coincidió exactamente con la rama publicada en `semana11` y el árbol de trabajo
estaba limpio antes de las escrituras. No se modificaron `main`, `origin`, los worktrees de backend
y frontend, MySQL, memorias de Engram ni configuraciones remotas de GitHub.

## 2. Ajustes de Fase 1.1

Se revisó y consolidó la línea base de Fase 1:

- Se incorporó la revalidación de F-RES-001/CA-1 de Semana 6 como evidencia manual complementaria
  en `tests/spec-map.json`, sin reemplazar la cobertura automatizada parcial.
- SEC-004 pasó de automatizado a parcial: la configuración segura está comprobada localmente, pero
  el escaneo obligatorio de secretos en CI sigue pendiente.
- El gate de trazabilidad ahora valida la ejecución actual: exige `run_id`, `generated_at` reciente
  (máximo 3600 s por defecto), ausencia de resultados del self-check, total/passed/failed
  coherentes, todas las pruebas del catálogo ejecutadas y las pruebas mapeadas en PASS.
- El runner elimina el `latest.json` previo y genera un `run_id` nuevo en cada ejecución.
- El workflow usa referencias SHA completas verificadas de las acciones, documenta la versión en
  comentarios, agrega `persist-credentials: false`, declara `mbstring`, limpia resultados previos y
  mantiene permisos mínimos.
- Se rechazan resultados obsoletos o sin `run_id` mediante pruebas negativas del gate.

## 3. Requisitos y reglas de seguridad

`AGENTS.md` conserva íntegramente MEM-01 y agrega las reglas permanentes de seguridad. Los
requisitos SEC-001 a SEC-007 están en `spec-002-seguridad/requirements.md`, con estado actual:

| ID | Estado actual | Distinción |
|---|---|---|
| SEC-001 | Parcial | Respuestas cubiertas; `api/comments.php` mantiene el defecto de validación |
| SEC-002 | Incumplido | `DELETE` sin autorización en `api/comments.php` |
| SEC-003 | Incumplido | `Access-Control-Allow-Origin: *` en ambos endpoints |
| SEC-004 | Parcial | Configuración segura comprobada; escaneo obligatorio en CI pendiente |
| SEC-005 | Pendiente de implementación | Solo andamiaje de imágenes |
| SEC-006 | Pendiente de implementación | Sin control automatizado de dependencias |
| SEC-007 | Pendiente de implementación | Control de proceso de revisión humana |

Las tareas verificables están en `spec-002-seguridad/tasks.md`. No se presentan propuestas como
funcionalidades existentes ni se renumeraron requisitos originales.

## 4. Matriz de trazabilidad

Archivo: `tests/spec-map.json`. Total de identificadores canónicos: 44.

| Estado | Cantidad | Identificadores |
|---|---|---|
| Automatizado | 2 | F-RES-001-CA-3, F-RES-001-CA-4 |
| Parcial | 10 | RN-001, RN-002, RN-004, F-RES-001, F-RES-001-CA-1, F-RES-001-CA-2, D-01, D-02, SEC-001, SEC-004 |
| Evidencia manual histórica | 0 | — |
| Evidencia manual complementaria | 1 | F-RES-001-CA-1 (Semana 6) |
| Pendiente de prueba | 3 | RN-003, F-RES-001-CA-5, SEC-007 |
| Pendiente de implementación | 29 | RN-005 a RN-012, F-COM-003 y sus CA, F-DEN-001 y sus CA, D-03 a D-06, SEC-002, SEC-003, SEC-005, SEC-006 |
| No aplicable | 0 | — |

La evidencia manual complementaria de F-RES-001-CA-1 apunta a
`docs/evidencias/semana-06/FRES001-CA1-evidencia-RUN-20261128_010027.md`. No reemplaza la cobertura
automatizada parcial. RN-001 y RN-002 siguen parciales por el defecto de comentarios. RN-004 y
F-RES-001-CA-5 no se declaran cubiertos solo por verificar que el comentario destino exista. Las
imágenes y denuncias siguen pendientes de implementación.

## 5. Archivos creados y modificados

Creados:

- `.github/workflows/ci.yml`
- `spec-002-seguridad/requirements.md`
- `spec-002-seguridad/tasks.md`
- `tests/bootstrap.php`
- `tests/run.php`
- `tests/spec-coverage.php`
- `tests/spec-map.json`
- `tests/unit/ReplyServiceTest.php`
- `tests/unit/ConfigurationTest.php`
- `docs/evidencias/semana-11/evidencia-semana-11.md`

Modificados:

- `AGENTS.md` (sección de seguridad; MEM-01 intacto)
- `README.md` (pruebas, gate de frescura y workflow)
- `.gitignore` (resultados generados del runner)

Generados localmente y no versionados:

- `tests/results/latest.json`
- `tests/results/self-check.json`

## 6. Comandos ejecutados y resultados

### Fase 1 (histórico)

| Comando | Resultado | Código de salida |
|---|---|---|
| Lint PHP (`php -l`, 19 archivos) | 0 errores | 0 |
| `node --check js/app.js` | Sintaxis válida | 0 |
| `php tests/run.php` | 13 PASS, 0 FAIL | 0 |
| `php tests/run.php --self-check` | 1 FAIL sintético detectado | 1 (esperado) |
| `php tests/spec-coverage.php` | PASS estructural (automatizado 3, parcial 9) | 0 |
| `gitleaks dir . --no-banner --no-color --redact --verbose` | 361574 bytes, sin hallazgos | 0 |

### Fase 1.1 (nuevo)

| Comando | Resultado | Código de salida |
|---|---|---|
| Lint PHP (`php -l`, 19 archivos) | 0 errores | 0 |
| `node --check js/app.js` | Sintaxis válida | 0 |
| Validación YAML con PyYAML 6.0.3 | Jobs `quality` y `spec-coverage`; permisos `contents: read` | 0 |
| `php tests/run.php` | 13 PASS, 0 FAIL; `run_id=82c1153932b6c7216b8641a47942acdc` | 0 |
| `php tests/spec-coverage.php` | PASS estructural (automatizado 2, parcial 10, manual complementaria 1) | 0 |
| `php tests/run.php --self-check` | 14 casos, 13 PASS, 1 FAIL sintético; `run_id=e5ec3423bef664fcc92489b704487a25` | 1 (esperado) |
| Cobertura con `latest.json` obsoleto | FAIL: resultados obsoletos | 1 (esperado) |
| Cobertura con resultados sin `run_id` | FAIL: falta `run_id` | 1 (esperado) |
| `git diff --check` | Sin errores; advertencias LF/CRLF del entorno | 0 |
| `gitleaks dir . --no-banner --no-color --redact --verbose` | 368568 bytes, sin hallazgos | 0 |

El self-check escribe `tests/results/self-check.json` y no altera el `latest.json` de la suite
normal.

## 7. Resultados individuales de las pruebas

Ejecución normal de Fase 1.1: **13 pruebas, 13 PASS, 0 FAIL**, salida 0.

| ID | Requisito | Entrada | Esperado | Obtenido | Estado |
|---|---|---|---|---|---|
| CFG-001 | SEC-004 | Variables de entorno sintéticas | Carga exacta de valores | Valores cargados | PASS |
| CFG-002 | SEC-004 | Falta `DB_NAME` | Error controlado y salida 1 | Error controlado | PASS |
| CFG-003 | SEC-004 | `config.php` y `.env.example` | Sin `root`, `DB_PASS` vacío | Sin valores privilegiados | PASS |
| RES-001 | RN-002, F-RES-001-CA-3 | `content=""` | Rechazo y ninguna escritura | Rechazo | PASS |
| RES-002 | RN-002, F-RES-001-CA-3 | `content="   "` (ASCII) | Rechazo y ninguna escritura | Rechazo | PASS |
| RES-003 | RN-001, F-RES-001-CA-4 | `content="ab"` | Rechazo por mínimo | Rechazo | PASS |
| RES-004 | RN-001, F-RES-001-CA-1 | `content="abc"` | Delegación al repositorio | Delegación correcta | PASS |
| RES-005 | RN-001, F-RES-001-CA-1 | 500 caracteres ASCII | Aceptación | Aceptación | PASS |
| RES-006 | RN-001, F-RES-001-CA-2 | 501 caracteres ASCII | Rechazo con mensaje | Rechazo | PASS |
| RES-007 | RN-001, F-RES-001-CA-1, SEC-001 | 500 caracteres `á` (1000 bytes) | Aceptación por caracteres | Aceptación | PASS |
| RES-008 | RN-001, SEC-001 | 501 emojis | Rechazo por límite | Rechazo | PASS |
| RES-009 | RN-004, D-02, F-RES-001-CA-1 | Comentario destino inexistente | Rechazo y ninguna escritura | `OutOfBoundsException` | PASS |
| RES-010 | D-01, SEC-001 | Cuatro contenidos inválidos | Cero escrituras y cero consultas | Cero escrituras y consultas | PASS |

## 8. Resultados de cobertura

Salida real de `php tests/spec-coverage.php` en Fase 1.1:

- Run ID evaluado: `82c1153932b6c7216b8641a47942acdc`.
- Generado: `2026-12-03T11:31:09+00:00`.
- Automatizado: 2.
- Parcial: 10.
- Evidencia manual histórica: 0.
- Evidencia manual complementaria: 1 (F-RES-001-CA-1).
- Pendiente de prueba: 3.
- Pendiente de implementación: 29.
- No aplicable: 0.
- Pruebas registradas: 13; PASS: 13; FAIL: 0.
- Resultado: PASS estructural.

El gate rechaza resultados obsoletos, sin `run_id`, del self-check, con totales incoherentes, con
pruebas del catálogo sin ejecutar y con pruebas mapeadas que no estén en PASS. Un PASS de
trazabilidad no demuestra cobertura funcional completa.

## 9. Escaneo de seguridad

`gitleaks dir . --no-banner --no-color --redact --verbose` sobre el árbol de trabajo de Fase 1.1:

- Volumen aproximado: 368568 bytes.
- Hallazgos: ninguno.
- Redacción: completa (`--redact`, 100 %).
- Código de salida: 0.

Se verificó que `tests/results/`, `opencode.json`, `.env`, las evidencias originales sin rastrear y
`security-reports/` continúan excluidos por `.gitignore`.

El escaneo de historial completo posterior a los cuatro commits se ejecutó en el gate de cierre de
Fase 1.1 sin hallazgos. Fase 2 incorpora Gitleaks en CI, SAST y SCA; su ejecución remota sigue
pendiente.

## 10. Workflow de Fase 1.1 (histórico)

```yaml
name: CI — calidad y trazabilidad

on:
  pull_request:
    branches:
      - main
  push:
    branches:
      - main

permissions:
  contents: read

jobs:
  quality:
    name: Calidad (PHP + Node)
    runs-on: ubuntu-latest
    timeout-minutes: 15
    steps:
      - name: Checkout
        # actions/checkout v4.2.2
        uses: actions/checkout@11bd71901bbe5b1630ceea73d27597364c9af683
        with:
          persist-credentials: false

      - name: Configurar PHP 8.2
        # shivammathur/setup-php 2.31.1
        uses: shivammathur/setup-php@c541c155eee45413f5b09a52248675b1a2575231
        with:
          php-version: '8.2'
          extensions: mbstring
          coverage: none

      - name: Configurar Node.js 24
        # actions/setup-node v4.1.0
        uses: actions/setup-node@39370e3970a6d050c480ffad4ff0ed4d3fdee5af
        with:
          node-version: '24'

      - name: Registrar versiones efectivas
        run: |
          php --version
          php -m | grep -i mbstring
          node --version

      - name: Lint de archivos PHP
        run: |
          set -euo pipefail
          { git ls-files -z '*.php'; git ls-files -z -o --exclude-standard '*.php'; } \
            | xargs -0 -r -n1 php -l

      - name: Validar sintaxis JavaScript
        run: node --check js/app.js

      - name: Limpiar resultados previos
        run: rm -rf tests/results

      - name: Ejecutar runner de pruebas
        run: php tests/run.php

      - name: Conservar resultados de pruebas
        if: always()
        # actions/upload-artifact v4.4.0
        uses: actions/upload-artifact@50769540e7f4bd5e21e526ee35c689e35e0d6874
        with:
          name: test-results
          path: tests/results/latest.json
          if-no-files-found: error

  spec-coverage:
    name: Trazabilidad de especificación
    needs: quality
    runs-on: ubuntu-latest
    timeout-minutes: 10
    steps:
      - name: Checkout
        # actions/checkout v4.2.2
        uses: actions/checkout@11bd71901bbe5b1630ceea73d27597364c9af683
        with:
          persist-credentials: false

      - name: Configurar PHP 8.2
        # shivammathur/setup-php 2.31.1
        uses: shivammathur/setup-php@c541c155eee45413f5b09a52248675b1a2575231
        with:
          php-version: '8.2'
          extensions: mbstring
          coverage: none

      - name: Descargar resultados de pruebas
        # actions/download-artifact v4.1.8
        uses: actions/download-artifact@fa0a91b85d4f404e444e00e005971372dc801d16
        with:
          name: test-results
          path: tests/results

      - name: Registrar versión efectiva de PHP
        run: |
          php --version
          php -m | grep -i mbstring

      - name: Verificar mapa de trazabilidad
        run: php tests/spec-coverage.php
```

Referencias verificadas con `git ls-remote` en los repositorios oficiales:

| Acción | Versión | SHA completo |
|---|---|---|
| actions/checkout | v4.2.2 | `11bd71901bbe5b1630ceea73d27597364c9af683` |
| shivammathur/setup-php | 2.31.1 | `c541c155eee45413f5b09a52248675b1a2575231` |
| actions/setup-node | v4.1.0 | `39370e3970a6d050c480ffad4ff0ed4d3fdee5af` |
| actions/upload-artifact | v4.4.0 | `50769540e7f4bd5e21e526ee35c689e35e0d6874` |
| actions/download-artifact | v4.1.8 | `fa0a91b85d4f404e444e00e005971372dc801d16` |

Este bloque conserva la configuración publicada en Fase 1.1. El workflow completo vigente de Fase
2 está en `.github/workflows/ci.yml` y sus nuevos jobs se documentan en la sección 16.

Sin `continue-on-error`, `pull_request_target`, `npm ci`, `npm test`, `composer install`,
`composer audit`, secretos ni jobs de despliegue. La ejecución remota de este workflow de Fase 1.1
fue confirmada posteriormente por la evidencia visual del usuario.

## 11. Commits de la fase

| Commit | Hash | Mensaje |
|---|---|---|
| 1 | `a423a87a7ad3c89858404544ce7194a019da5602` | `docs(security): incorporar spec-002 y reglas permanentes de seguridad` |
| 2 | `05e8620f2fa07ae906463787aa51aaf91963cad9` | `test(ci): agregar runner nativo, pruebas unitarias y gate de trazabilidad` |
| 3 | `891e72a5fb8c5e4c26d704322476991a5d09a685` | `ci: agregar workflow de calidad y trazabilidad` |
| 4 | `a55bdf201077febffa61276ba8170f1b78f97d1a` | `docs(evidence): registrar linea base de semana 11` |

Fase 2 continuó desde `a55bdf201077febffa61276ba8170f1b78f97d1a`. Fase 2.1 autoriza su consolidación
en tres commits separados; sus hashes se registran en el informe final.

Consolidación de Fase 2.1:

| Commit | Hash | Mensaje |
|---|---|---|
| 1 | `cec6793e7f158870a346bc2a804b7c45b37fdc89` | `ci(security): agregar SAST, secretos, SCA y auditoria programada` |
| 2 | `941c595fa36c9878d57d6656a945a81786e6624e` | `test(security): verificar politicas del workflow y trazabilidad` |
| 3 | Este documento | `docs(security): registrar controles y evidencia de fase 2` |

El hash del tercer commit se registra en el informe final porque incluye este documento.

## 12. Limitaciones

- La ejecución remota confirmada corresponde a Fase 1.1; los jobs de Fase 2 no se ejecutaron.
- Las pruebas unitarias usan dobles de repositorio; no demuestran persistencia real en MySQL.
- El defecto de validación de `api/comments.php` sigue abierto y no se corrigió en esta fase.
- El rechazo de espacios ASCII no demuestra el rechazo de todos los espacios Unicode.
- No hay pruebas HTTP de la API ni pruebas de interfaz.
- Imágenes, denuncias y autenticación siguen sin implementación funcional.
- La cobertura es estructural: un PASS no implica cobertura funcional completa.
- Semgrep y Docker no están disponibles localmente; no se instalaron herramientas adicionales.
- Dependency Review solo puede ejecutarse en GitHub sobre un pull request y requiere dependency
  graph disponible.
- No hay required checks, protección de rama ni `CODEOWNERS` configurados.
- Los casos de regresión bloqueantes de `api/comments.php` se incorporarán después de establecer el
  gate obligatorio.

## 13. Próximos pasos

1. Revisar humanamente los tres commits de Fase 2.1 antes de publicar.
2. Incorporar la prueba de regresión bloqueante del defecto de `api/comments.php`.
3. Añadir pruebas HTTP de `api/replies.php` y `api/comments.php`.
4. Ejecutar remotamente los nuevos jobs y clasificar los hallazgos reales y falsos positivos de
   Semgrep sin desactivar controles.
5. Verificar la disponibilidad del dependency graph y ejecutar Dependency Review en el PR.
6. Definir protección de rama, required checks y revisión humana para archivos sensibles.
7. Implementar imágenes y denuncias en fases posteriores, con pruebas de seguridad.

## 14. Fase 2 — reanudación e integridad

El usuario informó que la ejecución de Fase 2 fue interrumpida por agotamiento de la cuota del
modelo anterior. La reanudación se realizó con `openai/gpt-5.6-sol`, inspeccionando primero
`git status`, `git diff` y el workflow existente. En ese momento solo
`.github/workflows/ci.yml` tenía cambios: los jobs y disparadores de Fase 2 ya estaban escritos; SDD,
pruebas de política, README, trazabilidad y esta evidencia seguían pendientes. No se reinició ni se
sobrescribió la implementación válida.

La interrupción se registra a partir del mensaje del usuario; no se inventa un identificador de
sesión ni un registro técnico de cuota. No se modificaron memorias de Engram, MySQL, worktrees,
`main`, `origin` ni configuraciones remotas.

## 15. Fase 2 — evidencia remota previa

La captura aportada por el usuario confirma para el PR #1:

- Primera ejecución de GitHub Actions satisfactoria de Fase 1.1.
- Dos checks aprobados de dos.
- Duración visible: 26 segundos.
- PR abierto con ocho commits y 41 archivos modificados.

La API pública de GitHub verificó posteriormente:

- PR abierto el `2026-12-03T11:44:37Z`.
- HEAD del PR: `a55bdf201077febffa61276ba8170f1b78f97d1a`.
- `Calidad (PHP + Node)`: `success`, de `2026-12-03T11:44:45Z` a `11:44:58Z`.
- `Trazabilidad de especificación`: `success`, de `2026-12-03T11:45:00Z` a `11:45:07Z`.

No se consultó ni registra un identificador de ejecución de GitHub Actions.

## 16. Fase 2 — nuevos gates

| Job | Herramienta | Versión o referencia | Finalidad | Ejecución aplicable |
|---|---|---|---|---|
| `quality` | PHP y Node | PHP 8.2, Node 24 | Lint, sintaxis y runner nativo | Todos los eventos |
| `spec-coverage` | Gate propio PHP | Evidencia fresca con `run_id` | Trazabilidad SDD | Tras `quality` |
| `sast` | Semgrep Community Edition | `1.188.0`, imagen oficial fijada por digest | PHP, JavaScript, SQLi, XSS y OWASP; bloqueante con `--error` | Todos los eventos |
| `secrets` | Gitleaks | `8.30.1`, binario oficial con SHA-256 | Historial disponible y árbol candidato; redacción completa | Todos los eventos |
| `dependencies` | Dependency Review | v5.0.1 fijada por SHA | Cambios de dependencias con umbral `high` | Review solo en PR; políticas estáticas siempre |

El workflow conserva `pull_request` y `push` hacia `main`, agrega `workflow_dispatch` y programa
`0 6 * * 1` (lunes 06:00 UTC). `schedule` y `workflow_dispatch` requieren que el workflow esté en la
rama principal para su funcionamiento habitual. La auditoría programada está configurada, no
ejecutada.

## 17. Fase 2 — versiones y procedencia

| Componente | Procedencia verificada | Referencia inmutable |
|---|---|---|
| Semgrep | Imagen oficial `semgrep/semgrep` en Docker Hub | `1.188.0@sha256:6b9720fe4840fd9469f9189ce61a8cfa5ff6200c786e7ef5a822c3ec58f880c8` |
| Reglas Semgrep | Registro oficial Semgrep | `p/php`, `p/javascript`, `p/sql-injection`, `p/xss`, `p/owasp-top-ten`; packs mutables documentados |
| Gitleaks | Release oficial `gitleaks/gitleaks` | v8.30.1; Linux x64 SHA-256 `551f6fc83ea457d62a0d98237cbad105af8d557003051f41f3e7ca7b3f2470eb` |
| Dependency Review | Repositorio oficial `actions/dependency-review-action` | v5.0.1, SHA `bbc44d14a204704ccc493733616cd1e93a0321ec` |
| Dependency graph | API pública de GitHub, endpoint SBOM | Disponible; documento raíz con 1 paquete |

Semgrep desactiva métricas y version check. Gitleaks usa `fetch-depth: 0`, `git`, `dir`, `--redact`
y código de salida 1 ante hallazgos; no genera ni publica reportes. Dependency Review solo corre en
`pull_request`, bloquea severidades altas y críticas y no oculta errores de permisos o servicio.

## 18. Fase 2 — verificaciones locales

| Verificación | Resultado real | Código |
|---|---|---|
| Lint PHP | 20 archivos, 0 errores | 0 |
| `node --check js/app.js` | Sintaxis válida | 0 |
| Validación YAML con PyYAML 6.0.3 | 5 jobs, cron correcto, 11 referencias `uses` con SHA completo | 0 |
| `php tests/run.php` | 18 PASS, 0 FAIL; `run_id=e8b862d5cd5284727bf5ef0b2a6c3a90` | 0 |
| `php tests/spec-coverage.php` | PASS estructural | 0 |
| Semgrep | No disponible localmente; no ejecutado ni instalado | No ejecutado |
| Dependency Review | Requiere GitHub y un PR; no ejecutado localmente | No ejecutado |
| Gitleaks sobre contenido candidato | 397491 bytes, sin hallazgos y con redacción completa | 0 |
| `git diff --check` | Sin errores; advertencias LF/CRLF del entorno | 0 |

La ejecución evaluada fue generada en `2026-12-03T12:14:13+00:00`. Cobertura actual: automatizado
2, parcial 11, evidencia manual complementaria 1, pendiente de prueba 3, pendiente de
implementación 28 y no aplicable 0. Las cinco pruebas `WF-001` a `WF-005` comprueban la definición
de controles; no se presentan como ejecución de Semgrep, Gitleaks remoto o Dependency Review.

Dos invocaciones iniciales del validador YAML terminaron con código 1 por el paso incorrecto de
comillas entre PowerShell y `python -c`; no llegaron a evaluar el archivo. La validación final pasó
el script por entrada estándar, analizó el YAML real y terminó con código 0. El workflow no se
modificó para ocultar esos errores de invocación.

## 19. Fase 2 — estado SDD

| Requisito | Definido | Implementado | Local | Remoto Fase 2 | Required check | Estado |
|---|---|---|---|---|---|---|
| SEC-004 | Sí | Sí: configuración y job `secrets` | CFG y Gitleaks local | No | No | Parcial |
| SEC-006 | Sí | Sí: Dependency Review, manifiestos y SHA pins | Solo prueba estática | No | No | Parcial |
| SEC-007 | Sí | No como control obligatorio | No aplica | No | No | Pendiente |

La ausencia actual de manifiestos de aplicación no constituye una auditoría SCA. La API pública
confirmó el dependency graph disponible y devolvió un SBOM con un único paquete raíz, sin
dependencias de aplicación. Las dependencias de desarrollo locales no se incorporan al repositorio.
Las dependencias del workflow se fijan por SHA y se revisan mediante el control estático;
Dependency Review auditará cambios de dependencias en pull requests.

## 20. Fase 3 — consolidación de despliegues simulados

### 20.1 Estado de partida

| Campo | Valor |
|---|---|
| HEAD local y remoto `semana11` al iniciar | `35172948730c2324a9c198a80f036a41d5e5375a` |
| Rama | `feature/semana-11-organizacion-ci` |
| Cambio local previo | `.github/workflows/ci.yml` modificado manualmente con los jobs de despliegue |
| `main` y `origin` | Sin modificar |
| MySQL, Engram, worktrees y configuraciones remotas | Sin modificar |

Los jobs de despliegue preparados manualmente existían, pero `deploy-staging` estaba mal indentado
al mismo nivel que `jobs:` y no era un job válido. Se corrigió la indentación, se eliminó el espacio
final sobrante y se conservaron las condiciones previstas.

### 20.2 Configuración incorporada

| Job | Depende de | Evento | Environment | Acción |
|---|---|---|---|---|
| `deploy-staging` | `quality`, `spec-coverage`, `sast`, `secrets`, `dependencies` | Solo `push` a `main` | `staging` | `echo` de simulación |
| `deploy-production` | `deploy-staging` | Solo `push` a `main` | `production` | `echo` de simulación |

- Ambos despliegues quedan omitidos en `pull_request`, `schedule` y `workflow_dispatch`.
- No usan secretos, infraestructura, credenciales ni datos reales.
- El job `dependencies` no tiene condición de job, por lo que se ejecuta también en `push`; solo el
  paso `Dependency Review` conserva `if: github.event_name == 'pull_request'`.
- Los cinco gates siguen siendo bloqueantes y no se desactivó ningún control.

### 20.3 Confirmaciones remotas informadas por el usuario

Estos datos fueron informados por el usuario y no fueron revalidados por el agente contra la API de
GitHub en esta fase:

- Primera ejecución remota: cinco checks aprobados de cinco (`quality`, `spec-coverage`, `sast`,
  `secrets`, `dependencies`).
- Ruleset `Proteccion-main-Semana-11` creado y activo.
- PR #1 muestra `Review required`.
- Environments `staging` y `production` creados.
- Dependency graph y Dependabot alerts activados.
- Revisor independiente todavía pendiente de confirmar.
- No hay evidencia de `CODEOWNERS` configurado; no se declara como existente.

### 20.4 Pruebas de política del workflow

Se agregaron tres pruebas estáticas, sin debilitar las cinco existentes:

| ID | Verifica |
|---|---|
| `WF-006` | `deploy-staging` depende de los cinco gates, usa `staging`, solo corre en push a `main` y simula con `echo` |
| `WF-007` | `deploy-production` depende de `deploy-staging`, usa `production`, solo corre en push a `main` y simula con `echo` |
| `WF-008` | `dependencies` no tiene condición de job, Dependency Review queda limitado a PR y los despliegues no corren en otros eventos |

Las pruebas son análisis estático del YAML; no equivalen a una ejecución remota de los despliegues.

### 20.5 Línea base local posterior a la consolidación

| Verificación | Resultado | Código |
|---|---|---|
| Lint PHP | 20 archivos, 0 errores | 0 |
| `node --check js/app.js` | Sintaxis válida | 0 |
| Validación YAML con PyYAML 6.0.3 | 7 jobs; `needs`, environments y condiciones correctos | 0 |
| `php tests/run.php` | 21 PASS, 0 FAIL; `run_id=ce003b744fe754eda62ee92aa00873d1` | 0 |
| `php tests/spec-coverage.php` | PASS estructural; automatizado 2, parcial 11, pendiente de prueba 3, pendiente de implementación 28 | 0 |
| `gitleaks dir .` | 404691 bytes, sin hallazgos, redacción completa | 0 |
| `gitleaks git .` | 13 commits, sin hallazgos, redacción completa | 0 |
| `git diff --check` | Sin errores | 0 |

La ejecución evaluada se generó en `2026-12-04T02:40:50+00:00`. El usuario informó una ejecución
manual previa de 18 PASS y 0 FAIL; la diferencia de 21 corresponde a las tres pruebas WF nuevas.

## 21. Fase 3 — prueba de regresión del defecto de comentarios

### 21.1 Commit de consolidación

| Campo | Valor |
|---|---|
| Commit | `429fc2439db2bd736ae0b277dd7091eec5e9dde9` |
| Mensaje | `ci(deploy): incorporar despliegues simulados y approval gate` |
| Archivos | `.github/workflows/ci.yml`, `tests/unit/WorkflowSecurityTest.php`, esta evidencia |

### 21.2 Defecto y alcance de la regresión

El defecto documentado en `api/comments.php` se mantiene abierto y asociado a RN-001, RN-002,
D-01 y SEC-001:

- La longitud se mide con `strlen()` (bytes) y no por caracteres.
- No existe mínimo de tres caracteres.
- El máximo aplicado es 1000 en lugar de 500.
- El contenido compuesto solo por espacios se acepta porque el control `empty()` ocurre antes de
  `trim()`.

Para poder probar el comportamiento sin base de datos se extrajo la validación existente a
`src/modules/comments/CommentInputValidator.php` con la función `validate_comment_input()`. La
función conserva exactamente las condiciones, los mensajes y el recorte originales. `api/comments.php`
la invoca mediante `$validation = validate_comment_input($input);` y `src/bootstrap.php` la carga.
`REG-004` verifica estáticamente que el endpoint reutiliza esa misma función y no duplica la lógica.

No se modificó el comportamiento inicial: la prueba se limita a ejecutar el validador real que usa
el endpoint. No se usó MySQL, `app_comentarios`, credenciales reales ni el usuario `root`.

### 21.3 Pruebas agregadas

| ID | Requisito | Entrada | Esperado según spec | Obtenido real | Estado |
|---|---|---|---|---|---|
| `REG-001` | RN-001, D-01 | `content="ab"` | Rechazo por mínimo de 3 | Aceptado | FAIL |
| `REG-002` | RN-001, D-01 | 501 caracteres ASCII | Rechazo por máximo de 500 | Aceptado | FAIL |
| `REG-003` | RN-002, D-01 | `content="   "` | Rechazo por contenido vacío tras recorte | Aceptado con contenido vacío | FAIL |
| `REG-004` | D-01, SEC-001 | `api/comments.php` | Usa `validate_comment_input` | Usa la función compartida | PASS |

Los tres fallos son consecuencia real del defecto documentado; no hay expectativas incorrectas ni
instrucciones incondicionales. Las 21 pruebas previas continúan en PASS.

### 21.4 Resultados de la línea base con regresión

| Verificación | Resultado real | Código |
|---|---|---|
| Lint PHP | 22 archivos, 0 errores | 0 |
| `node --check js/app.js` | Sintaxis válida | 0 |
| Validación YAML con PyYAML 6.0.3 | 7 jobs, estructura válida | 0 |
| `php tests/run.php` | 25 casos: 22 PASS, 3 FAIL; `run_id=bb4498b7ad8686d7e1c84767286ceca1` | 1 (esperado) |
| `php tests/spec-coverage.php` | FAIL: REG-001, REG-002 y REG-003 no están en PASS | 1 (esperado) |
| `gitleaks dir .` | 412647 bytes, sin hallazgos, redacción completa | 0 |
| `gitleaks git .` (historial hasta el commit de consolidación) | 14 commits, sin hallazgos, redacción completa | 0 |

El gate de calidad queda intencionalmente en rojo. No se corrigió la implementación en esta fase.

### 21.5 Limitaciones

- La prueba de regresión valida la función compartida que usa el endpoint; no realiza una petición
  HTTP real ni persiste datos.
- El escaneo de historial registrado corresponde a los 14 commits previos al commit de regresión;
  el historial final se verifica después del commit y se informa en el entregable.
- Roles, ruleset y environments fueron informados por el usuario; el agente no revalidó la
  configuración remota.
- El revisor independiente sigue pendiente de confirmación.

## 22. Fase 4 — corrección y recuperación de quality gates

### 22.1 Estado inicial verificado

| Campo | Valor |
|---|---|
| Rama | `feature/semana-11-organizacion-ci` |
| HEAD local y remoto `semana11` al iniciar | `4462083a6c45b072fd0242a0c3eadfbd1538900a` |
| Commit de regresión publicado | `test(regression): detectar incumplimiento de RN-001 y RN-002` |
| Árbol de trabajo | Limpio |
| Resultado previo | 25 casos: 22 PASS, 3 FAIL; regresión bloqueando el gate |

El usuario informó que publicó el commit de regresión para demostrar el bloqueo del PR #1. El
agente verificó que el remoto `semana11` apunta al mismo commit `4462083`; no se revalidaron en
GitHub los detalles de la ejecución del PR.

### 22.2 Defectos identificados

- `api/comments.php` medía la longitud con `strlen()`, en bytes, no en caracteres Unicode.
- No aplicaba el mínimo de 3 caracteres.
- Aplicaba un máximo de 1000 en lugar de 500.
- Aceptaba contenido compuesto solo por espacios ASCII porque `empty()` se evaluaba antes de `trim()`.
- `ReplyService` rechazaba espacios ASCII, pero no espacios Unicode como NBSP.

### 22.3 Cambios implementados

- `CommentInputValidator` ahora:
  - exige `author` y `content` como cadenas;
  - rechaza entradas no válidas, incompletas o con tipos incorrectos;
  - rechaza UTF-8 inválido antes de medir;
  - recorta espacios ASCII y Unicode, incluidos separadores `\p{Z}` y NBSP;
  - exige contenido no vacío;
  - mide con `mb_strlen(..., 'UTF-8')` y fallback con `preg_match_all('/./us', ...)`;
  - aplica rango de 3 a 500 caracteres y conserva el máximo de 100 del autor.
- `ReplyService` incorpora rechazo explícito de contenido compuesto solo por espacios Unicode.
- `api/comments.php` conserva su contrato: responde 400 con `success=false` y un mensaje de error,
  y solo ejecuta el `INSERT` después de la validación.
- Se conservaron `REG-001` a `REG-004` sin modificar sus expectativas.
- Se agregaron `VAL-001` a `VAL-011` para fronteras ASCII, multibyte, espacios Unicode, NBSP,
  UTF-8 inválido, entradas incompletas y validación del autor.
- Se agregaron `RES-011` y `RES-012` para espacios NBSP y Unicode mixtos en respuestas.

### 22.4 Requisitos corregidos y estado real

| Requisito | Estado en el mapa | Alcance verificado |
|---|---|---|
| RN-001 | Automatizado | Rango 3–500 por caracteres en comentarios y respuestas |
| RN-002 | Automatizado | Rechazo de vacío, espacios ASCII y Unicode, NBSP y UTF-8 inválido |
| D-01 | Parcial | Validación de servidor antes del `INSERT`; sin prueba HTTP ni SQL real |
| SEC-001 | Parcial | Defecto de validación corregido; SAST no ejecutado en esta fase y sin prueba extremo a extremo |
| SEC-002 | Incumplido | `DELETE` sigue sin autorización; no se modificó |
| SEC-003 | Incumplido | `Access-Control-Allow-Origin: *` se mantiene; no se modificó |
| SEC-004 | Parcial | Sin cambios; ejecución remota y required check no revalidados |
| SEC-006 | Parcial | Sin cambios; Dependency Review no ejecutado en esta fase |

No se declaran resueltos SEC-002, SEC-003, SEC-004, SEC-005, SEC-006 ni SEC-007.

### 22.5 Comparación de pruebas

| Momento | Total | PASS | FAIL | Salida |
|---|---|---|---|---|
| Línea base previa a Fase 3 | 18 | 18 | 0 | 0 |
| Consolidación de despliegues | 21 | 21 | 0 | 0 |
| Con regresión de Fase 3 | 25 | 22 | 3 | 1 (esperado) |
| Fase 4 corregida | 38 | 38 | 0 | 0 |

### 22.6 Verificación final local

| Verificación | Resultado real | Código |
|---|---|---|
| Lint PHP | 23 archivos, 0 errores | 0 |
| `node --check js/app.js` | Sintaxis válida | 0 |
| Validación YAML con PyYAML 6.0.3 | 7 jobs, estructura válida | 0 |
| `php tests/run.php` | 38 PASS, 0 FAIL; `run_id=cc4766f40d3cab3732e3fa5291d9ed34` | 0 |
| `php tests/spec-coverage.php` | PASS estructural; automatizado 4, parcial 9, pendiente de prueba 3, pendiente de implementación 28 | 0 |
| `git diff --check` | Sin errores | 0 |
| `gitleaks dir .` | 434065 bytes, sin hallazgos, redacción completa | 0 |
| `gitleaks git .` (historial previo al commit de corrección) | 15 commits, sin hallazgos, redacción completa | 0 |

La ejecución evaluada se generó en `2026-12-04T02:58:52+00:00`. Los 38 casos incluyen las pruebas
previas, `REG-001` a `REG-004`, `VAL-001` a `VAL-011` y `RES-011`/`RES-012`; ninguna expectativa
anterior fue modificada.

### 22.7 Limitaciones pendientes

- No se ejecutaron peticiones HTTP ni consultas SQL reales; la persistencia efectiva no está
  demostrada por estas pruebas.
- SEC-001 sigue parcial por la ausencia de prueba extremo a extremo y por no haber ejecutado
  Semgrep en esta fase.
- SEC-002 y SEC-003 siguen sin corregir y no forman parte de esta fase.
- El escaneo de historial posterior al commit de corrección se informa en el entregable; la
  evidencia registra el escaneo del árbol candidato y del historial previo.
- Las configuraciones remotas informadas por el usuario no fueron revalidadas por el agente.
