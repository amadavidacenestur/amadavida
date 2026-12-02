# Agendamiento de citas de Amada Vida

Guía de validación con la clienta para el siguiente incremento del sistema web. El agendamiento se gestionará en el calendario propio del sistema.

## Reglas registradas

| Código | Regla |
| --- | --- |
| AG-01 | Cada profesional administra las horas disponibles de su propio calendario. |
| AG-02 | La persona puede solicitar un horario disponible cuando falten **al menos 48 horas** para el inicio de la cita. |
| AG-03 | La cita queda pendiente hasta verificar el pago. La asistente verifica y registra los pagos manuales. |
| AG-04 | El sistema confirma la cita por PayPal al recibir del proveedor una captura completada y verificar que corresponde al pago de esa solicitud. Un pago solo aprobado, pendiente o rechazado no confirma la cita. |
| AG-05 | Las cancelaciones y reprogramaciones tienen un límite de **24 horas**. Para la reunión se propone interpretar que se permiten hasta 24 horas antes de la cita, inclusive. Esta interpretación queda pendiente de confirmación. |
| AG-06 | No se puede confirmar más de una cita para la misma profesional en horarios que se superpongan. |
| AG-07 | Para registrar una transferencia se requiere indicar el banco, la fecha de la transferencia y el número de voucher, y adjuntar el comprobante en JPG, JPEG, WebP, PNG, BMP (bitmap) o PDF, con un tamaño máximo de 5 MB por archivo. La persona solicitante y la asistente pueden registrar esos mismos datos y adjuntar el archivo. El registro queda asociado a la solicitud de cita. |
| AG-08 | Al registrar una solicitud, el sistema aparta el horario durante 12 horas. Si al vencer el plazo el pago sigue sin confirmarse, la solicitud vence y el horario se libera automáticamente. El horario liberado se ofrece a nuevas solicitudes si aún cumple el mínimo de 48 horas. |

[Estados de confirmación de pago de PayPal](https://developer.paypal.com/platforms/checkout/apm/reference/subscribe-to-webhooks)

## Flujo para revisar con la clienta

1. La profesional añade o actualiza sus horas disponibles en su calendario. El sistema muestra solo los horarios que cumplan la regla de 48 horas.
2. La persona elige un horario, proporciona los datos de contacto necesarios y selecciona el medio de pago. El sistema registra la solicitud como pendiente, indica el vencimiento y aparta el horario por 12 horas.
3. Para una transferencia, la persona solicitante o la asistente registra el banco, la fecha y el número de voucher y adjunta el comprobante en uno de los formatos permitidos y dentro del límite de 5 MB. Adjuntar el archivo deja el pago pendiente de verificación. La asistente verifica la transferencia y registra el resultado. Para PayPal, la confirmación es automática cuando el proveedor comunica una captura completada y el sistema la valida.
4. Si el pago se confirma mientras el apartado está vigente, el sistema confirma la cita y comunica el resultado. Al cumplirse las 12 horas sin confirmación de pago, vence la solicitud y se libera el horario. Un pago tardío queda para revisión según la política que se apruebe.
5. Si la persona solicita cancelar o reprogramar, se aplica el límite acordado. La reprogramación requiere un horario disponible y se debe definir si también aplica el mínimo de 48 horas respecto del nuevo horario.

## Escenarios para la sesión de validación

| Caso | Acción | Resultado esperado |
| --- | --- | --- |
| Disponibilidad | Una profesional publica un horario en su calendario. | El horario se ofrece conforme a las reglas de la agenda. Otra profesional no modifica esa disponibilidad. |
| Anticipación de cita | Solicitar horarios con 47 h 59 min y con 48 h exactas de anticipación. | El primero se rechaza y el segundo se permite si sigue disponible. |
| Transferencia registrada por el paciente | Indicar banco, fecha y número de voucher y adjuntar un PDF. | Los datos y el comprobante quedan asociados a la solicitud. La cita sigue pendiente de verificación. |
| Transferencia registrada por la asistente | Abrir una solicitud y registrar los mismos tres datos con una imagen del comprobante. | El sistema guarda la transferencia en esa solicitud. La asistente puede verificarla y confirmar la cita si el horario sigue asignable. |
| Formatos y tamaño válidos | Adjuntar un comprobante válido en cada formato admitido, incluido un archivo de exactamente 5 MB. | El sistema acepta JPG, JPEG, WebP, PNG, BMP y PDF de hasta 5 MB y mantiene la cita pendiente de verificación. |
| Datos o archivo inválidos | Omitir un dato requerido, adjuntar un archivo en un formato distinto de los admitidos o adjuntar uno de más de 5 MB. | El sistema indica qué debe corregirse y la cita sigue pendiente. |
| PayPal | Simular un pago pendiente y luego una captura completada para la misma solicitud. | Solo la captura completada y validada confirma la cita. Si llega dos veces, se conserva una sola confirmación. |
| Apartado vigente | Consultar el mismo horario desde otra solicitud antes de que transcurran 12 horas. | El horario permanece apartado mientras el pago está pendiente. |
| Vencimiento sin pago | Dejar pasar 12 horas sin que se confirme el pago. | La solicitud vence y el horario se libera. Puede ofrecerse de nuevo si cumple el mínimo de 48 horas. |
| Confirmación dentro del plazo | Confirmar el pago antes del vencimiento. | La cita queda confirmada y el horario permanece ocupado al cumplirse las 12 horas. |
| Horarios simultáneos | Intentar confirmar dos citas superpuestas para la misma profesional. | Como máximo una se confirma. |
| Cancelación y reprogramación | Probar a 24 h exactas y a 23 h 59 min antes de la cita. | Con la interpretación propuesta, a 24 h se admite el cambio y a 23 h 59 min se aplica la regla de cambios tardíos que apruebe la clienta. |

## Decisiones para cerrar en la reunión

| Tema | Pregunta | Acuerdo |
| --- | --- | --- |
| Límite de cambios | ¿El último momento para cancelar o reprogramar es 24 horas antes, incluido ese instante? ¿Qué pasa después y cómo se aplica la política incluida en los consentimientos? | |
| Vencimiento | ¿Cómo se notificará el vencimiento y qué tratamiento recibe un comprobante o pago que se confirma después de que se liberó el horario? | |
| Reprogramación | ¿También se exige una anticipación mínima de 48 horas para el nuevo horario? ¿Se conserva el pago? | |
| Pagos manuales | ¿Qué debe comprobar la asistente y qué se hace ante un pago tardío o duplicado? | |
| Pago por PayPal | ¿Qué cuenta comercial se usará y cómo se resuelven pagos pendientes, vencidos o sin horario asignable? | |
| Servicios y notificaciones | ¿Cuánto dura una cita por servicio y qué canal se usa para solicitudes, confirmaciones y cambios? | |

La prueba de implementación deberá usar datos ficticios y el entorno de pruebas de PayPal. El piloto público conserva el botón provisional hasta que el flujo funcional esté listo para revisión.


## Base de implementación

El calendario se implementará en `apps/platform` sobre el starter de Laravel con Vue, Inertia y shadcn-vue. El frontend y las reglas de agenda deberán respetar los roles de solicitante, profesional y asistente. El bloqueo y la liberación de horarios se verificarán en el servidor mediante pruebas con datos ficticios.

## Configuración de PayPal Sandbox

En PayPal Developer Dashboard, seleccionar **Sandbox** en **Apps & Credentials** y crear una aplicación REST de tipo **Merchant**, vinculada a una cuenta **Business** de Sandbox. Usar una cuenta **Personal** de Sandbox como compradora. [Configuración de aplicaciones REST](https://developer.paypal.com/api/get-started/)

En el entorno privado de Laravel, configurar `PAYPAL_MODE=sandbox`, `PAYPAL_CLIENT_ID` y `PAYPAL_CLIENT_SECRET`. En el VPS de pruebas, estos valores van en `shared/.env`. Mantener el secreto fuera de Git y del código del navegador. La tarifa se configura con `APPOINTMENT_SESSION_PRICE_USD`, cuyo valor predeterminado es `20.00` en dólares estadounidenses.

Tras desplegar la plataforma de pruebas, registrar `https://amadavida.bvelastegui.dev/pagos/paypal/webhook` en **Sandbox Webhooks** de la misma aplicación y guardar su identificador en `PAYPAL_WEBHOOK_ID`. Para el flujo de agendamiento seleccionar los eventos `PAYMENT.CAPTURE.COMPLETED`, `PAYMENT.CAPTURE.PENDING` y `PAYMENT.CAPTURE.DENIED`. [Eventos de captura de PayPal](https://developer.paypal.com/payment-methods/webhooks/)

Actualizar la caché de configuración de Laravel tras guardar el ID. Una captura recibida después de vencer el apartado queda registrada para revisión y el horario permanece libre.

## Entrevista inicial

La asistente agenda la entrevista desde la solicitud de primer contacto y elige una franja disponible de la agenda del profesional. El registro conserva su vínculo con la solicitud y no crea una cuenta. La tarifa de la entrevista se define con `APPOINTMENT_INITIAL_INTERVIEW_PRICE_USD`. Para el piloto se propone USD 20, pendiente de validación con Amada Vida. Con una tarifa positiva, el horario se aparta por 12 horas para registrar y confirmar el pago por transferencia. Si vence, la solicitud vuelve a permitir agendar. Con tarifa cero, la entrevista queda confirmada al guardar.

## Profesional asignado

La primera cita regular se coordina internamente y fija el profesional del cliente. La entrevista inicial no asigna profesional al perfil. Las reservas que realiza el cliente usan exclusivamente su profesional asignado. Ese profesional puede derivar al cliente desde el detalle de una cita regular. La derivación se aplica a citas nuevas y conserva el profesional de las citas existentes.

## Conclusión de la entrevista inicial

Una vez que termina la entrevista confirmada, el profesional que la atendió registra si la atención continúa, si corresponde derivar a otro profesional, si se cierra la solicitud o si la persona no asistió. El profesional puede guardar una nota clínica opcional y cifrada. La asistente ve el resultado operativo y el destino de la derivación cuando corresponda.

Si la atención continúa o el resultado es una derivación, la asistente puede crear el perfil desde la solicitud. En una derivación se asigna el profesional de destino al crear la cuenta. En los demás casos el profesional se fija en la primera cita regular. La asistente puede descartar una solicitud abierta sin modificar las citas ni los pagos ya registrados. Si la persona no asistió, se conserva la entrevista anterior y se permite coordinar otra fecha desde la misma solicitud. La nueva entrevista sigue las reglas de pago vigentes.
