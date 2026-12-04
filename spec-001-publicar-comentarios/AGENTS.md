- Validá en el servidor todas las reglas obligatorias antes de persistir información. Las validaciones de la interfaz pueden anticipar errores, pero nunca deben ser la única barrera. (origen: D-01)

- Rechazá cualquier comentario o respuesta cuyo contenido textual tenga menos de 3 o más de 500 caracteres, esté vacío o contenga únicamente espacios. (origen: RN-001 + RN-002)

- Registrá autor y fecha y hora de creación para cada comentario y cada respuesta que se guarde. (origen: RN-003)

- Asociá cada respuesta exclusivamente con un comentario principal y no permitas respuestas a otras respuestas. Mantené un único nivel de profundidad. (origen: RN-004 + D-02)

- Permití como máximo una imagen por comentario y mantené siempre contenido textual válido; una imagen nunca reemplaza al texto del comentario. (origen: RN-005 + RN-006)

- Aceptá únicamente imágenes JPG, JPEG, PNG o WEBP de hasta 5 MB y mantené cada imagen asociada exclusivamente con el comentario con el que fue publicada. (origen: RN-007 + RN-008)

- Tratá la publicación del comentario y su imagen, cuando exista, como una operación completa. No confirmes una publicación parcial si alguna de sus partes no supera las validaciones. (origen: D-04)

- Registrá cada denuncia de forma independiente y asociada exactamente con el comentario denunciado. Una denuncia no debe eliminar ni ocultar automáticamente ese comentario. (origen: RN-010 + RN-011 + D-05)

- Aceptá solamente los motivos de denuncia definidos: contenido ofensivo, spam, acoso o contenido inapropiado. Rechazá cualquier denuncia que no indique uno de esos valores. (origen: RN-012 + D-06)

- Al trabajar dentro de `src/modules/images/`, almacená los archivos de imagen separados de los datos estructurados de los comentarios y conservá únicamente la referencia necesaria para asociar cada archivo con su comentario. Esta instrucción aplica exclusivamente al módulo de imágenes. (origen: D-03)