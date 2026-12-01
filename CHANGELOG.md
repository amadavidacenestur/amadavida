# Registro de cambios de Amada Vida

## Sin publicar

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
