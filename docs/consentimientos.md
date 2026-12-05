# Incremento de consentimientos informados

La verificación operativa del recorrido de citas de la tarea #24 fue reportada como satisfactoria. La reunión de validación con Amada Vida sigue pendiente. Este incremento se puede preparar y probar con datos ficticios a partir de RF-003, HU-007, CA-007 y CA-014. [Levantamiento](levantamiento.md)

## Plantillas oficiales

Los originales de Amada Vida están en `archivos_cliente/`. La primera versión incorporada al proyecto está en `apps/platform/resources/consents/v1/`.

- [Adultos](../apps/platform/resources/consents/v1/adult.pdf), exportado de `Consentimiento Informado ADULTOS- Amada Vida.docx`.
- [Infantojuvenil](../apps/platform/resources/consents/v1/child-adolescent.pdf), exportado de `FORMATO CONSENTIMIENTO INFANTO JUVENIL.docx`. Se ajustó el margen superior en la copia de exportación para separar el texto del encabezado.

## Alcance para la entrega

| Orden | Historia | Criterios de aceptación |
| --- | --- | --- |
| 1 | Como paciente adulto o representante, quiero descargar el formulario asignado para firmarlo. | Se distingue el formulario de adultos del infantojuvenil. El profesional asignado selecciona el tipo y la versión del formulario. Se muestra la versión y se conserva la copia asociada a la solicitud. |
| 2 | Como persona autorizada, quiero entregar el formulario firmado por la plataforma. | Se admite un PDF firmado electrónicamente o el escaneo en PDF de un documento firmado físicamente. Se registra quién entrega, a quién corresponde, quién firma, la versión de la plantilla y la fecha de entrega. En el caso infantojuvenil se identifica a los padres firmantes. |
| 3 | Como profesional asignado, quiero revisar el archivo y comunicar el resultado. | El consentimiento pasa de pendiente de entrega a entregado. El profesional puede marcarlo como revisado o pedir una corrección con motivo. La persona autorizada puede consultar el estado. Cada entrega conserva su archivo y fecha. |
| 4 | Como equipo, queremos comprobar el control de acceso antes de la entrega. | Se prueba con datos ficticios ambos tipos de formulario, un archivo inválido y el intento de consultar un consentimiento ajeno desde la lista, el detalle y la URL de descarga. |

## Supuestos del piloto

- La plantilla se selecciona manualmente. Las pruebas usan las plantillas oficiales con datos ficticios.
- El PDF firmado se carga en el sistema. La revisión de la firma es manual en este incremento. El estado «Entregado» acredita la recepción del archivo.
- El cliente accede a su consentimiento o al del menor para el que se le autorizó como representante. El profesional asignado accede a sus casos. El acceso de asistencia y administración a los archivos queda por acordar. Durante el piloto esos perfiles no acceden al PDF.
- Los archivos se guardan en almacenamiento privado. Las descargas se autorizan por rol y relación con el paciente.
- La entrega del consentimiento no bloquea automáticamente la reserva ni el pago durante el piloto.

## Por validar con Amada Vida

- Quién aprueba la publicación de futuras versiones de los formularios.
- Cómo comprobar la representación y qué hacer cuando falta la firma de uno de los padres.
- Quién revisa las firmas electrónicas y físicas, y si la asistencia necesita consultar únicamente el estado.
- Cuándo pedir una nueva aceptación y en qué momento, si corresponde, se requiere el consentimiento para continuar la atención.

Para llegar a la entrega, el primer corte demostrable comprende la asignación del formulario, la descarga, la carga del PDF y la consulta restringida. La revisión y la corrección se incorporan después de verificar ese recorrido.

## Flujo integrado

En **Consentimientos**, el profesional ve las cuentas que tiene asignadas y puede asignar el formulario oficial de adultos o infantojuvenil. En el segundo caso registra el nombre del menor y confirma que la cuenta destinataria está autorizada para representarlo.

La cuenta destinataria consulta la plantilla de la versión asignada en el visor y entrega un PDF de hasta 5 MB. Registra el tipo de firma y las personas firmantes. El estado cambia de **Pendiente de entrega** a **Entregado**. La cuenta destinataria y el profesional actualmente asignado pueden descargar el archivo firmado desde el módulo. El detalle conserva quién asignó cada solicitud, las fechas de asignación y entrega, las indicaciones y el PDF asociado. El profesional puede solicitar otra entrega con una observación obligatoria. La solicitud nueva aparece como pendiente, avisa al cliente y conserva las entregas anteriores. La verificación formal de firmas sigue siendo manual.

Al asignar un formulario, la cuenta destinataria recibe un correo y un aviso en la bandeja. Si tiene un dispositivo suscrito, también recibe un aviso push. El panel del cliente muestra el número de consentimientos pendientes con acceso al módulo.

Al entregar el PDF se avisa al profesional actualmente asignado por correo, bandeja y push si tiene un dispositivo suscrito. El aviso abre el detalle del consentimiento. El panel muestra el PDF firmado mediante una vista previa con acceso privado y conserva la opción de descarga.

El profesional asignado puede marcar la entrega vigente como **Revisada** después de consultar el PDF. El historial registra la revisión como un evento separado y el cliente recibe un aviso. Este estado refleja una revisión manual y no condiciona las citas, los pagos ni las actividades.

El formulario oficial se consulta en una sección propia del detalle. En el panel del PDF firmado, el profesional asignado puede registrar la revisión o pedir una nueva entrega. La descarga está disponible en ese panel para el PDF firmado.
