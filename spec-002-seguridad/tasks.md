# Tareas verificables — spec-002-seguridad

Cada tarea se considera completada solo cuando su verificación puede reproducirse y queda
registrada como evidencia. El estado refleja el commit base de la Semana 11.

| Tarea | Requisito | Descripción | Verificación de cierre | Estado |
|---|---|---|---|---|
| T-SEC-001 | SEC-001 | Corregir `api/comments.php` para validar contenido no vacío, no solo espacios y longitud 3–500 en caracteres Unicode, reutilizando la medición de `ReplyService` o una equivalente. | Prueba de regresión bloqueante que envíe contenido vacío, solo espacios, 2, 3, 500, 501 y multibyte al endpoint de comentarios; lint y runner en verde. | Pendiente (defecto abierto en `api/comments.php`) |
| T-SEC-002 | SEC-002 | Denegar o proteger la operación `DELETE` de comentarios mientras el borrado esté fuera de alcance. | Prueba que verifique que `DELETE` sin autorización no elimina datos y responde con rechazo. | Pendiente de implementación |
| T-SEC-003 | SEC-003 | Sustituir `Access-Control-Allow-Origin: *` por una lista de orígenes configurada. | Prueba de cabeceras para origen permitido y origen no permitido. | Pendiente de implementación |
| T-SEC-004 | SEC-004 | Mantener la configuración por variables de entorno y verificar que no existan credenciales embebidas ni valores privilegiados por defecto. | `CFG-001`, `CFG-002`, `CFG-003` en verde, Gitleaks local sin hallazgos y escaneo obligatorio de secretos en CI. | Parcial: configuración verificada localmente; escaneo obligatorio en CI pendiente |
| T-SEC-005 | SEC-005 | Implementar validaciones de servidor para imágenes: MIME real, extensión, tamaño máximo y contenido, con almacenamiento separado. | Pruebas automatizadas de imágenes válidas e inválidas y revisión de la asociación con el comentario. | Pendiente de implementación (solo andamiaje) |
| T-SEC-006 | SEC-006 | Documentar el procedimiento de revisión y registro de dependencias antes de incorporar cualquier paquete. | Inventario de dependencias y revisión registrada; ausencia de gestores sobre manifiestos inexistentes. | Pendiente de implementación |
| T-SEC-007 | SEC-007 | Definir revisión humana obligatoria para workflows, pruebas y configuración sensible. | Revisión registrada en el pull request; en fase posterior, revisores obligatorios y protección de rama. | Pendiente de implementación (control de proceso) |

## Notas de ejecución

- T-SEC-004 se verifica en esta fase con pruebas nativas y Gitleaks local. La ejecución remota del
  workflow todavía no se comprobó.
- T-SEC-001, T-SEC-002 y T-SEC-003 no se corrigen en esta fase por restricciones explícitas del
  alcance. Se registran como brechas declaradas y no como controles existentes.
- Las tareas pendientes no bloquean la línea base de trazabilidad, pero sí deben resolverse antes de
  considerar la aplicación publicable.
