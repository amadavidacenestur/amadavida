# Levantamiento de requerimientos y propuesta inicial

**Fase 1 de análisis y diseño. Versión 0.1 en preparación.** La estructura cubre los 23 apartados de la plantilla de la instructora. Los acuerdos y datos faltantes se completarán con las personas que ejecutan o aprueban cada proceso.

## 1. Portada e identificación

Proyecto Amada Vida. Instituto Superior Tecnológico CENESTUR, carrera de Desarrollo de Software, materia Implementación de Software. La instructora es la Ing. Gabriela Guaman. La fecha de entrega indicada es el lunes 7 de noviembre. El código del proyecto es `PRYAV202611`, que identifica el proyecto Amada Vida de noviembre de 2026. Ver [equipo](equipo-y-roles.md).

| Versión | Cambio | Autoría | Estado |
| --- | --- | --- | --- |
| 0.1 | Estructura inicial según la plantilla | Equipo del proyecto | Borrador |

## 2. Datos del cliente y responsables

Amada Vida, marca de salud mental con atención en línea y presencial en Quito. Queda por confirmar quién aprueba el documento, quién responde consultas y qué datos institucionales se incluirán en la copia de trabajo.

## 3. Antecedentes y contexto

Amada Vida cuenta con un sitio público de servicios y referencias de agendamiento. Las fuentes del análisis incluyen las reuniones, las capturas del sitio, el manual de marca, los formularios y los audios entregados por el cliente.

## 4. Problema o necesidad identificada

Amada Vida coordina su operación mediante tareas manuales y herramientas separadas. Esto dificulta que el personal autorizado tenga una visión actualizada de la agenda, los pagos y el seguimiento de cada paciente. La necesidad es unificar el seguimiento operativo y clínico para que el equipo pueda consultar el estado de las citas, los cobros y la atención desde un lugar común, con acceso según su función.

| Código | Situación actual | Impacto operativo | Fuente |
| --- | --- | --- | --- |
| P-01 | El sitio indica WhatsApp como canal inicial de contacto y los apuntes mencionan un calendario de agendamiento. Los formatos de consentimiento indican pago previo. | Para coordinar una cita, el personal necesita relacionar la solicitud con la disponibilidad y la verificación del pago. | Capturas del sitio, apuntes de reunión y formatos de consentimiento. |
| P-02 | El levantamiento identifica historias clínicas, notas de evolución, actividades terapéuticas y consentimientos como información que debe poder gestionarse por paciente. | La operación dispersa dificulta consultar el estado del seguimiento clínico y saber qué actividades o aceptaciones están pendientes. | Apuntes de reunión, formato de historia clínica y consentimientos. |
| P-03 | El cliente solicita gestionar las finanzas de la operación y automatizar los recordatorios de paquetes mensuales. | El equipo necesita relacionar los cobros con las citas y los paquetes para identificar pendientes y dar seguimiento a los avisos. | Apuntes de reunión y consentimiento infantojuvenil. |

El problema afecta al personal que coordina citas, verifica pagos y realiza el seguimiento clínico. Queda por confirmar con Amada Vida qué herramientas usa en cada paso, con qué frecuencia debe consultar varias fuentes y qué impacto tiene esa dispersión en el tiempo de trabajo.

## 5. Justificación

Validar cómo se medirá si la página facilita la consulta de servicios y, en una entrega posterior, el acceso al agendamiento.

## 6. Objetivos

Publicar la página de Amada Vida para dar a conocer sus servicios. En una entrega posterior, facilitar la solicitud de citas y gestionar la disponibilidad mediante un calendario del sistema. Definir indicadores por objetivo.

## 7. Alcance

La primera entrega incluye la landing y el botón provisional deshabilitado. El calendario, la verificación de pagos y los módulos internos corresponden al sistema web posterior. Amada Vida manifestó su disposición a contratar alojamiento y dominio.

## 8. Actores y usuarios

Potenciales pacientes, personal autorizado de Amada Vida, responsable que aprueba el contenido y equipo de implementación. Confirmar nombres y responsabilidades con la clienta.

## 9. Procesos actuales AS IS

El sitio existente presenta servicios, perfiles del equipo y canales de contacto. Las capturas indican WhatsApp como canal inicial para citas. Los apuntes de reunión también mencionan un calendario de agendamiento. Confirmar la secuencia operativa actual con el personal.

## 10. Necesidades

Registrar cada necesidad como NEC, con fuente, proceso relacionado y prioridad Alta, Media o Baja.

## 11. Requerimientos funcionales

Registrar un comportamiento verificable por RF, con su NEC, actor, responsable, prioridad y criterio de aceptación. Las issues [#1](https://github.com/amadavidacenestur/amadavida/issues/1) a [#4](https://github.com/amadavidacenestur/amadavida/issues/4) sirven como referencia de la primera entrega.

## 12. Requerimientos no funcionales

Definir un objetivo medible por RNF, su necesidad de origen, responsable, prioridad y criterio de aceptación.

## 13. Historias de usuario

Registrar cada HU con actor, acción, beneficio y requerimiento asociado.

## 14. Criterios de aceptación

Registrar cada CA con contexto, acción y resultado esperado mediante Dado, Cuando y Entonces. Verificar la cadena NEC → RF o RNF → HU → CA.

## 15. Procesos futuros TO BE

Documentar por flujo el actor, disparador, precondiciones, pasos, resultado y excepciones. El flujo inicial consiste en visitar la página y consultar servicios. Detallar el calendario interno en su entrega.

## 16. Priorización MoSCoW

Acordar una categoría por RF y RNF y registrar la justificación con la clienta.

## 17. Restricciones supuestos y dependencias

Registrar la condición, su impacto y la persona que la gestionará. La aprobación de contenidos y la contratación del dominio y alojamiento condicionan la publicación.

## 18. Riesgos iniciales

Registrar probabilidad, impacto, mitigación y responsable. Evaluar el riesgo de retrasos en aprobación de textos y entrega de recursos.

## 19. Metodología propuesta

El equipo acordó utilizar Kanban para gestionar el trabajo. Las tareas de gestión e implementación se representan mediante issues y se siguen en el tablero de GitHub desde el backlog hasta su finalización.

## 20. Justificación de la metodología

Kanban permite dar seguimiento a la landing y al levantamiento de requerimientos en paralelo, hacer visibles los bloqueos y revisar cada entrega cuando esté lista. El Scrum Master facilita el flujo, y el líder coordina las revisiones con la clienta y la instructora. Queda por documentar la evaluación solicitada en la plantilla y acordar la frecuencia de revisión con la clienta.

## 21. Entregables y resultados

Registrar por entregable la fecha, el responsable y el criterio de recepción. Los primeros resultados previstos son el levantamiento validado y la landing publicada.

## 22. Observaciones del cliente

Registrar la fecha, la observación, la respuesta del equipo y el estado durante la revisión.

## 23. Validación y aprobación

Pendiente de revisión con Amada Vida. Registrar la versión revisada, el resultado, las condiciones y la fecha. Conservar las firmas en el espacio privado del equipo.
