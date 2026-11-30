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

Amada Vida ofrece psicología clínica, psicología infantil y juvenil, psicoterapia, psicorrehabilitación, neuropsicología clínica y asesoría financiera. La nueva landing se encuentra en un entorno piloto para revisión. Las fuentes del análisis incluyen las reuniones, las capturas del sitio, el manual de marca, los formularios y los audios entregados por el cliente.

## 4. Problema o necesidad identificada

Amada Vida coordina su operación mediante tareas manuales y herramientas separadas. Esto dificulta que el personal autorizado tenga una visión actualizada de la agenda, los pagos y el seguimiento de cada paciente. La necesidad es unificar el seguimiento operativo y clínico para que el equipo pueda consultar el estado de las citas, los cobros y la atención desde un lugar común, con acceso según su función.

| Código | Situación actual | Impacto operativo | Fuente |
| --- | --- | --- | --- |
| P-01 | El sitio indica WhatsApp como canal inicial de contacto y los apuntes mencionan un calendario de agendamiento. Los formatos de consentimiento indican pago previo. | Para coordinar una cita, el personal necesita relacionar la solicitud con la disponibilidad y la verificación del pago. | Capturas del sitio, apuntes de reunión y formatos de consentimiento. |
| P-02 | El levantamiento identifica historias clínicas, notas de evolución, actividades terapéuticas y consentimientos como información que debe poder gestionarse por paciente. | La operación dispersa dificulta consultar el estado del seguimiento clínico y saber qué actividades o aceptaciones están pendientes. | Apuntes de reunión, formato de historia clínica y consentimientos. |
| P-03 | El cliente solicita gestionar las finanzas de la operación y automatizar los recordatorios de paquetes mensuales. | El equipo necesita relacionar los cobros con las citas y los paquetes para identificar pendientes y dar seguimiento a los avisos. | Apuntes de reunión y consentimiento infantojuvenil. |

El problema afecta al personal que coordina citas, verifica pagos y realiza el seguimiento clínico. Queda por confirmar con Amada Vida qué herramientas usa en cada paso, con qué frecuencia debe consultar varias fuentes y qué impacto tiene esa dispersión en el tiempo de trabajo.

## 5. Justificación

La página pública reúne la información que potenciales pacientes necesitan para identificar servicios y contactar a Amada Vida. En la próxima entrega, un calendario común permitirá al personal consultar la disponibilidad, la solicitud y el estado del pago en un mismo flujo. Amada Vida aún debe confirmar cuánto tiempo toma la coordinación actual para poder comparar el resultado.

## 6. Objetivos

**Objetivo general.** Mejorar el acceso a los servicios de Amada Vida y facilitar el control de su operación mediante entregas progresivas del sistema web.

| Código | Objetivo específico | Indicador propuesto | Origen |
| --- | --- | --- | --- |
| OE-01 | Dar a conocer servicios, equipo y canales de contacto. | El piloto muestra los contenidos aprobados y permite abrir los canales acordados en celular y escritorio. | NEC-01 |
| OE-02 | Centralizar la coordinación de citas. | Las pruebas demuestran que una solicitud sin pago verificado queda pendiente y que un horario no admite dos citas confirmadas para la misma profesional. | NEC-02 |
| OE-03 | Dar seguimiento a la atención de cada paciente. | Casos ficticios permiten comprobar el acceso autorizado a expedientes, actividades y aceptaciones. | NEC-03 a NEC-05 |
| OE-04 | Controlar cobros y paquetes. | Los casos de prueba permiten asociar un cobro y generar un aviso según la regla aprobada. | NEC-07 y NEC-08 |

## 7. Alcance

| Entrega | Incluye | Límites |
| --- | --- | --- |
| Página pública | Presentación de servicios, equipo, primera consulta y canales de contacto. Botón provisional «Agendar cita» deshabilitado. [Piloto de Cloudflare](https://amadavida.pages.dev/). | La página no registra citas ni solicita datos clínicos. Contenidos y retratos sujetos a aprobación de Amada Vida. |
| Agendamiento interno | Disponibilidad por profesional, solicitudes y confirmación de citas después de verificar el pago previo. | Las reglas de apartados, vencimientos, cancelaciones y avisos se acuerdan antes de implementar. |
| Módulos posteriores | Historias clínicas y notas de evolución, actividades, consentimientos informados, paquetes y gestión financiera. | El detalle, la prioridad y los permisos de cada módulo quedan por validar. |

Amada Vida está dispuesta a contratar alojamiento y dominio. El alojamiento definitivo debe admitir la landing y el sistema web.

## 8. Actores y usuarios

| Código | Actor | Participación |
| --- | --- | --- |
| ACT-01 | Visitante o potencial paciente | Consulta la página pública y, en la siguiente entrega, solicita una cita. |
| ACT-02 | Paciente o representante autorizado | Consulta actividades y registra aceptaciones según el flujo aprobado. |
| ACT-03 | Profesional tratante | Participa en la coordinación de horarios y registra la atención clínica en los expedientes autorizados. |
| ACT-04 | Personal administrativo autorizado | Coordina solicitudes y citas. Queda por determinar quién verifica pagos y administra cobros. |
| ACT-05 | Representante de Amada Vida | Valida contenidos, alcance y resultados. Queda por confirmar quién aprueba formalmente. |
| ACT-06 | Equipo CENESTUR | Analiza, implementa y verifica las entregas. Ver [equipo y roles](equipo-y-roles.md). |

## 9. Procesos actuales AS IS

| Código | Proceso | Evidencia disponible | Pendiente de confirmar |
| --- | --- | --- | --- |
| PA-01 | Difusión y contacto | El sitio anterior presenta servicios y perfiles y orienta el primer contacto por WhatsApp. La nueva página está disponible como piloto. | Si se sustituirá el sitio anterior y qué contenidos se publicarán. |
| PA-02 | Citas y pagos | Los apuntes mencionan un calendario y los consentimientos indican pago previo mediante transferencia o PayPal. | Secuencia real, quién verifica pagos y cómo se manejan las excepciones. |
| PA-03 | Seguimiento clínico | El formato de historia clínica y los audios distinguen campos obligatorios y notas fechadas por sesión. El consentimiento de adultos menciona tareas en una bitácora. | Dónde se registra cada dato y cómo se comparten actividades. |
| PA-04 | Aceptaciones | Los consentimientos de adultos e infantojuvenil incluyen las políticas de atención de Amada Vida. La aceptación de estas políticas se registra en el consentimiento aplicable. | Cómo se reciben y verifican hoy las firmas. |
| PA-05 | Paquetes y finanzas | El consentimiento infantojuvenil describe programas de cuatro sesiones. Los apuntes solicitan recordatorios y gestión financiera. | Eventos de aviso, registro actual de cobros, ajustes y reportes. |

## 10. Necesidades

| Código | Necesidad | Origen | Prioridad preliminar |
| --- | --- | --- | --- |
| NEC-01 | Dar a conocer los servicios y facilitar el contacto. | Reunión de alcance y PA-01 | Alta |
| NEC-02 | Coordinar horarios y citas con pago previo. | Apuntes y acuerdo de calendario propio, PA-02 | Alta |
| NEC-03 | Registrar historias clínicas y notas de evolución. | Apuntes, formato y audios clínicos, PA-03 | Alta |
| NEC-04 | Mostrar al paciente sus actividades terapéuticas. | Apuntes y bitácora, PA-03 | Media |
| NEC-05 | Firmar y entregar por la plataforma el consentimiento informado aplicable, que incluye las políticas de atención. | Apuntes y formularios, PA-04 | Alta |
| NEC-07 | Recordar eventos relacionados con paquetes mensuales. | Apuntes y formato infantojuvenil, PA-05 | Media |
| NEC-08 | Controlar las finanzas de la operación. | Apuntes, PA-05 | Alta |

Revisar los insumos y la redacción con Janeth en la [issue #7](https://github.com/amadavidacenestur/amadavida/issues/7).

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
