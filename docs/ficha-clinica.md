# Ficha clínica psicológica

La ficha implementa NEC-03, RF-001 y HU-005 a partir de la estructura de historia clínica provista por Amada Vida.

- **Pacientes** muestra al profesional las personas que tiene asignadas. El detalle abre con el resumen y las acciones de atención. Cada sección se edita desde su propio panel y se guarda de forma independiente.
- El paciente completa su identificación al activar la cuenta y puede actualizarla en su perfil. La cédula es obligatoria, conserva ceros iniciales y debe contener diez dígitos. La base de datos garantiza su unicidad. La edad se calcula a partir de la fecha de nacimiento. El profesional registra la fecha de evaluación psicológica.
- El motivo de la solicitud de primer contacto se presenta como dato de origen. Para pacientes que ingresaron sin solicitud, el profesional puede registrar el motivo al guardar el historial.
- Los formularios de historia y plan de atención son los mismos en la cita y en la ficha. En una entrevista confirmada se habilitan desde el inicio. Si la persona todavía carece de cuenta, se guardan en un expediente vinculado a la entrevista. Cuando asistencia crea la cuenta, el expediente queda asociado al paciente. En continuidad, al crear la cuenta se asigna al profesional que atendió la entrevista. En derivación, se asigna al profesional de destino al crear la cuenta.
- La evolución se puede registrar desde el paciente o desde el detalle de una cita confirmada que ya comenzó. Las notas registradas en una cita toman su fecha en hora de Quito. Desde el paciente se puede vincular una cita finalizada o registrar una fecha de sesión. Cada nota conserva su autor.
- Los campos clínicos y las notas se guardan cifrados. Solo el profesional asignado puede acceder a la ficha. Hasta que exista una asignación, el profesional de la entrevista puede acceder a los formularios desde esa cita. En una derivación, la ficha pasa al profesional de destino. La conclusión original de la entrevista sigue visible según el acceso existente a esa cita.
- La cédula es el único campo de identificación obligatorio en la activación. Los catálogos de sexo, género e instrucción se comparten entre activación y perfil. El nivel de instrucción recoge los sistemas actual y tradicional de Ecuador según el INEC.

[Referencia del INEC sobre nivel de instrucción](https://www.ecuadorencifras.gob.ec/documentos/web-inec/ENDI/Manual_del_encuestador_ENDI_R1.pdf#page=34)

Desde **Clientes**, asistencia puede corregir el nombre y los datos de identificación con las mismas validaciones que usa el perfil. Desde **Pacientes**, el profesional ve la última cita confirmada que ya terminó, puede registrar evolución y abrir la agenda con el paciente seleccionado. La cita confirmada con paciente también permite abrir ese flujo para la próxima sesión.

La acción **Derivar paciente** está disponible en la ficha para el profesional asignado y también desde el detalle de sus citas con ese paciente. Requiere un motivo, valida los datos antes de solicitar confirmación y guarda el motivo cifrado. Las citas existentes conservan su profesional. El registro, los pagos confirmados, las reprogramaciones, las cancelaciones y la conclusión de entrevista se muestran como eventos en la cronología de la cita.

## Paquetes del plan de atención

El profesional asignado puede vincular un paquete al plan desde la ficha del paciente. Cada paquete registra las sesiones incluidas, el precio acordado, la fecha y quién lo vinculó. El equipo puede seleccionar el paquete al agendar. Una cita confirmada ocupa una de sus sesiones sin generar un saldo individual. La reprogramación conserva la cobertura y la cancelación libera la sesión. Solo se puede vincular un nuevo paquete cuando se hayan registrado como realizadas todas las sesiones del anterior. El saldo se consulta en **Pagos y saldos**.


## Agendamiento y saldo por sesiones

Asistencia puede agendar o reprogramar en horarios disponibles del mismo día, a partir de la hora actual de Quito. Se validan los cruces y bloqueos. Las sesiones regulares agendadas por el equipo quedan confirmadas con la tarifa de la sesión guardada al reservar. El saldo se puede pagar después de la atención por transferencia o PayPal y queda visible para el cliente y para Asistencia. Los apartados iniciados desde el portal y las entrevistas pagadas que provienen de solicitudes sin cuenta conservan su vencimiento.

La página **Pagos y saldos** muestra el total, los abonos confirmados y el saldo de cada paquete. Los abonos por transferencia se registran con comprobante y Asistencia los confirma. PayPal Sandbox aplica el abono al completar la captura. Los abonos en revisión reservan su importe para evitar sobrepagos y todavía no reducen el saldo pendiente. Las sesiones individuales mantienen su propio saldo.


## Asistencia y cargos

Después del horario de una cita regular, el profesional abre **Cerrar sesión** e indica si se realizó. Si se realizó, guarda la nota de evolución junto con el cierre. Cada cita admite una única nota vinculada. Solo las sesiones marcadas como realizadas generan un cargo. Una sesión no realizada no consume el paquete. La agenda conserva el historial de esa cita. El precio acordado del paquete se muestra aunque el saldo exigible sea cero.

Al registrar la primera sesión realizada de un paquete, se verifica cuánto se ha confirmado. Un abono de al menos el 50 % conserva el descuento y el precio se distribuye entre las sesiones efectivamente realizadas. Con menos del 50 %, se aplica la tarifa individual vigente al momento de registrar la primera sesión realizada. Los abonos confirmados, incluidos los posteriores, se descuentan de los cargos de esas sesiones. Si exceden lo consumido, se muestran como saldo a favor del paquete.
