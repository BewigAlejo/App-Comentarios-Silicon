# App de Comentarios

Aplicación web académica del trayecto **Arquitectos de Orquestación e Ingeniería en IA**.
El proyecto se desarrolla con **Spec-Driven Development (SDD)**, asistencia de OpenCode,
memoria persistente con Engram y un flujo de revisión humana sobre los cambios sensibles.

El repositorio conserva la arquitectura funcional construida durante las semanas anteriores y
ordena la documentación, las evidencias y la configuración para las semanas 11 y 12.

## Estado real de la aplicación

| Funcionalidad | Estado |
|---|---|
| Listar comentarios | Implementado |
| Publicar comentarios | Implementado; validación de contenido corregida y cubierta por pruebas del validador |
| Eliminar comentarios | Implementado, sin autenticación |
| Responder comentarios | Implementado, con un único nivel de profundidad |
| Listar respuestas junto al comentario | Implementado |
| Adjuntar imágenes | Especificado; solo existe andamiaje estructural |
| Denunciar comentarios | Especificado; solo existe andamiaje estructural |
| Tests automatizados | Línea base implementada con PHP nativo (`tests/`) |
| Pipeline de CI | Cinco checks remotos informados como aprobados; despliegues simulados y regresión incorporados |

> Las funcionalidades especificadas pero no implementadas no deben presentarse como terminadas.
> El detalle de las brechas conocidas está en [Limitaciones y próximos pasos](#limitaciones-y-proximos-pasos).

## Stack tecnológico

| Capa | Tecnología real |
|---|---|
| Frontend | HTML5, CSS nativo y JavaScript vanilla con `fetch` |
| Backend | PHP 8.2 (API en `api/`) |
| Base de datos | MySQL/MariaDB sobre XAMPP, `utf8mb4` |
| Persistencia | PDO con consultas preparadas |
| Especificaciones | Markdown y SDD |
| Asistencia | OpenCode, Skills y MCP MySQL de solo lectura |
| Memoria | Engram, protocolo MEM-01 |

No se utilizan frameworks, bundlers, Composer ni bibliotecas externas de frontend.

## Arquitectura

La aplicación sigue una arquitectura cliente-servidor simple:

```text
Navegador
  └── index.html + js/app.js + css/style.css
        └── api/comments.php  ──┐
        └── api/replies.php   ──┤
                                ├── src/bootstrap.php
                                ├── src/modules/*Service.php
                                ├── src/modules/persistence/*Repository.php
                                └── PDO ── MySQL/MariaDB
```

- `api/`: puntos de entrada HTTP.
- `src/modules/`: servicios de aplicación, consultas y repositorios.
- `src/modules/images/` y `src/modules/reports/`: límites estructurales para imágenes y
  denuncias; todavía no contienen la implementación completa.
- `sql/`: esquema y migraciones.
- `spec-001-publicar-comentarios/`: requisitos y decisiones de diseño.
- `docs/`: trazabilidad y evidencias saneadas para publicación.

### Estructura de directorios

```text
.
├── .github/workflows/                    # Pipeline de CI
├── api/                                  # Endpoints HTTP
├── css/                                  # Estilos
├── docs/
│   ├── evidencias/
│   │   ├── semana-06/
│   │   ├── semana-07/
│   │   ├── semana-10/
│   │   └── semana-11/
│   └── trazabilidad-del-curso.md
├── js/                                   # Lógica de frontend
├── spec-001-publicar-comentarios/        # Especificaciones SDD
├── spec-002-seguridad/                   # Requisitos y tareas de seguridad
├── sql/                                  # Esquema y migraciones
├── src/                                  # Servicios, consultas y persistencia
├── tests/                                # Runner, pruebas y trazabilidad
├── uploads/                              # Archivos cargados (ignorado)
├── .env.example                          # Plantilla de variables de entorno
├── .gitignore
├── AGENTS.md                             # Memoria MEM-01 y reglas de seguridad
├── config.php                            # Carga de configuración desde el entorno
└── README.md
```

## Instalación y ejecución local

### Requisitos

- PHP 8.2 con extensión PDO MySQL.
- MySQL o MariaDB (XAMPP es el entorno utilizado en el curso).
- Un navegador web.

### 1. Preparar la base de datos

Iniciar Apache y MySQL desde XAMPP y ejecutar, en este orden:

1. `sql/schema.sql` — crea la base y la tabla de comentarios con datos de ejemplo.
2. `sql/migration_replies.sql` — crea la tabla de respuestas.
3. `sql/migration_features.sql` — incorpora las columnas y tablas restantes del diseño.

> Las migraciones deben revisarse antes de ejecutarlas. No se incluyen credenciales ni datos
> reales. Los scripts de ejemplo no crean usuarios de base de datos.

### 2. Configurar variables de entorno

La aplicación **no carga automáticamente archivos `.env`**. `config.php` lee las variables del
entorno del proceso PHP y falla con un error controlado si falta alguna variable obligatoria.

Variables utilizadas:

| Variable | Obligatoria | Uso |
|---|---|---|
| `DB_HOST` | Sí | Host de MySQL/MariaDB |
| `DB_NAME` | Sí | Nombre de la base |
| `DB_USER` | Sí | Usuario de aplicación con privilegios mínimos |
| `DB_PASS` | No | Contraseña del usuario de aplicación |

`MYSQL_MCP_PASS` es independiente: pertenece a la configuración local del MCP de solo lectura y
no se utiliza para la conexión de la aplicación.

#### PowerShell y servidor embebido de PHP

```powershell
$env:DB_HOST = '127.0.0.1'
$env:DB_NAME = 'app_comentarios'
$env:DB_USER = 'usuario_aplicacion'
$env:DB_PASS = 'contraseña_local'
php -S localhost:8080
```

Luego abrir `http://localhost:8080/index.html`.

#### Apache/XAMPP

Apache no hereda automáticamente las variables de la terminal. Configurar las variables en el
entorno del servicio o en el `VirtualHost` mediante `SetEnv`, y verificar que PHP las exponga
según el SAPI utilizado. No se incluye un cargador de `.env` ni una dependencia adicional.

### 3. Verificar la configuración sin conectar a la base

```powershell
$env:DB_HOST = '127.0.0.1'
$env:DB_NAME = 'app_comentarios'
$env:DB_USER = 'usuario_aplicacion'
$env:DB_PASS = 'contraseña_local'
php -r "require 'config.php'; echo 'configuracion_cargada';"
```

La comprobación anterior solo valida la carga de configuración; no ejecuta consultas ni modifica
la base de datos.

## Metodología SDD

Las reglas de negocio y los criterios de aceptación están en
[`spec-001-publicar-comentarios/requirements.md`](spec-001-publicar-comentarios/requirements.md).
Las decisiones técnicas y sus alternativas están en
[`spec-001-publicar-comentarios/desing.md`](spec-001-publicar-comentarios/desing.md).

La especificación es la fuente de verdad. Si una memoria o una decisión previa entra en
conflicto con la especificación vigente, prevalece la especificación y el conflicto debe
informarse.

## Skills, MCP, Git Worktrees y Engram

- **Skills:** la Skill [`validacion-datos`](.opencode/skills/validacion-datos/SKILL.md) audita el
  modelo de datos contra los requisitos y el diseño. No se modificó su comportamiento.
- **MCP MySQL:** la configuración local `opencode.json` no se versiona. El servidor MCP se usa
  con operaciones de escritura deshabilitadas y una cuenta restringida a lectura.
- **Git Worktrees:** el trabajo multiagente se organizó con los worktrees `backend-worker`
  (`feature/seguridad-validacion`) y `frontend-worker` (`feature/respuestas-ui`). No se copian
  dentro de este repositorio.
- **Engram:** el protocolo [`AGENTS.md`](AGENTS.md) define MEM-01. Las memorias registran
  decisiones, defectos y descubrimientos; nunca secretos, credenciales ni datos personales.

## Calidad y seguridad

Controles existentes:

- Consultas preparadas con PDO en los repositorios.
- Validación de comentarios y respuestas en el servidor con medición de caracteres Unicode UTF-8,
  rechazo de espacios Unicode y de entradas UTF-8 inválidas.
- Configuración de conexión mediante variables de entorno, sin credenciales embebidas.
- Configuración MCP de solo lectura fuera del control de versiones.
- Escaneo local de secretos con Gitleaks sobre el historial y el árbol de trabajo.
- Evidencias publicadas como copias saneadas; los originales permanecen sin rastrear.
- `.gitignore` excluye configuración privada, dependencias, archivos subidos, logs, backups y
  reportes de seguridad.
- Runner de pruebas nativo y gate de trazabilidad (`tests/`).
- Workflow de CI con permisos mínimos y acciones fijadas por SHA completo.
- SAST bloqueante con Semgrep Community Edition para PHP, JavaScript, SQLi, XSS y OWASP.
- Gitleaks 8.30.1 bloqueante sobre historial y árbol candidato, con checksum oficial verificado.
- Dependency Review para pull requests con umbral `high`, detección de manifiestos nuevos y control
  de referencias SHA de las GitHub Actions.
- Auditoría semanal configurada para los lunes a las 06:00 UTC y ejecución manual disponible.

Controles no implementados o pendientes:

- Revisión documentada de los hallazgos reales de Semgrep y Dependency Review.
- required checks, protección de ramas, `CODEOWNERS` y approval gates.
- Autenticación y autorización de la API.
- Pruebas HTTP/UI del rechazo de contenido inválido y de persistencia real; las unitarias usan
  dobles y no ejecutan SQL.

## Pruebas automatizadas y CI

La línea base usa PHP nativo, sin Composer, PHPUnit ni dependencias externas.

- `tests/run.php`: ejecuta los casos de `tests/unit/`, muestra requisito, entrada, esperado y
  obtenido, elimina resultados previos y escribe `tests/results/latest.json` con `run_id`,
  `generated_at` y el estado de cada prueba.
- `tests/bootstrap.php`: utilidades de aserción y carga de las clases bajo prueba.
- `tests/unit/ReplyServiceTest.php`: validación de respuestas con dobles de repositorio, incluidos
  espacios Unicode y NBSP.
- `tests/unit/CommentInputValidatorTest.php`: fronteras de longitud ASCII y multibyte, espacios
  Unicode, UTF-8 inválido y entradas incompletas del validador de comentarios.
- `tests/unit/CommentValidationRegressionTest.php`: regresiones `REG-001` a `REG-004` del defecto
  de `api/comments.php`.
- `tests/unit/ConfigurationTest.php`: configuración por variables de entorno sintéticas, rechazo
  controlado y ausencia de valores privilegiados.
- `tests/unit/WorkflowSecurityTest.php`: verifica que los gates de seguridad estén definidos de
  forma bloqueante, con versiones y referencias inmutables; no sustituye su ejecución remota.
- `tests/spec-map.json`: mapa entre requisitos y pruebas, con evidencia manual complementaria
  cuando corresponde.
- `tests/spec-coverage.php`: valida el mapa contra la ejecución real; rechaza resultados obsoletos
  (por defecto mayores a 3600 s), sin `run_id`, provenientes del self-check o con pruebas del
  catálogo sin ejecutar.

Comandos locales:

```powershell
php tests/run.php
php tests/spec-coverage.php
php tests/run.php --self-check
```

`tests/run.php` termina con código 0 solo si todas las pruebas ejecutadas pasan; termina con un
código distinto de cero si alguna falla o si no se ejecutó ninguna. `--self-check` agrega un fallo
sintético para verificar que el runner detecta FAIL y no introduce defectos persistentes en la
aplicación.

El workflow `.github/workflows/ci.yml` se dispara con `pull_request` y `push` hacia `main`, permite
`workflow_dispatch` y programa una auditoría los lunes a las 06:00 UTC. `quality` y
`spec-coverage` conservan el comportamiento de Fase 1.1. Los jobs nuevos son:

- `sast`: Semgrep Community Edition 1.188.0, imagen oficial fijada por digest, reglas oficiales de
  PHP, JavaScript, SQLi, XSS y OWASP, métricas desactivadas y `--error` bloqueante. Los packs del
  registro oficial son mutables; el motor y la imagen sí están fijados.
- `secrets`: Gitleaks 8.30.1 descargado desde el release oficial y validado con SHA-256; usa
  `fetch-depth: 0`, `gitleaks git` y `gitleaks dir`, redacción completa y salida no cero ante
  hallazgos. No publica reportes con posibles credenciales.
- `dependencies`: detecta archivos de dependencias de aplicación nuevos, exige actualizar el gate
  antes de aprobarlos, verifica SHA completos para las GitHub Actions y ejecuta Dependency Review
  v5.0.1 solo en pull requests. El umbral `high` bloquea vulnerabilidades altas y críticas por su
  impacto potencial; las severidades inferiores quedan informadas sin convertirse en un bypass.

Actualmente no hay `composer.json`, `composer.lock`, `package.json` ni `package-lock.json` de
aplicación. Esta ausencia no equivale a una auditoría SCA satisfactoria. La API pública de GitHub
confirmó que el dependency graph está disponible y devolvió un SBOM con un único paquete raíz, sin
dependencias de aplicación. Un error posterior de permisos o del servicio no se oculta. Las
dependencias del workflow se controlan mediante SHA completo y revisión humana.

> El usuario informó cinco checks remotos aprobados de cinco, ruleset activo y environments
> `staging`/`production` creados. Esa configuración remota no fue revalidada por el agente en esta
> fase. `schedule` y `workflow_dispatch` requieren que el workflow esté disponible en la rama
> principal para su funcionamiento habitual.

## Trazabilidad del curso

El inventario completo está en [`docs/trazabilidad-del-curso.md`](docs/trazabilidad-del-curso.md).

| Semana | Actividad | Estado real | Evidencia |
|---|---|---|---|
| 1 | Proyecto base | Completada | Commit base `aa9d205` |
| 2–5 | Actividades intermedias | Sin evidencia en este repositorio | No disponible |
| 6 | Revalidación F-RES-001 / CA-1 | Completada | [Semana 6](docs/evidencias/semana-06/) |
| 7 | MCP MySQL y controles de seguridad | Completada | [Semana 7](docs/evidencias/semana-07/) |
| 8 | Skill de validación de datos | Artefacto disponible; ejecución no documentada | [Skill](.opencode/skills/validacion-datos/SKILL.md) |
| 9 | Preparación multiagente | Evidencia estructural (commit, ramas y worktrees) | Commit `a6f6eb5` |
| 10 | Memoria y Human in the Loop | Completada | [Semana 10](docs/evidencias/semana-10/) |
| 11 | Organización, documentación, auditorías y quality gates | Fases 1–3 publicadas; corrección de validación de Fase 4 local | [Semana 11](docs/evidencias/semana-11/) |
| 12 | Defensa | Pendiente | No disponible |

## Documentos relacionados

- [Requisitos](spec-001-publicar-comentarios/requirements.md)
- [Diseño](spec-001-publicar-comentarios/desing.md)
- [Trazabilidad del curso](docs/trazabilidad-del-curso.md)
- [Evidencia Semana 6](docs/evidencias/semana-06/)
- [Evidencia Semana 7](docs/evidencias/semana-07/)
- [Evidencia Semana 10](docs/evidencias/semana-10/)
- [Protocolo de memoria MEM-01](AGENTS.md)
- [Skill de validación de datos](.opencode/skills/validacion-datos/SKILL.md)

## Limitaciones y próximos pasos

Limitaciones funcionales conocidas:

- La validación de contenido de comentarios y respuestas fue corregida (RN-001/RN-002), pero no
  existe una prueba HTTP ni SQL real que demuestre el rechazo extremo a extremo.
- Imágenes y denuncias solo tienen andamiaje estructural.
- La API no tiene autenticación ni autorización; el endpoint de eliminación y la configuración
  CORS deben revisarse antes de un uso real.
- La línea base de pruebas usa dobles y no demuestra persistencia real. Los cinco checks remotos
  fueron informados por el usuario, pero el agente no revalidó cada ejecución en esta fase.
- Semgrep y Dependency Review no están disponibles localmente y no se instalaron herramientas
  adicionales. Un SAST exitoso no demuestra ausencia de fallos de autorización.
- No hay evidencia completa de ejecución de las semanas 2–5, 8 y 9.
- El archivo de diseño se llama `desing.md` por compatibilidad histórica; no se renombra en esta
  fase.

Próximos pasos:

1. Agregar pruebas HTTP del rechazo de contenido inválido y una verificación de persistencia real.
2. Implementar imágenes y denuncias según la especificación.
3. Revisar la evidencia remota disponible y los hallazgos reales de Semgrep y Dependency Review sin
   desactivar controles.
4. Configurar protección de ramas, required checks y approval gates en el fork personal.
5. Incorporar manifiestos, lockfiles y auditoría efectiva antes de aceptar dependencias de
   aplicación futuras.
6. Completar la evidencia de la Semana 11 y preparar la defensa de la Semana 12.

---

Trayecto: Arquitectos de Orquestación e Ingeniería en IA.
