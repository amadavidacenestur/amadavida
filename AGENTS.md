# Reglas de interfaz de Amada Vida

Aplica estas reglas a las vistas nuevas y a las vistas que modifiques en la plataforma.

- Reutiliza el layout autenticado y sus componentes shadcn-vue. Alinea contenedores, espaciado y colores con la vista equivalente existente. Las tablas de escritorio ocupan el ancho disponible del contenedor.
- Coloca los títulos, breadcrumbs y acciones globales en el encabezado de la aplicación. En móvil usa una flecha para volver en las subpáginas y conserva la navegación inferior con un máximo de cuatro opciones visibles.
- Usa el componente compartido `DataTable` con TanStack Table en los listados de escritorio. El clic o la activación por teclado de una fila abre el detalle. Los datos de las celdas se muestran como texto, con alineación superior. Los botones de la columna de acciones se alinean a la derecha y conservan su propia interacción.
- Los accesos directos de una tabla de escritorio son botones de solo ícono, con tooltip y nombre accesible. Evita un botón redundante para abrir el detalle cuando la fila ya lo abre.
- En móvil, el listado usa `MobileTableRow`: tarjeta compacta, borde completo y acceso al detalle al tocarla. Las acciones de cada registro se muestran dentro del detalle. Usa desplazamiento progresivo y filtros de estado en chips en una fila si corresponden.
- Los formularios y las vistas previas de subacciones se abren en paneles inferiores en móvil y laterales derechos en escritorio. Las acciones de los formularios ocupan el ancho disponible en móvil. Usa los componentes compartidos para selectores de fecha y confirmaciones.
- Usa `Empty` para estados vacíos, `Alert` para información que requiere atención y avisos descartables para el resultado de las acciones. Evita tarjetas decorativas fuera de los listados y paneles que ya siguen ese patrón.
- Escribe código y archivos en inglés y el texto de la interfaz en español. Después de modificar la plataforma ejecuta `composer ci:check` en `apps/platform`.

- La flecha Volver respeta la entrada anterior del historial dentro de la aplicación. Cuando no se pueda consultar ese historial, conserva un origen explícito al abrir una subpágina desde otro módulo y usa el breadcrumb del módulo de destino como último recurso. Al actualizar filtros o calendarios, conserva ese origen.
