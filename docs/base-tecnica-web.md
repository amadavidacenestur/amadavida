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
