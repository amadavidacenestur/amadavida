# Catálogo clínico de actividades

El seeder carga 18 actividades maestras de psicología y psicorrehabilitación. El equipo clínico de Amada Vida puede revisar los contenidos y decidir cuándo asignarlos según el plan de atención de cada paciente.

- Los administradores crean y versionan actividades maestras. Los profesionales pueden consultarlas y asignarlas a sus pacientes, además de crear y editar sus propias actividades privadas.
- Cada edición crea una versión. Las asignaciones existentes conservan sus instrucciones y archivos. El paciente recibe las instrucciones destinadas a él. El objetivo clínico, las observaciones y las contraindicaciones se consultan desde la vista profesional.
- Las actividades previas conservan su categoría y descripción originales. Al editarlas se puede incorporar la taxonomía del catálogo y completar los campos clínicos.
- La asignación se prepara en una página propia. Los ajustes comunes se aplican al lote y cada actividad puede tener sus propias fechas, frecuencia e indicaciones adicionales.
- Los protocolos conservan la versión exacta de cada actividad. Cada semana empieza siete días después de la anterior y su entrega vence al sexto día desde el inicio. El paciente puede consultar las próximas actividades y registrar avances desde el inicio de cada una.
- Las categorías estructuradas se almacenan con guiones bajos. Los registros antiguos de texto libre conservan la categoría que ya tenían.

Desde `apps/platform`, ejecutar `php artisan migrate` y `php artisan db:seed --class=DefaultActivityCatalogSeeder`. Repetir el seeder conserva los registros existentes y sus versiones. Los datos iniciales están en `database/data/default_activities.json`.

La tabla pagina y calcula sus filtros en Laravel. La selección múltiple se aplica a la página visible. El profesional puede reutilizar su selección en un protocolo privado con semanas de inicio. Duplicar una actividad crea una copia propia. Eliminar la retira del catálogo y conserva las asignaciones emitidas.

## Referencias para el contenido inicial

- Regulación emocional, respiración y atención al presente. [Guía de la OPS y OMS sobre estrés](https://www.paho.org/en/documents/doing-what-matters-times-stress-illustrated-guide), [ejercicio de respiración del NHS](https://www.nhs.uk/mental-health/self-help/guides-tools-and-activities/breathing-exercises-for-stress/).
- Reestructuración cognitiva y prevención de recaídas. [Registro de pensamientos del NHS](https://www.nhs.uk/every-mind-matters/mental-wellbeing-tips/self-help-cbt-techniques/thought-record/), [plan de mantenimiento del NHS](https://www.nhs.uk/every-mind-matters/mental-wellbeing-tips/self-help-cbt-techniques/staying-on-top-of-things/).
- Rehabilitación neuropsicológica y actividades de la vida diaria. [Guía de rehabilitación de NICE](https://www.nice.org.uk/guidance/ng252/chapter/Rehabilitation-to-maintain-improve-or-support-function).
- Habilidades sociales. [Recursos de comunicación asertiva de HealthyWA](https://www.health.wa.gov.au/sitecore/content/Healthy-WA/Articles/A_E/Assertive-communication).
