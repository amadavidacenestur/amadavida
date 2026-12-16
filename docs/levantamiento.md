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
| Agendamiento interno | Disponibilidad por profesional, solicitudes y confirmación de citas después de verificar el pago previo. | El horario se aparta por 12 horas mientras el pago esté pendiente. Quedan por validar los avisos y la interpretación del límite de 24 horas. |
| Módulos posteriores | Historias clínicas y notas de evolución, actividades, consentimientos informados, paquetes y gestión financiera. | El detalle, la prioridad y los permisos de cada módulo quedan por validar. |

Amada Vida está dispuesta a contratar alojamiento y dominio. El alojamiento definitivo debe admitir la landing y el sistema web.

## 8. Actores y usuarios

| Código | Actor | Participación |
| --- | --- | --- |
| ACT-01 | Visitante o potencial paciente | Consulta la página pública y, en la siguiente entrega, solicita una cita. |
| ACT-02 | Paciente o representante autorizado | Consulta actividades y registra aceptaciones según el flujo aprobado. |
| ACT-03 | Profesional tratante | Administra las horas disponibles de su propio calendario y registra la atención clínica en los expedientes autorizados. |
| ACT-04 | Asistente de Amada Vida | Registra transferencias con sus comprobantes y verifica los pagos manuales. El sistema confirma los pagos por PayPal cuando valida la captura completada. |
| ACT-05 | Representante de Amada Vida | Valida contenidos, alcance y resultados. Queda por confirmar quién aprueba formalmente. |
| ACT-06 | Equipo CENESTUR | Analiza, implementa y verifica las entregas. Ver [equipo y roles](equipo-y-roles.md). |

## 9. Procesos actuales AS IS

| Código | Proceso | Evidencia disponible | Pendiente de confirmar |
| --- | --- | --- | --- |
| PA-01 | Difusión y contacto | El sitio anterior presenta servicios y perfiles y orienta el primer contacto por WhatsApp. La nueva página está disponible como piloto. | Si se sustituirá el sitio anterior y qué contenidos se publicarán. |
| PA-02 | Citas y pagos | Los apuntes mencionan un calendario y los consentimientos indican pago previo mediante transferencia o PayPal. | Secuencia real, quién verifica pagos y cómo se manejan las excepciones. |
| PA-03 | Seguimiento clínico | El formato de historia clínica y los audios distinguen campos obligatorios y notas fechadas por sesión. El consentimiento de adultos menciona tareas en una bitácora. | Dónde se registra cada dato y cómo se comparten actividades. |
| PA-04 | Aceptaciones | Los consentimientos de adultos e infantojuvenil incluyen las políticas de atención de Amada Vida. La aceptación de estas políticas se registra en el consentimiento aplicable. | Cómo se reciben y verifican hoy las firmas. |
| PA-05 | Paquetes y finanzas | El consentimiento infantojuvenil describe programas de cuatro sesiones. Los apuntes solicitan recordatorios y gestión financiera. | Registro de cobros, ajustes y reportes. Las reglas de prórroga, recordatorios y próximos vencimientos constan en OBS-05. |

## 10. Necesidades

| Código | Necesidad | Origen | Prioridad preliminar |
| --- | --- | --- | --- |
| NEC-01 | Dar a conocer los servicios y facilitar el contacto. | Reunión de alcance y PA-01 | Alta |
| NEC-02 | Coordinar horarios y citas con pago previo. | Apuntes y acuerdo de calendario propio, PA-02 | Alta |
| NEC-03 | Registrar historias clínicas y notas de evolución. | Apuntes, formato y audios clínicos, PA-03 | Alta |
| NEC-04 | Mostrar al paciente sus actividades terapéuticas. | Apuntes y bitácora, PA-03 | Media |
| NEC-05 | Firmar y entregar por la plataforma el consentimiento informado aplicable, que incluye las políticas de atención. | Apuntes y formularios, PA-04 | Alta |
| NEC-07 | Recordar automáticamente el vencimiento de los paquetes de sesiones. | Apuntes, PA-05 y OBS-05 | Media |
| NEC-08 | Controlar las finanzas de la operación. | Apuntes, PA-05 | Alta |

Revisar los insumos y la redacción con Janeth en la [issue #7](https://github.com/amadavidacenestur/amadavida/issues/7).

## 11. Requerimientos funcionales

| Código | Descripción | Origen | Actor | Prioridad | Criterios |
| --- | --- | --- | --- | --- | --- |
| RF-001 | Registrar historias clínicas y notas fechadas por sesión. | NEC-03 | ACT-03 | Alta | CA-005 |
| RF-002 | Mostrar a cada paciente las actividades asignadas. | NEC-04 | ACT-02 | Media | CA-006 |
| RF-003 | Permitir entregar por la plataforma el consentimiento informado en PDF con firma electrónica o el escaneo del documento firmado físicamente. La persona adulta firma su formulario y los padres firman el formulario infantojuvenil. | NEC-05 | ACT-02, ACT-03 | Alta | CA-007, CA-014 |
| RF-005 | Calcular la vigencia desde el registro del paquete, permitir prórrogas con motivo obligatorio, aplicar las reglas de vencimiento de OBS-05 y gestionar los recordatorios al paciente y la lista de pagos pendientes de la asistente. | NEC-07, NEC-08, OBS-05 | ACT-02, ACT-03, ACT-04 | Media | CA-009, CA-017, CA-018, CA-019, CA-020 |
| RF-006 | Gestionar la disponibilidad por profesional y aceptar solicitudes con al menos 48 horas de anticipación. Permitir al solicitante y a la asistente registrar transferencias con banco, fecha, número de voucher y comprobante en JPG, JPEG, WebP, PNG, BMP o PDF de hasta 5 MB por archivo. Apartar el horario durante 12 horas y liberarlo al vencimiento si el pago sigue sin confirmarse. Confirmar tras verificar el pago manual o la captura completada de PayPal. | NEC-02 | ACT-01, ACT-03, ACT-04 | Alta | CA-003, CA-004, CA-015, CA-016 |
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
| HU-004 | Como asistente, quiero registrar y verificar transferencias con su comprobante para que la cita se confirme al cumplir el pago previo. | RF-006 |
| HU-009 | Como solicitante de una cita, quiero registrar los datos de mi transferencia y adjuntar el comprobante para que la asistente pueda verificar el pago. | RF-006 |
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
| CA-003 | HU-003 | Existen horarios disponibles y bloqueados | La persona abre el calendario | Puede solicitar únicamente horarios habilitados con al menos 48 horas de anticipación. |
| CA-004 | HU-004 | Una solicitud está pendiente | La asistente verifica el pago manual o el sistema valida la captura completada de PayPal | La cita puede confirmarse. Un pago sin verificar queda pendiente y un horario no admite dos citas confirmadas para la misma profesional. |
| CA-005 | HU-005 | Una profesional puede editar el expediente | Registra una sesión posterior | Queda una nota separada con fecha y descripción. |
| CA-006 | HU-006 | Un paciente tiene una actividad asignada | Ingresa a su espacio | Ve la actividad que tiene autorizada. |
| CA-007 | HU-007 | Una persona adulta tiene el formulario de adultos | Entrega por la plataforma el PDF con firma electrónica o el PDF escaneado con firma física | El documento firmado queda asociado al paciente y se conserva la identidad de quien firmó, la versión y la fecha de entrega. |
| CA-009 | HU-008 | Un paquete vigente tiene un pago pendiente | Quedan 15, 5 o 2 días para su vencimiento | El paciente recibe un recordatorio por push, correo y notificación del sistema. El paquete aparece en el panel de la asistente cuando le quedan 5 días o menos de vigencia. |
| CA-010 | HU-008 | Existe un pago verificado | Se registra el cobro | Se asocia con la cita o el paquete correspondiente. |
| CA-011 | HU-001 | Una pantalla de 360 o 1280 píxeles | La persona navega con teclado | No hay desbordamiento horizontal y el foco es visible. |
| CA-012 | HU-001 | La página está desplegada | Se abre su URL pública | Carga mediante HTTPS válido. |
| CA-013 | HU-005 | Dos profesionales tienen permisos distintos | Intentan abrir el mismo expediente | Solo accede la profesional autorizada. |
| CA-014 | HU-007 | Un paciente infantojuvenil tiene el formulario correspondiente | Sus padres lo firman electrónicamente o de forma física y se entrega por la plataforma el PDF correspondiente, escaneado si la firma fue física | El documento firmado queda asociado al menor y se registra quién firmó, la versión y la fecha de entrega. |
| CA-015 | HU-009, HU-004 | Existe una solicitud con pago por transferencia | El solicitante o la asistente registra el banco, la fecha y el número de voucher y adjunta un comprobante en JPG, JPEG, WebP, PNG, BMP o PDF de hasta 5 MB | El pago queda asociado a la solicitud y permanece pendiente hasta que la asistente verifique la transferencia. Si el formato no está admitido o el archivo excede 5 MB, el sistema indica el motivo del rechazo. |
| CA-016 | HU-003, HU-004 | Una solicitud apartó un horario al registrarse | Transcurren 12 horas sin un pago confirmado | La solicitud vence y el horario se libera automáticamente. Si se confirmó el pago antes del vencimiento, la cita sigue confirmada y el horario ocupado. |
| CA-017 | HU-008 | Se registra un paquete | Se elige una vigencia predefinida o un número de meses personalizado | La fecha de vencimiento se calcula desde el momento del registro. |
| CA-018 | HU-008 | Un paquete tiene sesiones restantes o citas futuras reservadas | Vence el paquete | Las sesiones restantes se marcan como usadas y dejan de estar disponibles. Se cancelan las citas futuras cubiertas por el paquete y se notifica al paciente, al profesional y a la asistente. |
| CA-019 | HU-008 | El paquete tiene abonos y sesiones sin consumir, o sesiones realizadas con importe pendiente | Vence el paquete | Se conservan los abonos sin devolución por las sesiones no consumidas. El importe pendiente por sesiones realizadas queda como deuda del paciente. |
| CA-020 | HU-008 | Un paquete necesita una prórroga | Se registra la nueva fecha de vencimiento y el motivo obligatorio | Se conservan las fechas anterior y nueva, el motivo, quién registró la prórroga y cuándo. Los próximos avisos y la lista de la asistente se calculan con la fecha actualizada. |

## 15. Procesos futuros TO BE

**Landing.** La persona abre la página, consulta servicios y perfiles y elige un canal de contacto. El botón provisional de citas queda visible y deshabilitado.

**Agendamiento.** Cada profesional publica sus horas disponibles. La persona solicita una cita con al menos 48 horas de anticipación y selecciona el medio de pago. La solicitud aparta el horario por 12 horas. Si al vencimiento el pago no está confirmado, el sistema libera el horario. Para una transferencia, la persona solicitante o la asistente registra el banco, la fecha y el número de voucher y adjunta un comprobante en un formato admitido de hasta 5 MB. La asistente verifica la transferencia. El sistema confirma automáticamente los pagos por PayPal al validar la captura completada. Los detalles de los cambios de cita y las preguntas de validación están en la [guía de agendamiento](agendamiento.md).

**Consentimiento informado.** La plataforma ofrece el formulario correspondiente con las políticas de atención incluidas. La persona adulta firma su propio formulario y los padres firman el infantojuvenil. Se entrega por la plataforma un PDF con firma electrónica o el PDF escaneado del documento firmado físicamente. Queda pendiente definir cuándo se solicitará una nueva aceptación.

## 16. Priorización MoSCoW

| Horizonte | Must | Should o Could | Won’t en el horizonte |
| --- | --- | --- | --- |
| Landing | RF-008, RF-009, RNF-001, RNF-002 | Por validar | RF-001 a RF-003, RF-005 a RF-007, RNF-003 |
| Agendamiento | RF-006 | Por validar conforme a las reglas de agenda | Módulos clínicos, recordatorios de paquetes y gestión financiera general. La verificación del pago previo forma parte del agendamiento. |

Revisar la trazabilidad, los responsables de implementación y la priorización con Janeth y Amada Vida en la [issue #9](https://github.com/amadavidacenestur/amadavida/issues/9).

## 17. Restricciones supuestos y dependencias

| Código | Tipo | Condición | Impacto si no se cumple | Responsable de gestionarla |
| --- | --- | --- | --- | --- |
| RES-01 | Restricción | El alcance es web. La landing y el sistema deben poder operar en el mismo alojamiento de producción. | Un plan que solo admita archivos estáticos no cubrirá el sistema completo. | Bryan Quishpe y Mauricio Pumalpa |
| RES-02 | Restricción | El piloto de la landing contiene información pública. Las pruebas usan datos ficticios. Los expedientes y consentimientos requieren acceso autorizado. | La entrega clínica no podrá operar hasta verificar el acceso por rol y relación con el paciente. | Bryan Quishpe y Jaime Alquinga |
| SUP-01 | Supuesto | Amada Vida podrá validar contenidos y reglas de atención con las personas que ejecutan cada proceso. | Si no hay representación de quienes coordinan citas y pagos, los escenarios del calendario seguirán incompletos. | Mauricio Pumalpa y Janeth Vargas |
| DEP-01 | Dependencia | Amada Vida debe aprobar la landing y confirmar el dominio y el alojamiento. | El sitio seguirá en revisión en el piloto. | Marcela Umaginga y Mauricio Pumalpa |
| DEP-02 | Dependencia | La próxima entrega requiere confirmar los casos de pago tardío tras el apartado de 12 horas, las notificaciones y la interpretación del límite de 24 horas. | El alcance y la aceptación del agendamiento seguirán abiertos. | Janeth Vargas y Mauricio Pumalpa |
| DEP-03 | Dependencia | Para los consentimientos queda por acordar cuándo se pide una nueva aceptación. | Esta decisión afecta el flujo de actualización de consentimientos. | Janeth Vargas y Mauricio Pumalpa |

## 18. Riesgos iniciales

La probabilidad y el impacto son valoraciones iniciales del equipo.

| Código | Riesgo | Probabilidad | Impacto | Respuesta y evidencia esperada | Responsable |
| --- | --- | --- | --- | --- | --- |
| R-01 | Demora en la aprobación de textos, perfiles o retratos. | Media | Media | Revisar el piloto con Amada Vida y registrar los contenidos aprobados y las correcciones. | Marcela Umaginga |
| R-02 | El flujo de citas y pagos admite interpretaciones distintas. | Alta | Alta | Recorrer con Amada Vida casos de pago pendiente, retrasos, reprogramación y cancelación. Registrar las reglas acordadas. | Janeth Vargas |
| R-03 | Dos solicitudes coincidentes terminan en citas confirmadas para la misma profesional y horario. | Media | Alta | Incluir el escenario de solicitudes simultáneas en la aceptación y verificar que se confirme como máximo una cita. | Jaime Alquinga |
| R-04 | El alojamiento elegido no cubre el futuro sistema web. | Media | Alta | Revisar ejecución del backend, almacenamiento privado y restauración de respaldos antes de elegir el plan de producción. | Bryan Quishpe |
| R-05 | Se exponen datos clínicos al preparar pruebas o documentación. | Media | Alta | Usar datos ficticios y guardar los originales clínicos y las evidencias firmadas en el espacio privado. Verificar permisos con casos de acceso permitido y denegado. | Jaime Alquinga y Mauricio Pumalpa |
| R-06 | Se acumulan tareas en revisión y se retrasan las entregas. | Media | Media | Revisar el tablero, identificar el bloqueo y acordar el responsable y la acción siguiente antes de iniciar más tareas dependientes. | Bryan Velastegui |

## 19. Metodología propuesta

El equipo acordó usar **Kanban**. Las tareas de gestión y desarrollo se registran como issues y se siguen en GitHub Projects mediante los estados Backlog, Ready, In progress, In review y Done.

| Aspecto evaluado | Situación del proyecto |
| --- | --- |
| Estabilidad del alcance | La landing tiene alcance definido. El calendario, los pagos y los módulos clínicos se detallan por etapas. |
| Participación de Amada Vida | El piloto permite revisar la página pública. La frecuencia de validación de los flujos internos queda por acordar. |
| Entregas parciales | La landing puede revisarse de forma independiente. El calendario interno es el siguiente incremento. |
| Validación formal | Los datos clínicos y los consentimientos exigen escenarios de acceso, evidencia de revisión y pruebas con datos ficticios. |
| Plazo y recursos | Hay una entrega académica indicada en la portada. El dominio, el alojamiento y el calendario de incrementos requieren coordinación con Amada Vida. |
| Aplicación por el equipo | Los roles y el flujo de issues, ramas, PR y revisión ya están documentados. El equipo utiliza el tablero para seguir el trabajo. |

## 20. Justificación de la metodología

Kanban permite avanzar la validación de la landing y el análisis de citas en paralelo, mientras se hacen visibles las dependencias. Cada issue tiene una persona responsable y criterios de aceptación. Una tarea pasa a Ready cuando dispone del alcance y las dependencias necesarias, y a In review cuando hay un entregable que se puede revisar. La revisión y la fusión siguen el [flujo del equipo](flujo-de-trabajo.md).

Bryan Velastegui facilita el flujo y la identificación de bloqueos. Mauricio coordina prioridades, revisiones y acuerdos con la clienta y la instructora. Cuando una tarea depende de una decisión de Amada Vida, el equipo registra el pendiente y continúa con la parte que ya puede validar. La frecuencia de revisión con la clienta y los límites de trabajo simultáneo se acordarán con el equipo.

## 21. Entregables y resultados

| Código | Entregable | Hito previsto | Responsable de coordinación | Criterio de recepción |
| --- | --- | --- | --- | --- |
| ENT-01 | Levantamiento de requerimientos y propuesta inicial | Entrega académica indicada en la portada. La fecha de aprobación de Amada Vida se acuerda por separado. | Mauricio Pumalpa con Janeth Vargas | Los 23 apartados se consolidan y se registra la versión revisada y el resultado de la validación. Issues [#7](https://github.com/amadavidacenestur/amadavida/issues/7), [#9](https://github.com/amadavidacenestur/amadavida/issues/9), [#10](https://github.com/amadavidacenestur/amadavida/issues/10) y [#11](https://github.com/amadavidacenestur/amadavida/issues/11). |
| ENT-02 | Landing pública en piloto y publicación en dominio definitivo | Piloto disponible. Publicación definitiva después de aprobar el contenido y contratar alojamiento y dominio. | Marcela Umaginga y Bryan Quishpe | Amada Vida aprueba los contenidos y retratos. La página y los enlaces se verifican en celular y computadora. El botón provisional permanece deshabilitado. Issue [#4](https://github.com/amadavidacenestur/amadavida/issues/4). |
| ENT-03 | Calendario interno y flujo web de citas con pago previo | Fecha por acordar tras validar las reglas de agenda y el alojamiento. | Mauricio Pumalpa. El responsable de implementación se asignará al planificar el incremento. | Se demuestra con datos ficticios la configuración de horarios, la solicitud, la verificación del pago y la confirmación sin duplicar citas. Cancelación y reprogramación se verifican conforme a las reglas que apruebe Amada Vida. |

ENT-03 cubre la coordinación de citas. El detalle de historias clínicas, actividades, consentimientos, recordatorios de paquetes y gestión financiera general se planificará para sus respectivas entregas.

## 22. Observaciones del cliente

Observaciones comunicadas por Amada Vida y registradas el 11 de diciembre de 2026. Janeth Vargas consolida el levantamiento y Mauricio Pumalpa coordina la validación con la clienta. La asignación de responsables de implementación queda pendiente. Seguimiento en la [issue #11](https://github.com/amadavidacenestur/amadavida/issues/11).

| Código | Área | Observación del cliente | Respuesta del equipo y estado |
| --- | --- | --- | --- |
| OBS-01 | Landing | Actualizar el diseño para que se parezca más a la [página original de Amada Vida en Canva](https://amadavida.my.canva.site/). | Pendiente de diseño. Usar el sitio original como referencia y revisar el resultado con Amada Vida en móvil y escritorio. |
| OBS-02 | PayPal | Amada Vida recibe los pagos mediante envíos a su [enlace PayPal.Me](https://www.paypal.me/amadavida98). | Pendiente de ajustar el alcance. Este flujo sustituye la premisa de cobro mediante Checkout empresarial recogida en RF-006. Acordar cómo se registra, verifica y vincula cada envío con su cita o paquete antes de definir la confirmación. |
| OBS-03 | Ficha del paciente | Añadir un campo para que el profesional registre su propio motivo de consulta. | Pendiente de implementación. Conservar el motivo original del solicitante como un dato separado y aplicar los permisos de la ficha clínica al motivo profesional. |
| OBS-04 | Consentimientos informados | Una cuenta con rol paciente no puede descargar el formulario que tiene asignado. | Error reportado, pendiente de reproducción y corrección. Validar que el paciente pueda descargar la plantilla asignada para firmarla y que el acceso a formularios ajenos siga restringido. |
| OBS-05 | Paquetes | Amada Vida confirmó las reglas de vigencia, vencimiento, abonos y avisos que se detallan debajo. | Reglas confirmadas, pendientes de implementación. |
| OBS-06 | Finanzas | Dar acceso a la asistente para gestionar pagos por citas y paquetes y registrar ingresos y egresos. | Pendiente de implementación. Definir el registro de movimientos y cómo se muestran los pagos vinculados sin contabilizarlos dos veces. Amplía el alcance de RF-007. |

### OBS-05 · Reglas confirmadas de vigencia y vencimiento

- La vigencia cuenta desde el registro del paquete. Al asignarlo se eligen 1, 3, 6, 9 o 12 meses, o se indica un número de meses personalizado.
- Al vencer, las sesiones restantes se marcan como usadas y dejan de estar disponibles. Las citas futuras reservadas con ese paquete se cancelan automáticamente y se notifica al paciente, al profesional y a la asistente.
- Si el paquete vence con sesiones sin consumir, los abonos realizados se conservan sin devolución. Si el paciente recibió sesiones y queda un importe por pagar, se registra como saldo pendiente del paciente.
- El sistema permite extender la vigencia de un paquete para atender situaciones como la falta de disponibilidad del profesional. Cada prórroga exige un motivo y registra quién la hizo, cuándo y las fechas anterior y nueva de vencimiento.
- Si queda un pago pendiente, el paciente recibe recordatorios cuando restan 15, 5 y 2 días de vigencia, por push, correo y notificación dentro del sistema. El aviso de 2 días coincide con la anticipación mínima de 48 horas para reservar una cita.
- El panel de la asistente muestra los paquetes vigentes con pago pendiente desde que les quedan 5 días de vigencia y hasta que vencen o se paga el saldo.
- La nueva fecha de vencimiento determina los próximos avisos y la aparición del paquete en el panel de la asistente.

## 23. Validación y aprobación

Amada Vida comunicó las observaciones del apartado 22. Queda por registrar la versión revisada, la fecha de revisión, el resultado de la aprobación y las condiciones acordadas. Conservar las firmas en el espacio privado del equipo.
