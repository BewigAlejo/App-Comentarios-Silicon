# design.md — App de Comentarios

<!-- Alumno: Bewig Alejo -->
<!-- requirements.md de referencia: specs/001-publicar-comentarios/requirements.md -->

<!-- corregido por: devolución general — en requirements.md se unificó el mínimo de longitud de los comentarios en 3 caracteres, dejando consistentes RN-001 y sus criterios de aceptación. -->

<!-- corregido por: devolución general — en requirements.md se corrigió la nomenclatura de las features: F-COM-002 quedó reservada para Listar comentarios y la feature de imágenes se identificó como F-COM-003. -->


## 1. Arquitectura general

La aplicación se organizará mediante una arquitectura cliente-servidor simple. La interfaz permitirá al lector publicar y consultar comentarios, responderlos, adjuntar imágenes y realizar denuncias. Las solicitudes serán recibidas por una capa de aplicación encargada de validar las reglas definidas en requirements.md y coordinar la persistencia de la información. Los comentarios, respuestas y denuncias se almacenarán como información estructurada, mientras que las imágenes se administrarán mediante un mecanismo de almacenamiento de archivos asociado a los comentarios correspondientes.


## 2. Decisiones técnicas (ADR)

### D-01 — Las validaciones obligatorias se realizan en el servidor

- Contexto: Los requisitos establecen restricciones que deben cumplirse siempre, como la longitud del contenido, la prohibición de textos vacíos y las restricciones de formato y tamaño de las imágenes. Si estas validaciones se realizaran únicamente en la interfaz, podrían ser omitidas por otro cliente que interactúe directamente con el sistema.
- Decisión: Las reglas obligatorias serán validadas en el servidor antes de realizar cualquier persistencia. La interfaz podrá realizar validaciones anticipadas para informar al usuario, pero la validación del servidor determinará si la operación es aceptada.
- Alternativas consideradas: Realizar las validaciones únicamente en la interfaz o delegar todas las validaciones exclusivamente al mecanismo de persistencia.
- Justificación: Validar solamente en la interfaz permitiría evitar las restricciones utilizando otro cliente. Delegar toda la validación a la persistencia dificultaría informar de manera clara el motivo de un rechazo. La validación en el servidor permite aplicar las mismas reglas independientemente del cliente utilizado.
- Requisito relacionado: F-RES-001 · CA-2, CA-3 y CA-4; F-COM-003 · CA-3, CA-4 y CA-5.


### D-02 — Las respuestas se relacionan únicamente con comentarios principales

- Contexto: El requirements.md establece que las respuestas poseen un único nivel de profundidad y que una respuesta no puede recibir nuevas respuestas.
- Decisión: Cada respuesta se asociará directamente con un comentario principal y no se permitirá asociar una respuesta con otra respuesta.
- Alternativas consideradas: Utilizar una estructura recursiva en la que tanto los comentarios como las respuestas pudieran recibir nuevas respuestas, permitiendo varios niveles de conversación.
- Justificación: Una estructura recursiva permitiría conversaciones anidadas, pero agregaría una complejidad que los requisitos actuales no necesitan y permitiría estados contrarios al límite de profundidad establecido.
- Requisito relacionado: F-RES-001 · CA-1 y CA-5.


### D-03 — Las imágenes se almacenan separadas de los datos estructurados

- Contexto: Los comentarios pueden incluir una imagen y es necesario conservar la relación entre esa imagen y el comentario correspondiente sin mezclar innecesariamente archivos binarios con los datos estructurados de la aplicación.
- Decisión: Las imágenes se conservarán mediante un mecanismo destinado al almacenamiento de archivos, mientras que los datos del comentario mantendrán la referencia necesaria para relacionar cada imagen con su comentario.
- Alternativas consideradas: Guardar directamente el contenido binario de la imagen junto con los datos estructurados del comentario o representar la imagen como texto dentro del propio comentario.
- Justificación: Separar los archivos de los datos estructurados mantiene diferenciadas las responsabilidades de almacenamiento y evita aumentar innecesariamente el volumen de las operaciones habituales sobre comentarios. Como contrapartida, el sistema deberá conservar correctamente la asociación entre el comentario y su imagen.
- Requisito relacionado: F-COM-003 · CA-1, CA-3, CA-4 y CA-6.


### D-04 — La publicación de un comentario con imagen se trata como una operación completa

- Contexto: Los requisitos permiten publicar un comentario acompañado de una imagen, pero también establecen que determinados errores en el texto o en la imagen deben impedir la publicación. Es necesario definir qué sucede si una parte de la operación es válida y la otra no.
- Decisión: El comentario y su imagen serán tratados como una única operación desde el punto de vista de la publicación. Solo se confirmará la publicación cuando el texto y la imagen, si existe, hayan superado todas las validaciones correspondientes.
- Alternativas consideradas: Guardar primero el comentario y posteriormente intentar guardar la imagen, o permitir que el comentario quede publicado aunque falle el procesamiento de la imagen.
- Justificación: Las alternativas podrían generar estados parciales, por ejemplo un comentario publicado sin la imagen que el lector intentó adjuntar. Tratar ambos elementos como una operación completa evita inconsistencias y mantiene el comportamiento definido en los criterios de aceptación.
- Requisito relacionado: F-COM-003 · CA-1, CA-3, CA-4 y CA-5.


### D-05 — Las denuncias se registran independientemente del comentario denunciado

- Contexto: Cuando un lector denuncia un comentario, el requirements.md establece que la denuncia debe quedar asociada a ese comentario pero que no debe eliminarlo ni ocultarlo automáticamente.
- Decisión: Cada denuncia se almacenará como información independiente relacionada con el comentario denunciado. Registrar una denuncia no modificará automáticamente la existencia ni la visibilidad del comentario.
- Alternativas consideradas: Ocultar automáticamente el comentario cuando recibe una denuncia, modificar su estado inmediatamente o eliminarlo al momento de realizar la denuncia.
- Justificación: Mantener la denuncia separada del comentario permite registrar el hecho para una futura revisión sin introducir consecuencias que los requisitos actuales no establecen. También evita que una denuncia individual provoque automáticamente la eliminación u ocultamiento del contenido.
- Requisito relacionado: F-DEN-001 · CA-1, CA-4 y CA-5.


### D-06 — Los motivos de denuncia se manejan como un conjunto limitado de valores

- Contexto: El requirements.md establece un conjunto específico de motivos permitidos para denunciar un comentario. El sistema debe impedir que se registren motivos diferentes a los definidos.
- Decisión: Los motivos de denuncia serán tratados como un conjunto limitado de valores válidos y serán verificados antes de registrar la denuncia.
- Alternativas consideradas: Permitir que el lector escriba libremente cualquier motivo o aceptar cualquier valor enviado desde la interfaz.
- Justificación: Utilizar un conjunto limitado mantiene consistencia entre las denuncias y permite que puedan ser consultadas o clasificadas de manera uniforme. El texto libre podría generar múltiples formas de representar un mismo motivo.
- Requisito relacionado: F-DEN-001 · CA-2 y CA-3.


## 3. Estructura de módulos

- Módulo de comentarios — recibe y valida las solicitudes de publicación de comentarios y coordina su registro.
- Módulo de respuestas — valida y registra las respuestas, asociándolas exclusivamente con comentarios principales.
- Módulo de imágenes — valida las restricciones de las imágenes, administra su almacenamiento y mantiene su asociación con el comentario correspondiente.
- Módulo de denuncias — valida el motivo seleccionado y registra cada denuncia asociada con el comentario correspondiente sin modificar automáticamente su visibilidad.
- Módulo de persistencia — administra el almacenamiento estructurado de comentarios, respuestas, asociaciones y denuncias.
- Módulo de consulta y orden — recupera los comentarios y la información relacionada necesaria para presentarlos según las reglas definidas en requirements.md.


## 4. Fuera de alcance técnico

- Respuestas recursivas con múltiples niveles de profundidad — se descartó porque el requirements.md establece un único nivel de respuestas y soportar conversaciones arbitrariamente anidadas agregaría complejidad que no responde a los requisitos actuales.
- Moderación automática a partir de una denuncia — se descartó porque los requisitos establecen que denunciar un comentario no provoca automáticamente su eliminación ni su ocultamiento.
- Almacenamiento de imágenes codificadas dentro de los datos estructurados del comentario — se descartó porque aumentaría innecesariamente el tamaño de esos datos y mezclaría la responsabilidad de almacenar información estructurada con la de administrar archivos.


## 5. Dudas técnicas pendientes

- ¿Qué mecanismo concreto de almacenamiento de archivos se utilizará para las imágenes: almacenamiento local del servidor o un servicio externo destinado a archivos?
- ¿Debe impedirse que un mismo lector denuncie varias veces el mismo comentario? El requirements.md actual no establece esta regla ni define un mecanismo de identificación que permita reconocer de manera inequívoca al lector.
- ¿Qué tratamiento deberá recibir una imagen almacenada si en una versión futura se incorpora la eliminación de comentarios? Los requisitos actuales no definen todavía la eliminación de comentarios con imágenes asociadas.