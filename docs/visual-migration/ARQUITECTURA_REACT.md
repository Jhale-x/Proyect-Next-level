# Arquitectura React de la migración

## Estado actual

Laravel conserva rutas, guards, middleware, controladores, consulta, validación y persistencia. React es la capa de presentación. Las rutas migradas devuelven `resources/views/react/utility-module.blade.php`, que proporciona CSRF, carga Vite, serializa el payload con `Illuminate\Support\Js::from` y monta `resources/js/react/utility.jsx`.

La entrada importa `MainLayout` y el módulo de presentación `pages/utility-module.jsx`. El payload incluye rol, datos de usuario, rutas de navegación, logout y datos del módulo. El marco usa sidebar específica por rol, topbar existente y estilos `layout.css`; el módulo agrega CSS con prefijo `nl-utility` para limitar colisiones con Bootstrap.

Componentes funcionales actuales en el módulo compartido:

- `Tools`: tarjetas de navegación y elemento estático.
- `Support`: tarjetas de contactos; teléfonos siguen siendo texto, sin agregar acción `tel:`.
- `Organizations`: filtros visuales y contenido ya presente en la página administrativa.
- `Announcements`: lectura de anuncios por rol.
- `Calendar`: navegación temporal y vistas diaria/semanal.
- `Activities`: línea de tiempo y filtros locales existentes.

## Transporte de datos

- El controlador reutiliza el resultado ya filtrado por audiencia y lo transforma a un payload de presentación con los atributos ya utilizados por las vistas Blade.
- No se introducen endpoints de lectura/escritura nuevos para estos módulos.
- Formularios CRUD de Administración, mensajes, curso y libro de notas no se integran por esta capa todavía; usan sus contratos de servidor existentes y permanecen como siguientes módulos.
- La salida del payload se codifica con `Js::from`; valores de anuncios/actividades se representan como texto React y no como HTML sin escapar.
- `?legacy=1` restaura Blade donde existe. Para `auxiliar.activity` no había vista Blade, así que se conserva la ruta y se devuelve React incluso con ese parámetro.

## Reglas de composición

- Reutilizar `MainLayout` cuando navegación/rol corresponden; no compartir menú indiscriminadamente.
- Mantener interfaces funcionales centradas en su módulo (timeline, calendario), no convertirlas en dashboards.
- Los filtros en UI solo replican los filtros locales preexistentes; no se simula persistencia.
- Los componentes de calendario calculan el día seleccionado en hora local y reciben la fecha “hoy” del servidor para respetar el contrato de query `fecha`.
- Los módulos existentes ya migrados (dashboard, página institucional admin/pública, cursos y usuarios) siguen siendo referencias; no se reconstruyen.

## Próximos límites

Antes de módulos que leen columnas/relaciones, se debe revisar `git status`, consumidores, validadores y esquema real. No se consultará ni escribirá en `.env` de puerto 3306. Pruebas de persistencia quedan bloqueadas hasta tener disponible y verificada la instancia aislada autorizada.

## Actualización del lote

El Dashboard del Alumno se integró usando la colección de cursos ya entregada por el controlador. `VisualMigrationPayload` aporta la navegación del rol y la vista agrega nombre, tarjetas de cursos y enlace al catálogo existente. `?legacy=1` mantiene el render Blade. No se añadieron rutas, consultas, campos de base de datos ni reglas académicas.

## Actualización del lote

Se integró el dashboard docente sobre los datos existentes del controlador: cuatro métricas, cinco actividades recientes y los cursos asignados. Los enlaces apuntan a destinos activos existentes. El controlador conserva su consulta original y el fallback Blade `?legacy=1`.
