# Tareas de implementación del agendamiento

Las tareas están registradas en el [hito Agendamiento de citas](https://github.com/amadavidacenestur/amadavida/milestone/1) y en el tablero de GitHub. Cada tarea se implementa en su propia rama y se valida manualmente con datos ficticios antes de iniciar la siguiente. Las reglas vigentes y las decisiones pendientes están en la [guía de agendamiento](agendamiento.md).

## 1. Roles y acceso

[Issue #17](https://github.com/amadavidacenestur/amadavida/issues/17)

**Historia.** Como responsable de Amada Vida, quiero que cada perfil tenga acceso a las funciones de su trabajo para proteger la agenda y los pagos.

**Criterios de aceptación**

- El registro público crea una cuenta solicitante aunque se envíe un rol distinto en la solicitud.
- Solo el administrador puede crear cuentas de asistentes. La asistente puede crear cuentas de profesionales y de solicitantes o clientes.
- Las cuentas creadas desde el panel reciben un correo de bienvenida con un enlace de activación que caduca en 24 horas. Al establecer la contraseña se verifica el correo en el mismo paso, y el enlace queda inutilizable.
- Con una sesión de cada perfil, se comprueba que el servidor permite únicamente las acciones autorizadas y deniega las solicitudes directas a funciones ajenas.

**Revisión manual.** Registrar una cuenta pública, probar el acceso a rutas de otros perfiles y verificar que las cuentas autorizadas solo vean y ejecuten sus funciones.

En un entorno de prueba, aplicar la migración desde `apps/platform` y ejecutar el seeder:

```sh
php artisan migrate
php artisan db:seed --class=AdministratorSeeder
```

El seeder crea la cuenta **Soporte Amada Vida** con el correo `soporte@amadavida.com` y una contraseña aleatoria. En el entorno de prueba, usar «Olvidé mi contraseña» con un buzón de prueba para establecer la contraseña y completar la verificación del correo. Si el correo ya pertenece a una cuenta sin rol de administrador, el seeder se detiene para que un operador autorizado revise el caso.

Desde el menú del administrador, crear una asistente. Luego iniciar sesión como asistente y crear dos cuentas, una profesional y una solicitante. Comprobar en el buzón de prueba que cada cuenta recibe la invitación de bienvenida. En una sesión sin autenticar, abrir el enlace, establecer la contraseña, iniciar sesión y verificar que ya no se solicita confirmar el correo. Reabrir el enlace para comprobar que quedó inutilizable. Verificar que la asistente no puede crear otra asistente ni un administrador. Registrar también una cuenta pública y revisar el aislamiento entre perfiles.

| Perfil | Acceso esperado en su área |
| --- | --- |
| Solicitante | /citas. |
| Profesional | /disponibilidad. |
| Asistente | /pagos y creación de cuentas de profesionales y solicitantes. |
| Administrador | Creación de cuentas de asistentes. |

Las rutas muestran la sección correspondiente para verificar el acceso. El calendario y los pagos se implementarán en sus propias tareas.

## 2. Disponibilidad por profesional

[Issue #18](https://github.com/amadavidacenestur/amadavida/issues/18)

**Historia.** Como profesional, quiero gestionar mis horas disponibles en mi calendario para decidir cuándo puedo atender.

**Criterios de aceptación**

- Puedo configurar una duración por sesión, habilitar días de atención y añadir, modificar o retirar varias franjas por día de la semana.
- Cada franja admite al menos una sesión completa y la pantalla indica cuántas caben.
- Las fechas y horas se presentan en la zona horaria de Quito.
- El sistema rechaza rangos inválidos o superpuestos e impide que una profesional modifique la disponibilidad de otra.
- Puedo limitar la vigencia, ajustar franjas por fecha y configurar pausas y un máximo diario. La reserva de clientes requiere 48 horas de anticipación como mínimo y está disponible mientras haya franjas vigentes. El calendario operativo permite consultar cualquier fecha con independencia de la ventana de reserva.
- Un horario con una cita apartada o confirmada se protege de cambios directos.

**Revisión manual.** Usar dos cuentas de profesional. Con una, configurar 50 minutos y dos franjas el lunes (09:00–12:00 y 14:00–17:00). Verificar que aparecen seis sesiones posibles. Probar un cruce, retirar una franja y guardar. Con la segunda cuenta, comprobar que la primera configuración no aparece. La protección de citas apartadas o confirmadas se verifica al integrar la issue #19.

## 3. Solicitud y apartado temporal

[Issue #19](https://github.com/amadavidacenestur/amadavida/issues/19)

**Historia.** Como solicitante, quiero elegir un turno disponible y apartarlo mientras gestiono el pago.

**Criterios de aceptación**

- Los clientes pueden solicitar horarios con 48 horas exactas o más de anticipación, dentro de la ventana de reserva.
- Como profesional, quiero registrar sesiones con mis pacientes en mi agenda. Como asistente, quiero registrar citas de clientes en la agenda del profesional correspondiente.
- El registro interno respeta las franjas, excepciones y duración configuradas por el profesional. Permite registrar citas el mismo día porque la anticipación de 48 horas aplica solo al cliente. Debe validar cruces con citas existentes y reflejar el registro en el calendario operativo.
- Cada sesión registra un motivo obligatorio. Las actividades terapéuticas se vincularán a la sesión correspondiente cuando se implemente ese módulo.
- Cada profesional gestiona su agenda. La asistente selecciona al profesional y al cliente al registrar una cita. El registro interno ocupa el horario y se muestra como «Pendiente de pago», sin vencimiento automático. La asistente puede iniciar el registro desde los listados de clientes o profesionales.
- La solicitud queda pendiente de pago, muestra su vencimiento y aparta el horario por 12 horas. La opción provisional «Registrar pago» explica el siguiente paso sin recibir pagos ni comprobantes. La recepción de comprobantes se implementa en la issue #20.
- Otra solicitud no puede ocupar un horario apartado. Al vencer sin confirmación de pago, se libera si sigue siendo elegible para una nueva solicitud.
- Dos solicitudes simultáneas no pueden obtener el mismo turno.

**Revisión manual.** Probar dos cuentas de cliente sobre el mismo turno y usar un reloj de prueba para comprobar los límites de 48 y 12 horas. Con cuentas profesional y asistente, registrar citas el mismo día, comprobar que ambas aparecen en la agenda del profesional y verificar que un horario cruzado se rechaza. Cambiar después una franja y comprobar que las citas ya registradas permanecen visibles.

## 4. Registro de transferencias

[Issue #20](https://github.com/amadavidacenestur/amadavida/issues/20)

**Historia.** Como solicitante o asistente, quiero adjuntar el comprobante y registrar los datos de la transferencia para que se pueda verificar el pago.

**Criterios de aceptación**

- Ambos perfiles pueden registrar en la solicitud el banco, la fecha y el número de voucher, y adjuntar JPG, JPEG, WebP, PNG, BMP o PDF de hasta 5 MB.
- El sistema acepta un archivo válido de exactamente 5 MB y comunica el motivo al rechazar uno mayor o de un formato diferente.
- El comprobante se conserva con acceso restringido. Su carga deja el pago pendiente de verificación.

**Revisión manual.** Registrar una transferencia desde cada perfil y verificar formato, límite y acceso a comprobantes.

El formulario está disponible en el detalle de la cita. En el VPS, configurar Nginx `client_max_body_size 6m` y PHP-FPM `upload_max_filesize=5M` y `post_max_size=6M` como mínimo para que una carga de 5 MB con sus campos llegue a Laravel. PHP-FPM también debe poder escribir en `shared/storage/app/private`.

## 5. Verificación manual y confirmación

[Issue #21](https://github.com/amadavidacenestur/amadavida/issues/21)

**Historia.** Como asistente, quiero verificar el pago desde el listado de citas para confirmar la cita. La verificación manual registra la referencia, la persona que verificó y el momento. La carga de comprobantes en la plataforma corresponde a la issue #20.

**Criterios de aceptación**

- La asistente puede consultar los datos y el archivo asociados a la solicitud.
- Solo la asistente puede confirmar una transferencia. Si el apartado sigue vigente, la cita se confirma y el horario permanece ocupado.
- Si el apartado venció, el sistema identifica el caso para revisión y evita confirmar un turno liberado.

**Revisión manual.** Verificar solicitudes con apartado vigente y vencido. Comprobar el intento de confirmación desde una cuenta solicitante.

## 6. Pago automático por PayPal

[Issue #22](https://github.com/amadavidacenestur/amadavida/issues/22)

**Historia.** Como solicitante, quiero pagar con PayPal para recibir la confirmación de mi cita cuando el proveedor confirme el pago.

**Criterios de aceptación**

- En el entorno de pruebas, una captura completada y verificada para la solicitud confirma la cita si el apartado sigue vigente.
- Un pago pendiente, rechazado o cuya captura no corresponde a la solicitud no confirma la cita.
- Repetir la notificación de una captura ya procesada conserva una sola confirmación.

**Revisión manual.** Recorrer con PayPal Sandbox los casos de pago exitoso, pendiente, fallido y notificación repetida.

## 7. Cancelación y reprogramación

[Issue #23](https://github.com/amadavidacenestur/amadavida/issues/23)

**Historia.** Como paciente con una cita confirmada, quiero solicitar un cambio dentro del plazo aplicable para ajustar mi horario.

**Criterios de aceptación**

- Con el supuesto de trabajo actual, el cambio se admite hasta 24 horas antes inclusive. El sistema informa el resultado cuando se intenta después del límite.
- Una reprogramación válida ocupa el nuevo horario y libera el anterior como una sola operación. Si el destino no está disponible, la cita original se conserva.
- Solo las personas autorizadas pueden cambiar la cita. La aplicación del mínimo de 48 horas al nuevo turno y el tratamiento del pago quedan identificados como supuestos por validar.

**Revisión manual.** Probar exactamente a 24 horas, después del corte y con un turno de destino ocupado.

## 8. Estados de cita y conexión con la landing

[Issue #24](https://github.com/amadavidacenestur/amadavida/issues/24)

**Historia.** Como visitante o solicitante, quiero acceder al agendamiento desde la landing y consultar el estado de mi cita para saber si debo realizar otra acción.

**Criterios de aceptación**

- La persona puede distinguir una solicitud pendiente, confirmada, vencida o cancelada y ver la fecha y hora que le corresponden.
- El sistema informa los cambios por el canal acordado con Amada Vida.
- «Agendar cita» abre las opciones de agendamiento sobre la página actual. Quien ya tiene cuenta accede a Mis citas. Quien llega por primera vez envía nombre, correo, WhatsApp y motivo de consulta, y confirma su uso para responder a la solicitud y coordinar la entrevista. El sistema registra cuándo se confirmó y qué versión del aviso se mostró. El registro público de cuentas está deshabilitado. Las solicitudes se guardan como registros independientes. Después de la entrevista inicial, el profesional que la atiende decide si corresponde abrir una cuenta. La asistente puede crearla y enviar la invitación de activación cuando el profesional lo indique. El equipo consulta la solicitud, hace el primer contacto y coordina la entrevista inicial. En la entrevista se acuerda el plan de atención.
- La agenda del sistema se usa para coordinar la entrevista inicial y las sesiones posteriores. Validar el traspaso del primer contacto al sistema antes de publicar el flujo.

**Revisión manual.** Desde celular y computadora, abrir «Agendar cita», probar el acceso a Mis citas y el envío del formulario como visitante y recorrer la coordinación de la entrevista inicial, el pago de prueba, la confirmación y un caso de vencimiento.

## Orden de revisión

Empezar por la tarea 1. En cada revisión, registrar el escenario probado, el resultado y las correcciones pendientes. Los límites de cancelación y reprogramación, los pagos tardíos y el canal de avisos se validarán con Amada Vida según la guía.
