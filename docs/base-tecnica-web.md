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

La landing y el sistema web se mantienen en el mismo repositorio. En producción deben poder funcionar en el mismo servicio de alojamiento, con publicaciones independientes cuando el proveedor lo permita. El stack del sistema sigue pendiente y debe elegirse junto con el alojamiento.

Confirmar que el proveedor puede servir la landing estática y ejecutar el backend elegido con HTTPS. Verificar también si el plan permite la base de datos, el almacenamiento privado, la restauración de respaldos y las tareas programadas que requiera el sistema. Cloudflare Pages usa Node para compilar la landing. Si se evalúa Cloudflare para el sistema, las funciones de servidor se ejecutan en Workers y hay que comprobar su compatibilidad con el backend propuesto.

- [Versión Node.js 26.13.1 LTS](https://nodejs.org/en/blog/release/v26.13.1)
- [Entorno de compilación de Cloudflare Pages](https://developers.cloudflare.com/pages/configuration/build-image/)
- [Funciones de Cloudflare Pages](https://developers.cloudflare.com/pages/functions/)
