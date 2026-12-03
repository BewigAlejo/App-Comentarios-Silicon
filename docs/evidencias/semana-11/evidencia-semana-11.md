# Evidencia — Semana 11, Fase 1 y Fase 1.1: quality gates y pruebas automatizadas

## 1. Metadatos

| Campo | Valor |
|---|---|
| Fecha de ejecución | 2026-12-03 |
| Modelo asistente | `opencode/deepseek-v4.1-flash-free` |
| Rama de trabajo | `feature/semana-11-organizacion-ci` |
| Commit base | `4cad52e1330b6aa4b952c9980b142ed925b57bdf` |
| Fecha del commit base | 2026-12-03 07:39:18 -0300 |
| Remoto de trabajo | `semana11/feature/semana-11-organizacion-ci` = `4cad52e` |
| Remoto docente | `origin/main` = `aa9d205` (sin modificar) |
| PHP | 8.2.12 (cli, ZTS, Visual C++ 2019 x64) |
| Node.js | v24.19.0 |
| Gitleaks | 8.30.1 |
| Ejecución remota del workflow | No comprobada en esta fase |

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

El escaneo de historial completo posterior a los cuatro commits se ejecuta en el gate de cierre y se
registra en el informe final de la fase. Gitleaks en CI, SAST y SCA siguen pendientes.

## 10. Workflow definitivo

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

Sin `continue-on-error`, `pull_request_target`, `npm ci`, `npm test`, `composer install`,
`composer audit`, secretos ni jobs de despliegue. La ejecución remota no se comprobó.

## 11. Commits de la fase

| Commit | Hash | Mensaje |
|---|---|---|
| 1 | `a423a87a7ad3c89858404544ce7194a019da5602` | `docs(security): incorporar spec-002 y reglas permanentes de seguridad` |
| 2 | `05e8620f2fa07ae906463787aa51aaf91963cad9` | `test(ci): agregar runner nativo, pruebas unitarias y gate de trazabilidad` |
| 3 | `891e72a5fb8c5e4c26d704322476991a5d09a685` | `ci: agregar workflow de calidad y trazabilidad` |
| 4 | El commit de evidencia | `docs(evidence): registrar linea base de semana 11` |

El cuarto commit contiene este documento y `README.md`. Su hash se registra en el informe final de
cierre, porque un archivo no puede contener el hash del commit que lo incluye.

## 12. Limitaciones

- La ejecución remota del workflow todavía no se comprobó.
- Las pruebas unitarias usan dobles de repositorio; no demuestran persistencia real en MySQL.
- El defecto de validación de `api/comments.php` sigue abierto y no se corrigió en esta fase.
- El rechazo de espacios ASCII no demuestra el rechazo de todos los espacios Unicode.
- No hay pruebas HTTP de la API ni pruebas de interfaz.
- Imágenes, denuncias y autenticación siguen sin implementación funcional.
- La cobertura es estructural: un PASS no implica cobertura funcional completa.
- Gitleaks en CI, SAST y SCA quedan para la fase siguiente.
- Los casos de regresión bloqueantes de `api/comments.php` se incorporarán después de establecer el
  gate obligatorio.

## 13. Próximos pasos

1. Revisar el gate de cierre y autorizar la publicación de la rama.
2. Incorporar la prueba de regresión bloqueante del defecto de `api/comments.php`.
3. Añadir pruebas HTTP de `api/replies.php` y `api/comments.php`.
4. Verificar la ejecución remota del workflow en el fork personal.
5. Incorporar SAST, SCA y Gitleaks al pipeline.
6. Definir protección de rama, required checks y revisión humana para archivos sensibles.
7. Implementar imágenes y denuncias en fases posteriores, con pruebas de seguridad.
