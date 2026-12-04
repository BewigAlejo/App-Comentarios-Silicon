# Tareas verificables — spec-002-seguridad

Cada tarea se considera completada solo cuando su verificación puede reproducirse y queda
registrada como evidencia. El estado refleja la evidencia disponible al cierre de la Fase 4.

| Tarea | Requisito | Descripción | Verificación de cierre | Estado |
|---|---|---|---|---|
| T-SEC-001 | SEC-001 | Corregir `api/comments.php` para validar contenido no vacío, no solo espacios y longitud 3–500 en caracteres Unicode, reutilizando la medición de `ReplyService` o una equivalente. | Pruebas `REG-001` a `REG-004` y `VAL-001` a `VAL-011` en verde; lint, runner y trazabilidad en verde; prueba HTTP real pendiente. | Corregido en el validador y cubierto por pruebas; rechazo HTTP/SQL extremo a extremo pendiente |
| T-SEC-002 | SEC-002 | Denegar o proteger la operación `DELETE` de comentarios mientras el borrado esté fuera de alcance. | Prueba que verifique que `DELETE` sin autorización no elimina datos y responde con rechazo. | Pendiente de implementación |
| T-SEC-003 | SEC-003 | Sustituir `Access-Control-Allow-Origin: *` por una lista de orígenes configurada. | Prueba de cabeceras para origen permitido y origen no permitido. | Pendiente de implementación |
| T-SEC-004 | SEC-004 | Mantener la configuración por variables de entorno y verificar que no existan credenciales embebidas ni valores privilegiados por defecto. | `CFG-001`, `CFG-002`, `CFG-003`, `WF-001` y `WF-004` en verde; Gitleaks local; job `secrets` ejecutado remotamente y requerido antes del merge. | Parcial: configuración y Gitleaks local verificados; job `secrets` implementado; ejecución remota y protección de rama pendientes |
| T-SEC-005 | SEC-005 | Implementar validaciones de servidor para imágenes: MIME real, extensión, tamaño máximo y contenido, con almacenamiento separado. | Pruebas automatizadas de imágenes válidas e inválidas y revisión de la asociación con el comentario. | Pendiente de implementación (solo andamiaje) |
| T-SEC-006 | SEC-006 | Documentar y automatizar la revisión de dependencias antes de incorporar paquetes. | `WF-002`, `WF-003` y `WF-004` en verde; Dependency Review remoto sobre un PR con cambios de dependencias; manifiesto, lockfile y auditoría efectiva cuando corresponda. | Parcial: Dependency Review, detección de manifiestos y SHA pins implementados; sin dependencias de aplicación; ejecución remota y protección de rama pendientes |
| T-SEC-007 | SEC-007 | Definir revisión humana obligatoria para workflows, pruebas y configuración sensible. | Revisión registrada en el pull request; en fase posterior, revisores obligatorios y protección de rama. | Pendiente de implementación (sin CODEOWNERS ni protección de rama) |

## Notas de ejecución

- T-SEC-004 conserva evidencia local; el job `secrets` está implementado, pero su ejecución remota
  y obligatoriedad siguen pendientes.
- T-SEC-006 no se considera satisfecho: la API pública confirmó el dependency graph disponible con
  un único paquete raíz, pero Dependency Review requiere un pull request y no fue ejecutado; un
  inventario vacío no equivale a una auditoría SCA ejecutada.
- Semgrep y Dependency Review no se ejecutaron localmente porque no están disponibles como
  herramientas locales y no se instalaron dependencias adicionales.
- T-SEC-001 queda corregida en los validadores y cubierta por pruebas, pero no se declara completa
  porque no existe una prueba HTTP ni de persistencia real del rechazo.
- T-SEC-002 y T-SEC-003 no se corrigen en esta fase por restricciones explícitas del alcance. Se
  registran como brechas declaradas y no como controles existentes.
- Las tareas pendientes no bloquean la línea base de trazabilidad, pero sí deben resolverse antes de
  considerar la aplicación publicable.
