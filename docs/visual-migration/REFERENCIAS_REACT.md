# Referencias React existentes

## Alcance revisado

Las cuatro referencias administrativas activas son Dashboard, Cursos, Usuarios/registro y Página institucional. Se montan en wrappers Blade con payload serializado desde el servidor. No constituyen una aplicación CRUD desacoplada: conservan formularios Laravel, CSRF y endpoints ya existentes.

| Página | Entrada React | Vista wrapper | Componente/payload |
|---|---|---|---|
| Dashboard | `resources/js/react/admin.jsx` | `Admin/dashboard-react.blade.php` | `pages/admin/dashboard.jsx`, `window.nextLevelAdminDashboard` |
| Cursos | `resources/js/react/admin-courses.jsx` | `Admin/courses-react.blade.php` | `pages/admin/courses.jsx`, `window.nextLevelAdminCourses` |
| Usuarios | `resources/js/react/admin-users.jsx` | `Admin/users-react.blade.php` | `pages/admin/users.jsx`, `window.nextLevelAdminUsers` |
| Institucional | `resources/js/react/admin-institucional.jsx` | `Admin/pagina-institucional-react.blade.php` | `pages/admin/institucional.jsx`, `window.nextLevelAdminInstitutional` |

`resources/js/react/main.jsx` y `Auth/react-login.blade.php` son otra entrada React de acceso público/intranet, no una de las cuatro referencias administrativas. No se incluye autenticación en las migraciones de este plan sin aprobación separada.

## Lenguaje visual observado

- Identidad institucional azul marino con acento rojo, fondos gris azulado muy claro y superficies blancas.
- Barra lateral oscura con degradado, navegación activa roja y barra superior blanca; ambas forman el marco `MainLayout`.
- Tipografía de interfaz Inter/Segoe UI y títulos con Georgia en las reglas compartidas revisadas.
- Tarjetas, radios amplios, sombras discretas, iconografía, encabezados tipo hero con imagen de campus y tablas dentro de contenedores desplazables.
- Diseño adaptable mediante CSS propio y reglas de quiebre del sidebar/topbar; el marco contempla colapso y menú móvil.
- Las páginas son componentes funcionales con estado local, datos iniciales del servidor y `fetch` para consultas/guardado puntual. Los formularios convencionales mantienen el ciclo de validación y redirección Laravel.

## Análisis de las cuatro capturas oficiales

Las capturas aportadas muestran las páginas a resolución de escritorio. El análisis considera el área de Next Level y excluye deliberadamente la interfaz del navegador. Se toman como referencia de apariencia, mientras que la existencia de cada interacción se confirma con los componentes React y `FUNCIONALIDADES.md`.

### Elementos compartidos

- **Marco y distribución:** sidebar fija azul marino a la izquierda, área de trabajo en gris azulado muy claro y topbar blanca horizontal. El área principal respira con márgenes de aproximadamente 24 px y paneles separados por espacios consistentes.
- **Sidebar:** emblema y nombre del colegio en la cabecera; navegación vertical con icono y etiqueta; elemento activo en bloque rojo con esquinas redondeadas y chevron. En el pie aparece la frase institucional con pequeño acento rojo.
- **Topbar:** control de menú, campo de búsqueda amplio, icono de campana, avatar circular con iniciales, nombre y rol del usuario, y control de perfil. La captura muestra esos affordances, pero no prueba que la búsqueda común o la campana tengan comportamiento funcional; ver límites de comportamiento arriba.
- **Color y jerarquía:** navy para identidad y texto principal, rojo para selección/acción principal, azules claros para información secundaria, superficies blancas y fondo frío. Titulares grandes serif; etiquetas, ayudas, navegación y valores auxiliares en tipografía sans serif. Los encabezados de panel emplean serif de menor tamaño.
- **Paneles y controles:** tarjetas blancas con esquinas redondeadas y sombra tenue; líneas/bordes azul grisáceo claros; campos blancos con borde fino, icono en celda lateral y etiqueta visible; botones primarios rojos, secundarios claros. Iconografía lineal/monocroma en navegación y botones.
- **Banner:** imagen del campus con overlay navy, breadcrumbs o eyebrow, título serif blanco/azul según la luminosidad, texto de apoyo y subrayado/acento rojo. Frase institucional a la derecha. En el dashboard el banner tiene tratamiento de bienvenida más prominente.

### Por página

| Captura | Composición y jerarquía observada | Elementos funcionales corroborados en código |
|---|---|---|
| Dashboard administrativo | Banner de bienvenida a todo el ancho; fila de cuatro indicadores; bloque central de tres columnas (rendimiento, distribución circular, calendario); fila inferior de anuncios, accesos rápidos y próximas actividades. La densidad se equilibra con paneles de distinta anchura. | Métricas, rendimiento actual, distribución, calendario, anuncios recientes, enlaces y próximas actividades son datos/composiciones del dashboard React. No convertir enlaces de apariencia interactiva en funciones adicionales. |
| Gestión de contenidos institucional | Banner ancho; debajo composición de dos columnas con formulario de creación a la izquierda y anuncios recientes a la derecha; historial ocupa todo el ancho con búsqueda, filtro y tabla. Badges comunican estados y las acciones se agrupan por fila. | React confirma alta, búsqueda/filtro local, vista previa, edición, eliminación y estados; el servidor conserva validación de imagen/estado y operaciones POST/PUT/DELETE. La captura muestra un ejemplo visual con imagen rota: no asumir que sea un estado deseado ni crear una función por esa anomalía. |
| Cursos | Banner oscuro con título/descripcion; fila de accesos de alta (curso destacado y taxonomías); franja de búsqueda/filtro; tarjetas de cursos en tres columnas; paginación al pie. | React confirma búsqueda/paginación, apertura jerárquica de curso/docente/salón/libro de notas y los formularios/acciones descritos en FUNCIONALIDADES.md. El filtro visible “Todos los cursos” debe tratarse conforme al código (en el componente revisado, filtro textual y paginación), no presumir otros filtros. |
| Registro de usuarios | Banner institucional más claro; pestañas Alumno/Personal inmediatamente bajo el banner; bloques de formulario en tarjetas apiladas: datos personales, ubicación académica, cuenta de acceso y apoderado; dentro de cada bloque, campos en columnas. Sección de apoderado termina con acción primaria. | React confirma pestañas, campos, selección académica dependiente, apoderado opcional y envío a rutas Laravel. Campos condicionales varían por nivel/tipo. No inferir reglas solo por la captura; conservar las validaciones existentes del controlador. |

### Aplicación a nuevas pantallas

Reutilizar identidad, tipografía, paleta, sidebar/topbar, radios, bordes, sombras, espaciado y gramática de botones. Adaptar el área de contenido a la tarea: una tabla de calificaciones necesita prioridad para filas/columnas y desplazamiento controlado; mensajería necesita una distribución de lista y conversación; no copiar las cuatro composiciones como plantilla universal. Antes de diseñar cada nueva pantalla, cruzar: (1) comportamiento real del código, (2) esta evidencia visual y (3) rutas/dependencias y restricciones de INVENTARIO_VISTAS.md, FUNCIONALIDADES.md y RIESGOS.md.

Las capturas son de escritorio y no verifican por sí solas el responsive. Los tamaños de escritorio, tablet y móvil quedan como aceptación de PLAN_MIGRACION.md, no como resultado ya probado.

Tokens/estilos principales están en `resources/js/react/layouts/layout.css`; cada página agrega su CSS local. La estructura común vive en `layouts/MainLayout.jsx`, `Sidebar.jsx` y `Topbar.jsx`. No se encontró el directorio `resources/js/react/components/` citado en algunos documentos previos; las piezas reutilizables observadas están en `layouts` y componentes locales.

## Funcionalidad por referencia

### Dashboard

Panel de solo lectura: métricas, desempeño por curso, distribución estudiantil, calendario mensual, anuncios recientes, accesos rápidos y próximas actividades. La consulta/datos y el cálculo académico se preparan en `Pagina_InstitucionalController::adminDashboard`; el componente dibuja tarjetas, distribución y calendario. Hay una rama Blade antigua disponible mediante `?legacy=1`.

### Cursos

Catálogo con búsqueda y paginación; altas de cursos y de nivel/grado/sección/facultad; creación/asignación de actividades; asignación de salones por docente; navegación curso → personal → salones → libro de notas; edición de fechas/porcentajes, guardado de notas e importación/exportación Excel. Usa formularios POST con CSRF y consultas/actualizaciones JSON del backend existente.

### Usuarios

Registro de alumno y personal por pestañas. Incluye datos personales, credenciales derivadas de fecha de nacimiento (presentación del formulario), ubicación académica, selector de grado consultado al servidor y vínculo opcional a apoderado. El controlador valida y persiste; la vista antigua también sigue disponible mediante `?legacy=1`. La ruta distinta `/admin/alumnos/registro` sigue entregando el Blade antiguo.

### Página institucional

Listado e historial de anuncios, búsqueda/filtro, vista previa, edición y eliminación; formulario de publicación con título, descripción, estado e imagen. Operaciones POST/PUT/DELETE con CSRF y validación Laravel. Estados existentes: `activo`, `inactivo`, `programado`.

## Dependencias y límites

- Entradas declaradas en `vite.config.js`; React/ReactDOM/React Router y herramientas ya presentes en `package.json`.
- Marco React compartido solo se usa por estas páginas administrativas y el login React; no asumir su adopción automática por todos los roles.
- Tailwind está importado en CSS global, pero las páginas revisadas usan principalmente clases CSS propias. Las vistas Blade antiguas cargan Bootstrap y en algunos casos Bootstrap Icons/CDN.
- El topbar presenta búsqueda y accesos visuales; la búsqueda no filtra módulos desde el marco común. Conservar el comportamiento real, no inferir funcionalidad a partir del icono.
- No se verificaron dimensiones en navegador en este análisis. Las anchuras de escritorio/tablet/móvil deben probarse al ejecutar cada fase.
