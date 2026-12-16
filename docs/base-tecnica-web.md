# Base técnica de Amada Vida

La landing se desarrolla con Astro, TypeScript, Tailwind CSS y npm. Vive en `apps/landing`, genera archivos estáticos en `dist/` y usa `PUBLIC_PLATFORM_URL` en la compilación para conectar «Soy nuevo» y «Ya tengo cuenta» con la plataforma. El ejemplo local apunta a `http://localhost:8000`. Configurar la URL HTTPS de la plataforma en el alojamiento de la landing cuando estén disponibles las rutas `/primer-contacto` y `/citas`. Sin ese valor, «Agendar cita» abre el canal de WhatsApp de Amada Vida.

## Desarrollo local

La versión de referencia es Node.js 26.13.1 LTS, fijada en `apps/landing/.nvmrc`. Desde la raíz del repositorio, con Node instalado y un gestor compatible con `.nvmrc`:

```sh
cd apps/landing
nvm use
npm ci
npm run dev
```

Ejecutar `npm run build` para generar `dist/` y `npm run preview` para revisar esa compilación en local.

## Piloto para revisión de Amada Vida

El piloto se publicará en Cloudflare Pages Free con el subdominio incluido `<proyecto>.pages.dev`. La URL se confirmará al desplegar. Amada Vida revisará el contenido y dará su aprobación antes de publicar en el dominio definitivo.

| Ajuste de Cloudflare Pages | Valor |
| --- | --- |
| Directorio raíz | `apps/landing` |
| Variable de compilación | `NODE_VERSION=26.13.1` |
| Variable para controlar la instalación | `SKIP_DEPENDENCY_INSTALL=1` |
| Comando de compilación | `npm ci && npm run build` |
| Directorio de salida | `dist` |

Verificar desde un celular y una computadora que la página abre, muestra los contenidos acordados y presenta el botón provisional deshabilitado. El piloto contiene contenido público de la landing.

## Alojamiento común para producción

La landing y el sistema web se mantienen en el mismo repositorio. En producción deben poder funcionar en el mismo servicio de alojamiento, con publicaciones independientes cuando el proveedor lo permita. El sistema web está inicializado en `apps/platform` con el starter oficial de Laravel para Vue. La base utiliza Laravel, Vue 3, Inertia y shadcn-vue con autenticación integrada.

El starter incorpora inicio de sesión, registro, recuperación de contraseña y verificación de correo. Laravel Fortify permite configurar la autenticación de dos factores. El sistema debe definir la autorización por rol para pacientes, profesionales y asistentes.

Confirmar que el alojamiento de producción pueda servir la landing estática y ejecutar Laravel con PHP, HTTPS y el directorio público configurado. El motor de base de datos y el plan se decidirán según el alojamiento. También deben contemplarse correo, almacenamiento privado, respaldos y tareas programadas. Cloudflare Pages se usa para el piloto estático de la landing.

La plataforma utiliza un único tema claro. Los tokens semánticos de shadcn-vue se mantienen en `apps/platform/resources/css/app.css` y reproducen la paleta violeta y lila de la landing. El logotipo y DM Sans se sirven como archivos locales.

- [Starter oficial de Laravel para Vue](https://laravel.com/starter-kits)
- [Autenticación en los starter kits](https://laravel.com/docs/13.x/starter-kits)

- [Versión Node.js 26.13.1 LTS](https://nodejs.org/en/blog/release/v26.13.1)
- [Entorno de compilación de Cloudflare Pages](https://developers.cloudflare.com/pages/configuration/build-image/)

## Protección del primer contacto

La plataforma puede usar Cloudflare Turnstile en modo invisible. Para activarlo, crear un widget de tipo **Invisible** para el dominio donde se sirve el formulario. Configurar `APP_URL` con esa URL y establecer `TURNSTILE_ENABLED=true`, `TURNSTILE_SITE_KEY` y `TURNSTILE_SECRET_KEY` en Laravel. Usar claves independientes para revisión y producción. El servidor verifica el token, la acción y el dominio con Siteverify. Cloudflare recibe el token y la clave del servidor en esta verificación, sin el contenido del formulario.

El formulario enlaza al aviso de privacidad de Turnstile cuando la protección está activa. Antes de activar el modo invisible en producción, incorporar esa referencia en la política de privacidad de Amada Vida. [Configuración del modo invisible](https://developers.cloudflare.com/turnstile/concepts/widget/) · [Aviso de privacidad de Turnstile](https://www.cloudflare.com/turnstile-privacy-policy/)


## Instalación y notificaciones de la plataforma

Compilar con `npm run build` y aplicar las migraciones de Laravel para crear las tablas de notificaciones y suscripciones. En la plataforma desplegada con HTTPS, el menú móvil **Más** y la configuración incluyen **Instalar aplicación**.

La bandeja de la asistente guarda en base de datos cada aviso de primer contacto, con el estado de lectura y un enlace al detalle restringido. Para habilitar los avisos push, generar un par de claves VAPID con `php artisan webpush:vapid` para cada entorno y configurar `VAPID_SUBJECT` con la URL de la plataforma o un contacto `mailto:`. Mantener `VAPID_PRIVATE_KEY` en la configuración privada del servidor. Ejecutar un trabajador de cola con `php artisan queue:work` para despachar los avisos. Cada usuario activa su dispositivo desde la configuración de notificaciones. El botón **Enviar notificación de prueba** usa la misma cola y envía un aviso genérico a los dispositivos registrados de esa cuenta. En iOS y iPadOS 16.4 o posterior, abrir la aplicación desde el icono de la pantalla de inicio y activarla allí. El aviso que aparece fuera de la plataforma usa texto genérico, sin nombres ni detalles de la consulta.

## Despliegue de pruebas de Laravel

El workflow **Desplegar plataforma de pruebas** se ejecuta manualmente en GitHub Actions. Publica la revisión seleccionada de Laravel en `https://amadavida.bvelastegui.dev`. GitHub requiere que el archivo del workflow esté primero en la rama predeterminada para habilitar el disparo manual. [Ejecución manual de workflows](https://docs.github.com/en/actions/how-tos/manage-workflow-runs/manually-run-a-workflow)

Configurar el entorno `pruebas` en GitHub. Para usuario, ruta, host y puerto se admiten secretos o variables del entorno. Si se definen ambos, el secreto tiene prioridad.

| Tipo | Nombre | Valor |
|---|---|---|
| Secreto o variable | `VPS_SSH_USER` | Usuario de despliegue sin privilegios de administración |
| Secreto o variable | `VPS_DEPLOY_PATH` | Directorio absoluto de despliegue, por ejemplo `/var/www/amadavida-pruebas` |
| Secreto o variable opcional | `VPS_SSH_HOST` | Host de acceso SSH directo. Por defecto, `amadavida.bvelastegui.dev` |
| Secreto o variable opcional | `VPS_SSH_PORT` | Puerto de acceso SSH. Por defecto, `22` |
| Secreto | `VPS_SSH_KEY` | Clave privada dedicada al despliegue |
| Secreto | `VPS_KNOWN_HOSTS` | Entrada de OpenSSH del VPS, verificada con el administrador del servidor |

El VPS necesita PHP 8.5 CLI y FPM, Composer 2 y acceso a los paquetes bloqueados por Composer. El usuario SSH debe escribir en el directorio de despliegue. Agregar el usuario SSH al grupo `www-data` y abrir una nueva sesión. Nginx debe poder atravesar la raíz del despliegue, y PHP-FPM debe poder escribir en `shared/storage`. El script configura `releases` para heredar el grupo `www-data` y publica cada versión con el usuario SSH como propietario y con permisos de lectura y recorrido para ese grupo. La extracción conserva los permisos del directorio de la versión, aunque la raíz del paquete se haya creado con modo `0700`. Preparar `shared/.env` con `APP_URL=https://amadavida.bvelastegui.dev`, una `APP_KEY` persistente, `APP_DEBUG=false`, cookies seguras y credenciales de una base de datos de pruebas. Para SQLite, guardar el archivo en `shared` y usar una ruta absoluta. El despliegue crea los subdirectorios de Laravel que falten en `shared/storage`. El usuario SSH necesita permisos para crearlos y PHP-FPM debe poder escribir en ellos.

Configurar Nginx con TLS, acceso desde localhost y raíz en `VPS_DEPLOY_PATH/current/public`. Para Laravel, usar `try_files $uri $uri/ /index.php?$query_string` y apuntar PHP-FPM a `$realpath_root$fastcgi_script_name` para que lea la versión que señala `current`. El workflow comprueba primero el acceso SSH, los directorios compartidos y el TLS local. Un HTTP 404 en `/up` durante esa comprobación puede ser normal antes del primer despliegue. Tras publicar, el workflow exige que Laravel responda en `/up` y compara el service worker servido por Nginx con el de la versión compilada. Si Nginx usa una ubicación estática para los archivos `.js`, añadir `location = /service-worker.js { try_files $uri /index.php?$query_string; }` para que Laravel atienda esa ruta.

Cada despliegue crea una versión independiente, comparte `.env` y `storage`, ejecuta migraciones y prepara las cachés con `php artisan optimize` antes de cambiar `current`. Las vistas compiladas se guardan por versión para que la optimización no borre las de la versión activa. El log muestra por separado los códigos HTTP de `/up` y `/service-worker.js`. Si falla la comprobación web, vuelve a la versión anterior sin revertir migraciones. En el primer intento retira `current` y conserva el directorio de la versión en `releases`. Después de verificar Nginx y reiniciar la cola, el script conserva la versión activa y la anterior para rollback. En el primer despliegue exitoso conserva solo la activa. Si falla la verificación, se conserva el historial para diagnóstico. Usar migraciones compatibles con ambas versiones y conservar un respaldo de la base de pruebas. Para activar los avisos push, mantener un trabajador de cola que arranque desde `current` y se reinicie al terminar. Usar datos ficticios en este entorno. [Entornos de despliegue en GitHub Actions](https://docs.github.com/en/actions/concepts/workflows-and-actions/deployment-environments)


Si falla el envío push en el VPS, comprobar que `APP_URL` corresponde al dominio HTTPS y configurar explícitamente `VAPID_SUBJECT=https://amadavida.bvelastegui.dev` en pruebas. Tras editar el entorno, ejecutar `php artisan config:cache` y `php artisan queue:restart` desde la versión activa. Con `QUEUE_CONNECTION=database`, mantener `php artisan queue:work` bajo el gestor de servicios del VPS. `queue:restart` pide al trabajador que salga y el gestor debe volver a iniciarlo. Revisar `php artisan queue:failed` y los registros de Laravel para distinguir trabajos fallidos de rechazos HTTP del proveedor. Conservar el par de claves VAPID existente para que las suscripciones sigan siendo válidas.

Un trabajo de cola procesado puede recibir un rechazo del proveedor. Si el log muestra HTTP 403 de FCM, renovar la suscripción del navegador con la clave pública actual. Si una suscripción nueva también falla, comprobar que ambas claves VAPID formen un par, que web y worker lean la misma configuración y que el reloj del VPS esté sincronizado. El aviso local comprueba la presentación del navegador. El envío de prueba registra por separado la aceptación del proveedor.

## Datos para la revisión de la clienta

Ejecutar el seeder explícitamente desde la plataforma en pruebas, con el usuario de despliegue. El entorno debe ser `staging`, `testing` o `local`.

```bash
cd /var/www/amadavida/current
php artisan db:seed --class=ClientReviewSeeder
```

Al crear las cuentas por primera vez, la consola muestra el correo y una contraseña distinta para cada perfil. Compartir las contraseñas por un canal privado. Una segunda ejecución conserva las cuentas, las contraseñas y el avance de los casos existentes.

| Perfil | Correo | Qué revisar |
| --- | --- | --- |
| Asistente | `asistente@demo.amadavida.test` | Gestionar una solicitud nueva, agendar una entrevista y revisar pagos. |
| Profesional | `profesional@demo.amadavida.test` | Consultar la agenda y registrar la conclusión de una entrevista de prueba. |
| Cliente | `cliente@demo.amadavida.test` | Consultar citas, probar una reserva y registrar una transferencia ficticia. |

Los correos y números de contacto son ficticios. Para probar un pago en línea, usar el entorno Sandbox de PayPal.

### Programador de tareas de Laravel

El entorno de la plataforma debe ejecutar `php artisan schedule:run` cada minuto desde el directorio de la versión activa (`/var/www/amadavida/current` en pruebas), con el usuario que ejecuta las tareas de Laravel. El programador ejecuta `care-packages:process-validity` para vencer paquetes, cancelar citas y generar recordatorios. El trabajador de cola procesa sus envíos por correo y push.
