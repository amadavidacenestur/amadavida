# Flujo de trabajo y revisión

El equipo usa Kanban para gestionar las tareas de análisis, documentación y desarrollo. El Scrum Master facilita el flujo y el seguimiento de los bloqueos.

1. Crear una issue en el repositorio para cada tarea de gestión o implementación. Registrar el resultado esperado, los criterios de aceptación, el tipo y las etiquetas. En el tablero, completar prioridad, tamaño, estimación en horas y fecha de inicio acordada.
2. El líder y el equipo confirman quién toma la issue y cuándo. Moverla a **In progress** al comenzar.
3. Crear una rama desde `main` actualizada. Para documentación, usar un nombre como `docs/6-gestion-proyecto`. Guardar los entregables de gestión en Markdown dentro de `docs/`.
4. Abrir un pull request hacia `main`, enlazar la issue, describir con claridad los cambios y explicar cómo se verificaron. Cada PR debe actualizar el [changelog del proyecto](../CHANGELOG.md). Mover la issue a **In review** al solicitar revisión.
5. Otro integrante revisa el PR frente a los criterios de aceptación. Tras resolver las observaciones y contar con aprobación, una persona con permisos puede fusionarlo. Completar la issue y verificar su estado en el tablero.
6. Si el cambio requiere validación de Amada Vida, registrar el resultado y la versión revisada en el documento de levantamiento.

El repositorio es público. Los materiales originales del cliente, las evidencias con datos personales y los documentos firmados se conservan en el espacio privado del equipo. En GitHub se registra el resultado de la revisión sin adjuntar esos materiales.

## Código y textos de la interfaz

Escribir en inglés el código, los nombres de archivos y los identificadores internos. Los textos visibles para el usuario final se escriben en español.

## Verificación de la plataforma

Después de cada cambio, ejecutar `composer ci:check` desde `apps/platform`. El script comprueba el frontend, los tipos de Vue, el formato de PHP y las pruebas de Laravel. Corregir los fallos y repetir el chequeo completo antes de confirmar los cambios o pasar a revisión.

## Commits

Cada commit debe ser semántico, atómico y escrito en español. Usar el formato `tipo(ámbito opcional): descripción`. El tipo se expresa con los prefijos convencionales `feat`, `fix`, `docs`, `refactor`, `test` o `chore`. El resumen y el cuerpo, cuando corresponda, se escriben en español.

Un commit atómico contiene un solo cambio lógico y se puede revisar o revertir por separado. Antes de confirmarlo, revisar los archivos preparados para incluir únicamente los que correspondan al cambio.

Ejemplos de mensajes:

- `feat(landing): mostrar los servicios de Amada Vida`
- `fix(landing): corregir el desbordamiento en celulares`
- `docs(gestion): documentar el flujo de revisión`

## Versionamiento semántico

Las versiones del software usan el formato `MAJOR.MINOR.PATCH`, por ejemplo `1.2.3`.

| Componente | Cuándo aumentar | Ejemplo |
| --- | --- | --- |
| MAJOR | Cambios incompatibles con la versión anterior. Reiniciar MINOR y PATCH a cero. | `1.2.3` → `2.0.0` |
| MINOR | Funcionalidad nueva compatible con la versión anterior. Reiniciar PATCH a cero. | `1.2.3` → `1.3.0` |
| PATCH | Correcciones compatibles con la versión anterior. | `1.2.3` → `1.2.4` |

Cada PR añade una entrada en **Sin publicar** con el cambio y la referencia a la issue cuando exista. Al preparar una publicación, se asignan la versión y la fecha a las entradas que se entregan. La versión del software se gestiona de forma independiente de la versión del documento de levantamiento.
