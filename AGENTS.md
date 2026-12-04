# AGENTS.md — Protocolo general de memoria

### Protocolo de memoria — MEM-01

- Proyecto Engram: sprint-de-vibe-coding-fallido.
- Al iniciar una sesión, verificar el proyecto y buscar memorias relacionadas antes de proponer o ejecutar cambios.
- Antes de aplicar una memoria, contrastarla con requirements.md, desing.md y las instrucciones AGENTS.md aplicables.
- Guardar decisiones de diseño mediante el tipo decision.
- Guardar causas raíz de errores mediante bugfix, distinguiendo defectos abiertos de defectos corregidos.
- Guardar descubrimientos y alternativas descartadas mediante discovery.
- Cada memoria debe incluir ID de spec, qué, por qué, dónde, proyecto, fecha y evidencia.
- Utilizar rutas relativas.
- Nunca guardar secretos, credenciales ni datos personales.
- Si una memoria contradice la especificación vigente, prevalece la especificación. Informar el conflicto y proponer corregir la memoria.
- Si falla una herramienta de memoria, registrar el error y no cambiar el alcance sin autorización.
- Al finalizar una sesión, guardar un resumen con tareas realizadas, pendientes y próximos pasos.
- Las memorias no sustituyen las pruebas ni constituyen autorización para ejecutar operaciones sensibles.

## Seguridad — reglas permanentes del agente

Estas reglas complementan MEM-01 y aplican a todo cambio del repositorio:

- Utilizar consultas parametrizadas en el acceso a datos.
- Tratar toda entrada del usuario como dato no confiable.
- Validar las entradas en el servidor antes de persistir o ejecutar operaciones.
- Escapar el contenido al renderizarlo.
- No implementar operaciones destructivas sin autorización explícita.
- Nunca guardar secretos en código, memoria ni evidencias.
- Verificar procedencia y versión antes de incorporar dependencias.
- Vincular cada cambio sensible con un requisito y con pruebas.
- No modificar workflows para eludir controles.
- No utilizar credenciales ni datos de producción durante las pruebas.
- Exigir revisión humana para cambios sensibles.

> Estas instrucciones orientan al agente y al revisor humano. No constituyen, por sí solas,
> mecanismos técnicos de bloqueo: los controles ejecutables se implementan en las pruebas y en el
> workflow, y pueden fallar o quedar pendientes. Cuando exista conflicto, prevalecen
> `requirements.md`, `desing.md` y la especificación de seguridad vigente.
