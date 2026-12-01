# Base técnica de Amada Vida

La landing se desarrolla con Astro, TypeScript, Tailwind CSS y npm. Vive en `apps/landing`, genera archivos estáticos en `dist/` y mantiene el botón «Agendar cita» deshabilitado en el piloto.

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

La bandeja de la asistente guarda en base de datos cada aviso de primer contacto, con el estado de lectura y un enlace al detalle restringido. Para habilitar los avisos push, generar un par de claves VAPID con `php artisan webpush:vapid` para cada entorno y configurar `VAPID_SUBJECT` con la URL de la plataforma o un contacto `mailto:`. Mantener `VAPID_PRIVATE_KEY` en la configuración privada del servidor. Ejecutar un trabajador de cola con `php artisan queue:work` para despachar los avisos. Cada asistente activa el dispositivo desde la configuración de notificaciones. El aviso que aparece fuera de la plataforma usa texto genérico, sin nombres ni detalles de la consulta.
