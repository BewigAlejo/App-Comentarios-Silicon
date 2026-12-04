### 4 Reglas de negocio
RN-001. El contenido textual de un comentario o respuesta debe tener entre 3 y 500 caracteres.

RN-002. No se guardan comentarios ni respuestas cuyo contenido textual esté vacío o contenga únicamente espacios.

RN-003. Todo comentario y toda respuesta registra un autor y su fecha y hora de creación.

RN-004. Las respuestas tienen un único nivel de profundidad: una respuesta pertenece a un comentario principal y no puede recibir respuestas propias.

RN-005. Un comentario puede publicarse sin imagen o con una única imagen adjunta.

RN-006. La incorporación de una imagen no reemplaza al contenido textual: todo comentario debe contener un texto válido según RN-001 y RN-002.

RN-007. Las imágenes adjuntas a comentarios solo pueden ser de formato JPG, JPEG, PNG o WEBP y no pueden superar los 5 MB.

RN-008. Una imagen adjunta pertenece exclusivamente al comentario con el que fue publicada.

RN-009. Cualquier lector puede denunciar un comentario publicado.

RN-010. Toda denuncia debe estar asociada exactamente a un comentario existente.

RN-011. Una denuncia no elimina ni oculta automáticamente el comentario denunciado.

RN-012. Una denuncia debe indicar uno de los siguientes motivos: contenido ofensivo, spam, acoso o contenido inapropiado.

### Features 

F-RES-001: Responder a un comentario

Historia de usuario:
Como lector, quiero responder a un comentario existente, para aportar información u opinión específicamente relacionada con lo expresado por otra persona.

Criterios de aceptación

CA-1 — Respuesta válida
Dado que existe un comentario y el lector ingresa una respuesta con un texto de entre 3 y 500 caracteres,
cuando envía la respuesta,
entonces la respuesta se guarda asociada al comentario seleccionado y se muestra debajo de ese comentario con su autor y fecha de creación.

CA-2 — Respuesta que supera el límite
Dado que el lector ingresa una respuesta de más de 500 caracteres,
cuando intenta enviarla,
entonces el sistema rechaza la respuesta, no guarda ningún contenido y muestra el mensaje "La respuesta no puede superar los 500 caracteres".

CA-3 — Respuesta vacía
Dado que el campo de respuesta está vacío o contiene únicamente espacios,
cuando el lector intenta enviarla,
entonces el sistema rechaza la respuesta y no guarda ningún contenido.

CA-4 — Respuesta menor al mínimo permitido
Dado que el lector ingresa una respuesta de menos de 3 caracteres,
cuando intenta enviarla,
entonces el sistema rechaza la respuesta y no guarda ningún contenido.

CA-5 — Profundidad máxima
Dado que existe una respuesta asociada a un comentario,
cuando el lector visualiza dicha respuesta,
entonces no existe la posibilidad de responder directamente a esa respuesta.

Fuera de alcance de esta feature: editar, eliminar, reaccionar o responder a una respuesta existente.

F-COM-003: Adjuntar una imagen a un comentario

Historia de usuario:
Como lector, quiero adjuntar una imagen a mi comentario además del texto, para complementar visualmente la información u opinión que quiero publicar.

Criterios de aceptación

CA-1 — Comentario con imagen válida
Dado que el lector ingresó un comentario de entre 3 y 500 caracteres y seleccionó una imagen válida en formato JPG, JPEG, PNG o WEBP de hasta 5 MB,
cuando publica el comentario,
entonces el comentario se guarda y se muestra junto con la imagen seleccionada.

CA-2 — Comentario sin imagen
Dado que el lector ingresó un comentario textual válido y no seleccionó ninguna imagen,
cuando publica el comentario,
entonces el comentario se guarda y se muestra normalmente sin imagen.

CA-3 — Formato de imagen no permitido
Dado que el lector seleccionó un archivo cuyo formato no es JPG, JPEG, PNG ni WEBP,
cuando intenta publicar el comentario,
entonces el sistema rechaza el archivo y no publica el comentario hasta que la imagen sea eliminada o reemplazada por una imagen válida.

CA-4 — Imagen que supera el tamaño permitido
Dado que el lector seleccionó una imagen de más de 5 MB,
cuando intenta publicar el comentario,
entonces el sistema rechaza el archivo e informa que la imagen no puede superar los 5 MB.

CA-5 — Imagen sin texto
Dado que el lector seleccionó una imagen pero el contenido textual está vacío, contiene únicamente espacios o tiene menos de 3 caracteres,
cuando intenta publicar el comentario,
entonces el sistema rechaza la publicación y no guarda el comentario ni su imagen.

CA-6 — Más de una imagen
Dado que ya existe una imagen seleccionada para el comentario,
cuando el lector intenta incorporar otra imagen,
entonces el sistema mantiene como máximo una imagen asociada al comentario.

Fuera de alcance de esta feature: múltiples imágenes por comentario, videos, archivos PDF, audio, edición de imágenes y adjuntar imágenes a respuestas.

F-DEN-001: Denunciar un comentario

Historia de usuario:
Como lector, quiero denunciar un comentario que considero inapropiado, para informar que su contenido requiere revisión.

Criterios de aceptación

CA-1 — Denuncia válida
Dado que existe un comentario publicado,
cuando el lector selecciona la opción de denunciar, elige un motivo válido y confirma la denuncia,
entonces la denuncia queda registrada y asociada al comentario seleccionado y el sistema informa que fue recibida.

CA-2 — Selección del motivo
Dado que el lector inició una denuncia sobre un comentario,
cuando debe indicar el motivo,
entonces puede seleccionar entre contenido ofensivo, spam, acoso o contenido inapropiado.

CA-3 — Denuncia sin motivo
Dado que el lector inició una denuncia pero no seleccionó ningún motivo,
cuando intenta confirmarla,
entonces el sistema rechaza la denuncia, informa que debe seleccionar un motivo y no registra ninguna denuncia.

CA-4 — Conservación del comentario denunciado
Dado que una denuncia fue registrada correctamente,
cuando el lector vuelve a visualizar los comentarios,
entonces el comentario denunciado continúa visible y no se elimina ni oculta automáticamente.

CA-5 — Asociación correcta
Dado que el lector inicia una denuncia desde un comentario determinado,
cuando confirma la denuncia,
entonces esta queda asociada únicamente al comentario desde el cual fue iniciada.

Fuera de alcance de esta feature: eliminación automática del contenido denunciado, bloqueo de autores, sanciones, revisión de denuncias por un moderador y denuncias sobre respuestas.