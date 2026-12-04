# spec-002-seguridad — Requisitos de seguridad

## 1. Propósito y alcance

Esta especificación registra los requisitos de seguridad derivados de la auditoría inicial de la
App de Comentarios. No reemplaza ni renumera los requisitos de
`spec-001-publicar-comentarios/requirements.md`; los complementa.

El alcance de esta fase es documental y de línea base de pruebas. Los requisitos que dependen de
funcionalidades todavía no implementadas (imágenes, denuncias, autenticación) se declaran como
pendientes y no se presentan como controles existentes.

## 2. Convenciones de estado

- **Satisfecho**: existe implementación verificable y el criterio de aceptación se cumple.
- **Parcial**: el control existe solo para una parte del alcance o tiene una brecha conocida.
- **Incumplido**: existe una implementación que contradice el requisito.
- **Pendiente de implementación**: el control todavía no existe o no es exigible en el código actual.

Un estado describe la evidencia verificable disponible y no una intención futura.

### 2.1 Niveles de verificación de controles

Para evitar declarar satisfecho un control solo por estar documentado, se distinguen estos niveles:

- **Control definido**: el requisito, su alcance y su criterio de aceptación están documentados.
- **Control implementado**: existe una prueba, configuración o job ejecutable en el repositorio.
- **Control ejecutado localmente**: existe una ejecución reproducible en el entorno local.
- **Control ejecutado remotamente**: existe evidencia verificable de su ejecución en GitHub Actions.
- **Control obligatorio mediante protección de rama**: el check es requerido antes del merge.

Un control implementado puede no haber sido ejecutado todavía. Un SAST sin hallazgos tampoco
demuestra la ausencia de vulnerabilidades de autorización o de lógica de negocio.

## 3. Requisitos

### SEC-001 — Validación de contenido en el servidor

- **Identificador**: SEC-001
- **Enunciado verificable**: todo contenido textual de comentario o respuesta debe validarse en el
  servidor antes de persistirse: no vacío, no compuesto exclusivamente por espacios y con longitud
  entre 3 y 500 caracteres medidos como caracteres Unicode.
- **Criterio de aceptación**: una solicitud con contenido vacío, solo espacios, de menos de 3
  caracteres o de más de 500 caracteres se rechaza y no se persiste, con independencia de las
  validaciones de la interfaz.
- **Mecanismo de verificación**: pruebas `RES-001` a `RES-012`, `REG-001` a `REG-004` y
  `VAL-001` a `VAL-011`; inspección de `api/comments.php`; job SAST bloqueante con Semgrep para PHP,
  JavaScript, SQLi, XSS y OWASP. Las pruebas ejecutan los validadores reales, pero no realizan
  peticiones HTTP ni consultas SQL.
- **Relación con la especificación original**: RN-001, RN-002 y D-01.
- **Estado actual**: **Parcial**. `ReplyService` y `CommentInputValidator` aplican el rango 3–500
  con medición de caracteres Unicode, rechazan contenido vacío, solo espacios ASCII o Unicode
  (incluido NBSP) y entradas UTF-8 inválidas. `api/comments.php` invoca el validador compartido
  antes del `INSERT`. La validación del defecto queda corregida, pero SEC-001 sigue parcial porque
  no hay prueba HTTP ni de persistencia real y el SAST no se ejecutó en esta fase.

### SEC-002 — Operaciones destructivas autorizadas

- **Identificador**: SEC-002
- **Enunciado verificable**: toda operación destructiva, en particular la eliminación de
  comentarios, debe exigir autorización explícita. Si la operación está fuera del alcance vigente,
  el sistema debe denegarla.
- **Criterio de aceptación**: una solicitud `DELETE` sin autorización verificable no elimina datos y
  responde con un código de rechazo (por ejemplo 401, 403 o 405).
- **Mecanismo de verificación**: inspección de `api/comments.php`; prueba de regresión bloqueante en
  la fase siguiente.
- **Relación con la especificación original**: F-RES-001 declara fuera de alcance editar o eliminar;
  D-05 prohíbe la eliminación automática por una denuncia. La eliminación de comentarios no forma
  parte de las features habilitadas.
- **Estado actual**: **Incumplido**. `api/comments.php` implementa `DELETE` sin autenticación ni
  autorización. El endpoint debe denegarse o protegerse antes de considerar cumplido el requisito.

### SEC-003 — Política de orígenes permitidos

- **Identificador**: SEC-003
- **Enunciado verificable**: la API debe declarar explícitamente los orígenes autorizados para
  consumirla y no debe responder con `Access-Control-Allow-Origin: *` en un entorno publicado.
- **Criterio de aceptación**: las respuestas CORS incluyen únicamente orígenes configurados; un
  origen no autorizado no recibe una cabecera que lo habilite.
- **Mecanismo de verificación**: inspección de cabeceras en `api/comments.php` y
  `api/replies.php`; prueba automatizada de cabeceras en una fase posterior.
- **Relación con la especificación original**: auditoría inicial. No deriva de RN-001 a RN-012.
- **Estado actual**: **Incumplido**. Ambos endpoints envían `Access-Control-Allow-Origin: *`.

### SEC-004 — Configuración sin credenciales embebidas

- **Identificador**: SEC-004
- **Enunciado verificable**: la configuración no debe contener credenciales embebidas y debe obtener
  host, base, usuario y contraseña de variables de entorno.
- **Criterio de aceptación**: no hay credenciales en archivos versionados; con variables
  obligatorias ausentes la aplicación falla de forma controlada; `DB_PASS` no tiene un valor
  privilegiado predeterminado.
- **Mecanismo de verificación**: pruebas `CFG-001`, `CFG-002`, `CFG-003`, `WF-001` y `WF-004`;
  inspección de `config.php` y `.env.example`; Gitleaks local; job `secrets` bloqueante con Gitleaks
  8.30.1, checksum oficial, historial completo y árbol candidato.
- **Relación con la especificación original**: auditoría inicial. Complementa D-01 en la capa de
  configuración.
- **Estado actual**: **Parcial**. El control está definido e implementado. La configuración y
  Gitleaks fueron ejecutados localmente; el nuevo job `secrets` todavía no fue ejecutado
  remotamente y no es un required check mediante protección de rama. Por ello SEC-004 no se
  considera completamente satisfecho.

### SEC-005 — Validaciones de seguridad para imágenes

- **Identificador**: SEC-005
- **Enunciado verificable**: cuando se implemente la funcionalidad de imágenes, el servidor debe
  validar el tipo real de archivo (MIME), la extensión permitida, el tamaño máximo de 5 MB y el
  contenido, y debe almacenar los archivos separados de los datos estructurados.
- **Criterio de aceptación**: un archivo con formato no permitido, extensión falsa, contenido
  inconsistente o tamaño mayor a 5 MB se rechaza y no se asocia al comentario.
- **Mecanismo de verificación**: pruebas automatizadas de `ImageService`/`ImageStorage` cuando
  exista implementación; revisión de la asociación imagen-comentario.
- **Relación con la especificación original**: RN-005, RN-006, RN-007, RN-008, F-COM-003 CA-3 y
  CA-4, D-03 y D-04.
- **Estado actual**: **Pendiente de implementación**. `src/modules/images/` contiene solo andamiaje
  estructural, sin validaciones ni almacenamiento.

### SEC-006 — Control de dependencias nuevas

- **Identificador**: SEC-006
- **Enunciado verificable**: toda dependencia nueva debe justificarse, verificarse en procedencia y
  versión, y quedar registrada antes de incorporarse al repositorio.
- **Criterio de aceptación**: no se incorporan dependencias sin revisión documentada; no se ejecutan
  gestores de paquetes sobre manifiestos inexistentes; una nueva dependencia exige manifiesto,
  lockfile cuando corresponda y auditoría efectiva antes de aprobar el cambio.
- **Mecanismo de verificación**: pruebas `WF-002`, `WF-003` y `WF-004`; Dependency Review para pull
  requests con umbral `high`; detección bloqueante de manifiestos nuevos; referencias SHA completas
  para las dependencias de GitHub Actions.
- **Relación con la especificación original**: auditoría inicial.
- **Estado actual**: **Parcial**. El control está definido e implementado en el workflow. No hay
  `composer.json`, `composer.lock`, `package.json` ni `package-lock.json` de aplicación. Dependency
  Review no puede ejecutarse localmente, todavía no fue ejecutado remotamente y no es obligatorio
  mediante protección de rama. La API pública confirmó que el dependency graph está disponible y
  devolvió solo el paquete raíz; ese inventario vacío no constituye una auditoría SCA satisfactoria.

### SEC-007 — Revisión obligatoria de archivos sensibles del pipeline

- **Identificador**: SEC-007
- **Enunciado verificable**: los archivos sensibles del pipeline (workflows, configuración de CI,
  scripts de pruebas y configuración de seguridad) deben someterse a revisión humana antes de
  integrarse.
- **Criterio de aceptación**: todo cambio en `.github/workflows/`, `tests/` o configuración sensible
  cuenta con revisión humana registrada antes del merge.
- **Mecanismo de verificación**: revisión humana documentada; protección de ramas y revisores
  obligatorios en una fase posterior.
- **Relación con la especificación original**: auditoría inicial.
- **Estado actual**: **Pendiente de implementación**. Es un control de proceso; no existen
  `CODEOWNERS`, required checks ni protección de rama configurados en esta fase y no debe
  presentarse como bloqueo técnico activo.

## 4. Fuera de alcance de esta especificación

- Implementar autenticación, autorización, imágenes o denuncias.
- Modificar el esquema o las migraciones.
- Configurar protección de ramas, `CODEOWNERS` o required checks (fase posterior).
- Ejecutar despliegues reales.

## 5. Advertencia de alcance

Las reglas de `AGENTS.md` y esta especificación orientan al agente y al revisor humano. No
constituyen, por sí solas, mecanismos técnicos de bloqueo. Los controles ejecutables se materializan
en pruebas y en el workflow, y las brechas declaradas no deben interpretarse como cobertura
funcional completa.
