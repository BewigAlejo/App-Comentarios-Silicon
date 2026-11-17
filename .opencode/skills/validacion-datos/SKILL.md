---
name: validacion-datos
description: "Revisa la implementación del modelo de datos de la App de Comentarios contra requirements.md y design.md. Usar al crear, modificar o auditar código de backend o persistencia de comentarios, respuestas y denuncias; no usar para cambios solo visuales ni resúmenes."
---

# Validación de datos — App de Comentarios

## Cuándo aplicar

- Se va a implementar, modificar o auditar código que recibe, valida, almacena o consulta comentarios, respuestas o denuncias.
- Se necesita comprobar que campos y validaciones de ese código coincidan con los requisitos y el diseño vigentes.

## Procedimiento

1. Localizar y leer la versión vigente de `requirements.md`, `design.md` y `AGENTS.md`. Buscar primero en `specs/001-publicar-comentarios/` y, si allí no están, localizar sus rutas reales. No inventar rutas ni campos.
2. Identificar la funcionalidad afectada y sus criterios de aceptación concretos. Tratar las reglas de negocio y decisiones del diseño como fuentes de verdad, en vez de duplicarlas en este Skill.
3. Inspeccionar el código relevante de backend y persistencia. Distinguir claramente lo comprobado en código de lo que solo está documentado en la especificación.
4. Si hace falta inspeccionar MySQL, utilizar `mysql-readonly` exclusivamente para consultas de lectura. Confirmar la base y la cuenta activa; no ejecutar operaciones de escritura o de cambio de esquema.
5. Comparar campos, relaciones y controles del backend con las reglas aplicables. Revisar especialmente las validaciones en el servidor (D-01), los límites de respuestas (D-02), la asociación de imágenes (D-03/D-04) y el registro de denuncias (D-05/D-06), **solo cuando afecten la tarea**.
6. Informar cada hallazgo con: requisito o decisión de origen, archivo o tabla examinada, evidencia concreta, clasificación (cumple / incumple / no verificado) y acción sugerida. No llamar "falta" a una validación sin revisar su implementación.
7. Si la tarea pide cambiar código, proponer la modificación mínima consistente con la especificación y solicitar autorización antes de realizar cambios destructivos o migraciones. Si la tarea es una auditoría, no modificar archivos ni datos.
8. Cuando haya tests disponibles, ejecutar los aplicables y adjuntar comando y salida. Si no los hay o no se ejecutaron, indicarlo expresamente.

## Ejemplo del proyecto

Tarea: «Revisá si el endpoint que guarda respuestas cumple F-RES-001, sin editar archivos».

Resultado esperado: localizar el endpoint real, contrastar sus controles con los criterios CA-1 a CA-5 y el esquema `replies` (`comment_id`, `author`, `content`, `created_at`), y redactar hallazgos verificables. El hecho de que `content` sea `TEXT NOT NULL` no demuestra por sí mismo que el backend valide el rango de 3 a 500 caracteres.

## Criterio de salida

- Se identificaron la funcionalidad, los requisitos y los archivos o tablas efectivamente revisados.
- Los hallazgos están respaldados por evidencia, y los aspectos no inspeccionados figuran como «no verificado».
- No se modificaron datos o estructuras sin autorización.
- El informe indica pruebas realizadas y pendientes.

## Cuándo NO aplicar

- Cambios exclusivamente visuales, como el color de un botón o el espaciado CSS.
- Pedidos de síntesis de discusiones o hilos.
- Evaluación del contenido ofensivo de un comentario como tarea de moderación.
- Consultas generales que no involucran modelo de datos ni backend.
