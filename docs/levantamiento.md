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

| Código | Descripción | Origen | Actor | Prioridad | Criterios |
| --- | --- | --- | --- | --- | --- |
| RF-001 | Registrar historias clínicas y notas fechadas por sesión. | NEC-03 | ACT-03 | Alta | CA-005 |
| RF-002 | Mostrar a cada paciente las actividades asignadas. | NEC-04 | ACT-02 | Media | CA-006 |
| RF-003 | Permitir firmar y entregar por la plataforma el consentimiento informado correspondiente. La persona adulta firma su formulario y los padres firman el formulario infantojuvenil. | NEC-05 | ACT-02, ACT-03 | Alta | CA-007, CA-014 |
| RF-005 | Emitir recordatorios de paquetes para el evento definido. | NEC-07 | ACT-04 | Media | CA-009 |
| RF-006 | Gestionar la disponibilidad y las solicitudes con pago previo en el calendario del sistema. | NEC-02 | ACT-01, ACT-03, ACT-04 | Alta | CA-003, CA-004 |
| RF-007 | Registrar cobros vinculados con citas o paquetes. Los reportes y otros movimientos quedan por definir. | NEC-08 | ACT-04 | Alta | CA-010 |
| RF-008 | Presentar contenidos y contactos aprobados en la página pública. | NEC-01 | ACT-01 | Alta | CA-001 |
| RF-009 | Mostrar un botón provisional de citas deshabilitado. | NEC-01 | ACT-01 | Alta | CA-002 |

## 12. Requerimientos no funcionales

| Código | Categoría | Objetivo propuesto | Origen | Prioridad | Criterio |
| --- | --- | --- | --- | --- | --- |
| RNF-001 | Usabilidad | Navegación con teclado y foco visible. Sin desbordamiento horizontal a 360 y 1280 píxeles. | NEC-01 | Alta | CA-011 |
| RNF-002 | Transporte seguro | La página pública abre por HTTPS con certificado válido. | NEC-01 | Alta | CA-012 |
| RNF-003 | Control de acceso | El acceso a expedientes se ajusta al rol y la relación con el paciente. | NEC-03, NEC-05 | Alta | CA-013 |

## 13. Historias de usuario

| Código | Historia | Origen |
| --- | --- | --- |
| HU-001 | Como visitante, quiero consultar los servicios desde mi dispositivo para decidir cómo contactar al equipo. | RF-008, RNF-001, RNF-002. Issues [#1](https://github.com/amadavidacenestur/amadavida/issues/1) y [#2](https://github.com/amadavidacenestur/amadavida/issues/2). |
| HU-002 | Como visitante, quiero conocer la disponibilidad del agendamiento para saber qué acciones puedo realizar. | RF-009. Issue [#3](https://github.com/amadavidacenestur/amadavida/issues/3). |
| HU-003 | Como potencial paciente, quiero solicitar un horario disponible para coordinar mi cita. | RF-006 |
| HU-004 | Como personal autorizado, quiero verificar el pago antes de confirmar la cita para aplicar la regla acordada. | RF-006 |
| HU-005 | Como profesional tratante, quiero registrar y consultar las notas de mis pacientes autorizados para seguir su evolución. | RF-001, RNF-003 |
| HU-006 | Como paciente, quiero consultar las actividades asignadas para darles seguimiento entre sesiones. | RF-002 |
| HU-007 | Como paciente adulto o padre o madre de un paciente infantojuvenil, quiero firmar y entregar el consentimiento aplicable por la plataforma para formalizar el inicio de la atención. | RF-003 |
| HU-008 | Como responsable de la operación, quiero registrar cobros y contar con avisos de paquetes para controlar pendientes. | RF-005, RF-007 |

## 14. Criterios de aceptación

Los escenarios del sistema web son propuestas para validar con Amada Vida. Las pruebas usarán datos ficticios.

| Código | Historia | Dado | Cuando | Entonces |
| --- | --- | --- | --- | --- |
| CA-001 | HU-001 | Una persona sin cuenta | Abre la página | Consulta los contenidos aprobados y puede abrir los canales de contacto. |
| CA-002 | HU-002 | Una persona visita la landing | Encuentra «Agendar cita» | Ve el aviso de disponibilidad futura y el botón no abre un formulario ni crea una reserva. |
| CA-003 | HU-003 | Existen horarios disponibles y bloqueados | La persona abre el calendario | Puede solicitar únicamente horarios habilitados. |
| CA-004 | HU-004 | Una solicitud está pendiente | El personal verifica el pago | Puede confirmar la cita. Un pago sin verificar permanece pendiente y un mismo horario no admite dos citas confirmadas para la misma profesional. |
| CA-005 | HU-005 | Una profesional puede editar el expediente | Registra una sesión posterior | Queda una nota separada con fecha y descripción. |
| CA-006 | HU-006 | Un paciente tiene una actividad asignada | Ingresa a su espacio | Ve la actividad que tiene autorizada. |
| CA-007 | HU-007 | Una persona adulta tiene el formulario de adultos | Lo firma y lo entrega por la plataforma | El documento firmado queda asociado al paciente y se conserva la identidad de quien firmó, la versión y la fecha de entrega. |
| CA-009 | HU-008 | Un paquete cumple la regla acordada | Ocurre el evento configurado | Se genera un aviso para el destinatario y canal acordados. |
| CA-010 | HU-008 | Existe un pago verificado | Se registra el cobro | Se asocia con la cita o el paquete correspondiente. |
| CA-011 | HU-001 | Una pantalla de 360 o 1280 píxeles | La persona navega con teclado | No hay desbordamiento horizontal y el foco es visible. |
| CA-012 | HU-001 | La página está desplegada | Se abre su URL pública | Carga mediante HTTPS válido. |
| CA-013 | HU-005 | Dos profesionales tienen permisos distintos | Intentan abrir el mismo expediente | Solo accede la profesional autorizada. |
| CA-014 | HU-007 | Un paciente infantojuvenil tiene el formulario correspondiente | Sus padres lo firman y se entrega por la plataforma | El documento firmado queda asociado al menor y se registra quién firmó, la versión y la fecha de entrega. |


## 15. Procesos futuros TO BE

**Landing.** La persona abre la página, consulta servicios y perfiles y elige un canal de contacto. El botón provisional de citas queda visible y deshabilitado.

**Agendamiento, flujo preliminar.** El personal publica la disponibilidad. La persona elige un horario y envía una solicitud con los datos mínimos de contacto. El sistema la deja pendiente hasta que el personal verifique el pago. Una vez verificado, el personal confirma la cita y comunica sus detalles. Queda por acordar si la solicitud aparta el horario y durante cuánto tiempo, cómo se gestiona un pago tardío y qué reglas se aplican al cancelar o reprogramar.

**Consentimiento informado.** La plataforma ofrece el formulario correspondiente con las políticas de atención incluidas. La persona adulta firma su propio formulario y los padres firman el infantojuvenil. El documento firmado se entrega por la plataforma. Queda pendiente definir el mecanismo de firma y cuándo se solicitará una nueva aceptación.

## 16. Priorización MoSCoW

| Horizonte | Must | Should o Could | Won’t en el horizonte |
| --- | --- | --- | --- |
| Landing | RF-008, RF-009, RNF-001, RNF-002 | Por validar | RF-001 a RF-003, RF-005 a RF-007, RNF-003 |
| Agendamiento | RF-006 | Por validar conforme a las reglas de agenda | Módulos clínicos, recordatorios de paquetes y gestión financiera general. La verificación del pago previo forma parte del agendamiento. |

Revisar la trazabilidad, los responsables de implementación y la priorización con Janeth y Amada Vida en la [issue #9](https://github.com/amadavidacenestur/amadavida/issues/9).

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
