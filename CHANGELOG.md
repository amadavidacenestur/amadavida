# Registro de cambios de Amada Vida

## Sin publicar

- Registra PayPal.Me como pago manual y agrega el selector de bancos de Ecuador para citas y paquetes. PayPal Checkout queda desactivado por defecto.

- La asignación de actividades permite ajustar fechas, frecuencia e indicaciones para cada actividad de un lote.

- El catálogo permite explorar actividades con filtros facetados y vista rápida, asignar varias desde la tabla y guardar protocolos privados a partir de la selección.

- Unifica la asignación de actividades individuales, por categoría y por protocolo, con vista previa y programación por semana.

- Incorpora un catálogo clínico maestro con 18 actividades, taxonomía cerrada e instrucciones diferenciadas para profesionales y pacientes.

- Las ediciones del catálogo de actividades crean una nueva versión y conservan el material de las asignaciones anteriores.

- Agrupa las actividades del catálogo por categoría, permite asignarlas por lote y muestra el total asignado en la ficha del paciente.

- El profesional puede guardar actividades con material adjunto en un catálogo privado y reutilizarlas para asignarlas a sus pacientes.

- Permite a la asistente y al profesional registrar un primer contacto y agendar su entrevista inicial desde el formulario de citas.

- Las citas individuales registradas por un profesional quedan pendientes de pago. El correo al paciente indica el importe y las sesiones realizadas sin pago confirmado aparecen en Pagos y saldos.

- Permite al paciente descargar el formulario de consentimiento asignado y al profesional registrar su motivo de consulta por separado.
- Agrega vigencia, prórrogas con motivo, cancelación por vencimiento y recordatorios de pago para paquetes de sesiones.

- Permite asignar actividades terapéuticas a un paciente y consultar su avance. El paciente recibe un aviso y puede registrar el progreso o marcar la actividad como completada.

- Vincula paquetes al plan de atención, registra abonos por transferencia o PayPal Sandbox y permite agendar sesiones cubiertas por el paquete.

- Se incorpora el directorio de pacientes asignados y su ficha clínica privada. El profesional puede guardar la historia de consulta, el plan de atención y las notas de evolución desde una cita o ficha. La identificación se completa en la activación y se puede actualizar desde el perfil del cliente.

- El profesional puede registrar la revisión manual de un consentimiento entregado y avisar al cliente.

- Se integra la asignación y entrega privada de los consentimientos oficiales de adultos e infantojuvenil, con historial de asignaciones, solicitud de nueva entrega, notificaciones y vista previa del PDF firmado.

- El cliente, el profesional y la asistencia reciben avisos por correo, bandeja y push al registrar, confirmar, reprogramar o cancelar citas.

- Las citas confirmadas se pueden cancelar o reprogramar con los plazos del piloto, historial de cambios y conservación del pago.

- Se incorpora un seeder para la revisión en pruebas con accesos ficticios de asistente, profesional y cliente, solicitudes y citas de ejemplo.

- Se distingue el aviso local del envío push y se registra la aceptación de las pruebas por el proveedor. Se renuevan las suscripciones de dispositivos que conservan una clave VAPID anterior.

- Se centra el logo de acceso en móvil y se configura la barra de estado de la aplicación instalada en iOS. Se añade un aviso push de prueba y diagnóstico de rechazos del proveedor.

- El directorio administrativo muestra el último inicio de sesión y permite restablecer el doble factor o eliminar las claves de acceso de una cuenta con confirmación de contraseña.

- El administrador puede invitar a asistentes y profesionales y consultar cifras de cuentas, solicitudes y citas desde el panel.

- El panel de todos los perfiles explica los beneficios de las notificaciones push y permite activarlas en el dispositivo. El widget se oculta una vez activadas.

- Las notificaciones push avisan con un sonido y actualizan las solicitudes, citas, comprobantes y derivaciones en las vistas del equipo.

- El panel de la asistente reúne solicitudes por gestionar, comprobantes por confirmar y citas del día. El descarte de una solicitud requiere un motivo que se guarda cifrado.

- Solicitudes distingue las derivaciones y los descartes. Al crear un perfil derivado se asigna al profesional de destino. El detalle de la entrevista incluye el motivo y los datos de contacto para el equipo autorizado.

- La agenda permite bloqueos personales privados que excluyen horarios de reserva. El panel profesional enlaza a la configuración inicial de disponibilidad.

- El panel del profesional muestra su agenda del día, sus próximas citas confirmadas y las entrevistas pendientes de conclusión.

- Las citas confirmadas generan un aviso para el profesional y un correo de confirmación para el solicitante sin cuenta. Las citas del calendario enlazan a su detalle.

- El profesional registra la conclusión de la entrevista inicial. La asistente consulta el resultado y puede crear el perfil cuando la atención continuará. La nota clínica queda reservada al profesional que atendió la entrevista.

- La primera cita regular fija el profesional del cliente. Solo el profesional asignado puede derivarlo. El panel del cliente muestra sus próximas citas confirmadas y los pagos pendientes.

- La asistente puede agendar entrevistas iniciales desde las solicitudes. La tarifa es configurable y, cuando vale cero, el horario se confirma sin pago. La asistente gestiona el pago desde Solicitudes y puede crear e invitar al cliente cuando la entrevista está agendada.

- Se incorpora el pago de citas por PayPal Sandbox con tarifa configurable de 20 USD por defecto y confirmación automática tras validar la captura.
- La persona solicitante revisa y confirma el horario antes de iniciar el apartado de 12 horas. En móvil, la confirmación se abre en un panel inferior.

- Se incorpora el código del proyecto `PRYAV202611` al levantamiento de requerimientos.
- Se documentan las reglas de commits semánticos, atómicos y en español, el versionamiento semántico y la actualización obligatoria de este registro en cada PR.
- Se oficializan los roles del equipo, se registra la responsabilidad de Scrum Master y se documenta el uso de Kanban en el proyecto.
- Se documenta el problema de la gestión operativa dispersa y su impacto en la agenda, los cobros y el seguimiento de pacientes.
- Se fija Node.js 26.13.1 LTS para la landing y se documentan el piloto en Cloudflare Pages y el requisito de alojamiento común para producción.
- Se incorpora la página pública adaptable de Amada Vida con el lema de la marca, las áreas de atención y el recorrido de la primera consulta.
- Se presentan los perfiles del equipo con retratos de medio cuerpo y una portada con el retrato de Kelly. Los fondos de consultorio son ilustrativos.
- Se añaden accesos directos a WhatsApp, correo e Instagram y navegación secundaria en el pie de página. El botón «Agendar cita» permanece deshabilitado.
- Se aplica DM Sans al texto y se incorporan iconos, resaltado al pasar el cursor y animaciones que respetan la preferencia de movimiento reducido.
- Se amplía el levantamiento con los objetivos, el alcance, los actores, los procesos actuales y las necesidades.
- Se prepara la trazabilidad de necesidades, requisitos, historias y criterios de aceptación, junto con el flujo preliminar de citas.
- Se documenta la firma y entrega del consentimiento informado por la plataforma, con firma de los padres para el formulario infantojuvenil.
- Se documentan las restricciones, los riesgos, la aplicación de Kanban y los entregables del proyecto (issue #10).
- Se detallan las reglas del calendario, el pago manual y por PayPal, y la anticipación de citas y cambios para la validación con Amada Vida.
- Se define el registro de transferencias con comprobantes en JPG, JPEG, WebP, PNG, BMP o PDF de hasta 5 MB para la persona solicitante y la asistente.
- Se documenta la entrega de consentimientos en PDF con firma electrónica o firma física escaneada.
- Se define el apartado de citas durante 12 horas y la liberación del horario al vencer sin pago confirmado.
- Se define Laravel con Vue, Inertia y shadcn-vue como base del sistema web y del calendario interno.
- Se inicializa la plataforma web de Amada Vida en apps/platform con el starter oficial de Laravel para Vue.
- Se incorporan los roles y el control de acceso a las áreas de agendamiento (issue #17).
- Se habilita la creación de cuentas según el rol y la activación por correo de bienvenida (issue #17).
- Se inicializa la cuenta de administración de Soporte Amada Vida mediante un seeder (issue #17).
- Se aplica a la plataforma el tema único de Amada Vida mediante tokens de shadcn-vue y se retira el modo oscuro.
- Cada profesional puede configurar su duración de sesión y sus franjas semanales de atención en la hora de Quito (issue #18).
- Se añaden vigencia, anticipación máxima, excepciones por fecha, pausas y límite diario a la configuración de disponibilidad (issue #18).
- Se incorpora una vista mensual de las sesiones que admite la configuración de disponibilidad, con detalle de horarios por fecha (issue #18).
- Se incorpora Agenda como acceso al calendario profesional y se ubica la disponibilidad en su configuración, con navegación desde el encabezado (issue #18).
- El detalle diario de la agenda se presenta en una lista y la vista previa de configuración indica con puntos cuántos turnos admite cada día (issue #18).
- Las franjas semanales y las excepciones permiten seleccionar horas en incrementos de 15 minutos (issue #18).
- La agenda muestra la ventana de reserva y distingue los días con turnos disponibles de las excepciones por fecha (issue #18).
- Se distingue el calendario operativo de la vista previa de reservas de clientes y se documenta el registro interno de citas por profesionales y asistentes (issues #18 y #19).
- La asistente puede consultar los listados de clientes y profesionales y crear cuentas desde cada listado (issue #17).
- Los clientes pueden apartar sesiones que quedan pendientes de pago durante 12 horas. La Agenda permite registrar citas dentro de las franjas del profesional y evita cruces (issue #19).
- Mis citas incluye un calendario para solicitar sesiones, historial y un motivo de consulta obligatorio cifrado. Citas, Clientes y Profesionales usan Data Table para buscar, filtrar y paginar.
- La asistente puede verificar manualmente el pago desde el listado de citas y registrar su referencia (issue #21).
- El formulario de primer contacto sustituye el registro público de cuentas. Comparte el diseño de acceso, registra la confirmación de uso de datos y permite configurar Turnstile invisible (issue #24).
- La asistente gestiona el primer contacto desde Solicitudes. El motivo cifrado se consulta bajo demanda y el profesional decide después de la entrevista si corresponde crear una cuenta.
- Los formularios de la plataforma muestran los errores de validación devueltos por Laravel.
- Citas ajusta el ancho de sus columnas, separa fecha y hora y representa los estados con iconos accesibles.
- Solicitudes, Clientes y Profesionales ajustan sus columnas y muestran los estados con iconos accesibles. La fecha y hora de recepción se separan en Solicitudes.
- Los iconos de estado se centran y las acciones se alinean a la derecha en Citas, Solicitudes, Clientes y Profesionales.
- Se retira la columna de aceptación del uso de datos del listado de Solicitudes, ya que el formulario exige esa confirmación al enviar.
- La plataforma utiliza una barra inferior de hasta cuatro accesos en móvil y una flecha para regresar desde las subpáginas.
- La navegación móvil reúne la cuenta y los accesos secundarios en Más y muestra las acciones principales en un botón flotante.
- Los listados móviles muestran un borde completo por registro, agrupan los datos y reservan espacio para las acciones.
- Los listados móviles cargan más registros al desplazarse, mientras las tablas de escritorio conservan la paginación.
- Los filtros móviles se integran con la búsqueda y muestran chips de estado, un calendario y un selector de profesional desde paneles inferiores.
- Las listas móviles de citas, solicitudes, clientes y profesionales abren páginas de detalle al tocar un registro. Las acciones de cada registro quedan disponibles en su detalle.
- Los estados de las listas móviles y sus detalles se muestran como badges con icono y texto.
- Vite genera el service worker de Amada Vida para la instalación y la caché de recursos estáticos. La plataforma admite recordar la sesión durante 30 días en el dispositivo y prepara la recepción de avisos push genéricos.
- Se habilitan la instalación desde la plataforma, la bandeja de primer contacto con historial en base de datos y los avisos push por dispositivo para la asistente.
- Se prepara el despliegue manual de la plataforma de pruebas al VPS mediante GitHub Actions y SSH, con comprobación de Nginx.
- El workflow de pruebas compila los recursos de Vite antes de ejecutar Pest para que las pruebas dispongan del manifiesto.
- El despliegue acepta la configuración SSH existente en GitHub Secrets y comprueba el acceso y los requisitos del VPS antes de compilar.
- Se compacta la navegación móvil, se retira el símbolo repetido de la portada y se mantiene «Agendar cita» visible al desplazarse.
- «Agendar cita» abre las opciones de primer contacto y acceso para clientes con cuenta cuando se configura la URL de la plataforma (issue #24).
- El despliegue prepara los directorios compartidos de Laravel que falten antes de compilar.
- El despliegue registra la activación de current y el resultado HTTP de cada comprobación de Nginx.
- La persona solicitante y la asistente pueden registrar los datos de una transferencia y adjuntar un comprobante de hasta 5 MB en el detalle de la cita (issue #20).
- La asistente puede ver el comprobante en la plataforma, confirmar con el voucher existente y registrar una cita como confirmada si el pago ya fue verificado (issue #21).
- El formulario de pago usa un panel inferior en móvil. Al guardar una cita con pago verificado, la asistente registra los datos de transferencia y puede adjuntar un comprobante.
- El despliegue publica con el usuario SSH y el grupo `www-data` y conserva la versión activa y la anterior para rollback tras verificar Nginx. Ejecuta `artisan optimize` antes de activar la versión.
