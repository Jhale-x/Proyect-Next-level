# Inventario de páginas y vistas

## Método y alcance

Cruce estático de `routes/web.php`, árbol `resources/views`, métodos de controlador visibles y wrappers React. Las rutas con middleware se listan con el rol correspondiente. Los endpoints JSON/POST se registran como capacidades en FUNCIONALIDADES, no como páginas. Algunos `index()` seleccionan la plantilla por guard/rol; revisar antes de migrar. Una ruta declarada que apunta a una plantilla ausente se marca como posible error, no se corrige aquí.

## Administración

| Ruta GET | Controlador/método | Vista encontrada | Función/observación |
|---|---|---|---|
| `/admin/dashboard` | `Pagina_InstitucionalController::adminDashboard` | `Admin/dashboard-react`; `Admin/dashboard` con `?legacy=1` | Tablero agregado, solo lectura |
| `/admin/pagina-institucional` | `Pagina_InstitucionalController::adminIndex` | React por defecto; `Admin/pagina_institucional` legacy | Anuncios CRUD; referencia React |
| `/admin/users` | `UsersController::index` | React por defecto; `Admin.users` legacy | Registro alumno/personal; registro separado `/admin/alumnos/registro` |
| `/admin/alumnos/registro` | `AlumnosController::create` | `Admin.users` | Formulario tradicional de matrícula administrativa |
| `/admin/alumnos/listado` | `AlumnosController::index` | `Admin.ListadoAlumno` | Consulta de alumnos |
| `/admin/alumnos/detalle/{id_alumno}` | `AlumnosController::show` | `Admin.AlumnoDetalle` | Detalle |
| `/admin/alumnos/editar/{id_alumno}` | `AlumnosController::edit` | `Admin.AlumnoEditar` | Edición; PUT asociado |
| `/admin/users/listado` | `UsersController::listado` | `Admin.ListadoPersonal` | Filtros de búsqueda/rol |
| `/admin/users/detalle/{id_usuario}` | `UsersController::show` | `Admin.PersonalDetalle` | Detalle personal |
| `/admin/users/editar/{id_usuario}` | `UsersController::edit` | `Admin.PersonalEditar` | Edición de personal; PUT asociado |
| `/admin/courses` | `CourseController::index` | React por defecto; `Admin.courses` legacy | Catálogo y administración académica |
| `/admin/activity`, `/admin/activities` | `ActivityController::index` | React por defecto; `Admin.activity` con `?legacy=1` | Filtros de tipo/fecha y línea de tiempo |
| `/admin/calendar` | `CalendarController::index` | React por defecto; `Admin.calendar` con `?legacy=1` | Calendario día/semana y navegación por fecha |
| `/admin/eti` | `EtisController::etiIndex` | `Admin.eti` | Promedios ETI y endpoints relacionados |
| `/admin/qualifications` | `QualificationController::index` | `Admin.qualifications` + parcial dinámico | Consulta de calificaciones |
| `/admin/messages` | `MessageController::adminIndex` | `Admin.messages` | Conversaciones/mensajería |
| `/admin/organizations` | `OrganizationController::index` | `Admin.organizations` | Vista informativa/organizaciones |
| `/admin/tools` | `ToolController::index` | `Admin.tools` | Herramientas |
| `/admin/support` | `SuportController::index` | `Admin.suport` | Soporte |
| `/admin/salones` | `SalonController::index` | No aparece `Admin/salones.blade.php` en el árbol | Posible vista rota; confirmar resolución real |

## Docente

Todas están bajo `auth` y `role:docente`.

| Ruta GET | Controlador/método | Vista | Función |
|---|---|---|---|
| `/docente/dashboard` | `Pagina_InstitucionalController::docenteDashboard` | React por defecto; `Docentes.dashboard` con `?legacy=1` | Panel de métricas, cursos y últimas actividades |
| `/docente/pagina-institucional` | `docenteIndex` | React por defecto; `Docentes.pagina_institucional` con `?legacy=1` | Anuncios de lectura |
| `/docente/courses` | `CourseController::docenteIndex` | `Docentes.courses` | Cursos asignados |
| `/docente/activity`, `/docente/activities` | `ActivityController::index/porCurso` | React por defecto; `Docentes.activity` con `?legacy=1` | Actividades de cursos asignados; misma familia de plantilla |
| `/docente/calendar` | `CalendarController::index` | React por defecto; `Docentes.calendar` con `?legacy=1` | Calendario día/semana |
| `/docente/qualifications` | `QualificationController::index` | `Docentes.qualifications` + parcial dinámico | Notas |
| `/docente/eti` | `EtisController::etiIndex` | `Docentes.eti` | ETI |
| `/docente/messages` | `MessageController::docenteIndex` | `Docentes.messages` | Mensajería |
| `/docente/tools` | `ToolController::index` | `Docentes.tools` | Herramientas |
| `/docente/support` | `SuportController::index` | `Docentes.suport` | Soporte |
| `/docente/courses/{id}/salones` | `CourseController::salonesPorCursoDocente` | Respuesta de datos | Endpoint usado por módulos de cursos |

`Docentes/organizations.blade.php` existe, pero `routes/web.php` no declara `/docente/organizations`; no se añadió una ruta.

Las rutas de salones para detalle/notas/Excel y endpoints de actividad/ETI/mensajes son acciones, no páginas nuevas.

## Auxiliar

Rutas bajo `auth` y `role:auxiliar`.

| Ruta GET | Controlador/método | Vista | Función |
|---|---|---|---|
| `/auxiliar/dashboard`, `/auxiliar/pagina-institucional` | `Pagina_InstitucionalController::auxiliarIndex` | React por defecto; `auxiliar.Pagina_institucional` con `?legacy=1` | Ambas URLs muestran el mismo destino de anuncios |
| `/auxiliar/activity` | `ActivityController::index` | React por defecto; no había Blade `Auxiliar.activity` | La ruta protegida existe; `?legacy=1` usa React porque el destino Blade faltaba |
| `/auxiliar/eta` | `EtiController::etaIndex` | `auxiliar.eta` | ETA; endpoints de promedios asociados |
| `/auxiliar/messages` | `MessageController::auxiliarIndex` | `auxiliar.messages` | Mensajería |
| `/auxiliar/tools` | `ToolController::index` | `auxiliar.tools` | Herramientas |
| `/auxiliar/support` | `SuportController::index` | `auxiliar.suport` | Soporte |

## Alumno

Rutas bajo `auth:alumno`.

| Ruta GET | Controlador/método | Vista | Función |
|---|---|---|---|
| `/alumno/dashboard` | `CourseController::alumnoDashboard` | React por defecto; `Alumno.dashboard` con `?legacy=1` | Resumen de cursos del alumno |
| `/alumno/pagina-institucional` | `Pagina_InstitucionalController::alumnoIndex` | React por defecto; `Alumno.pagina_institucional` con `?legacy=1` | Anuncios de lectura |
| `/alumno/courses` | `CourseController::alumnoIndex` | `Alumno.courses` | Cursos propios |
| `/alumno/courses/{id}/detalle` | `CourseController::detalleAlumno` | Respuesta JSON/según implementación actual; no es Blade | Detalle de curso |
| `/alumno/activity` | `ActivityController::index` | React por defecto; `Alumno.activity` con `?legacy=1` | Actividades del salón del alumno |
| `/alumno/calendar` | `CalendarController::index` | React por defecto; `Alumno.calendar` con `?legacy=1` | Calendario día/semana |
| `/alumno/qualifications` | `QualificationController::index` | `Alumno.qualifications` + parcial dinámico | Consulta de notas |
| `/alumno/eti` | `EtisController::index` | `Alumno.eti` | ETI |
| `/alumno/messages` | `MessageController::alumnoIndex` | `Alumno.messages` | Mensajería |
| `/alumno/tools` | `ToolController::index` | `Alumno.tools` | Herramientas |
| `/alumno/support` | `SuportController::index` | `Alumno.suport` | Soporte |

`Alumno/organizations.blade.php` existe, pero `routes/web.php` no declara `/alumno/organizations`; no se añadió una ruta.

`Alumno/course_detail.blade.php` existe pero no se observó como destino de la ruta de detalle actual; tratar como plantilla posiblemente huérfana hasta confirmar referencias.

## Apoderado

Rutas bajo `auth:apoderado`.

| Ruta GET | Controlador/método | Vista | Función |
|---|---|---|---|
| `/apoderado/pagina-institucional` | `Pagina_InstitucionalController::apoderadoIndex` | React por defecto; `Apoderado.pagina_institucional` con `?legacy=1` | Anuncios de lectura |
| `/apoderado/courses` | `CourseController::apoderadoIndex` | `Apoderado.courses` | Cursos del representado |
| `/apoderado/courses/{id}/detalle` | `CourseController::detalleApoderado` | Respuesta de datos según controlador | Detalle |
| `/apoderado/activity` | `ActivityController::index` | React por defecto; `Apoderado.activity` con `?legacy=1` | Actividades de alumnos relacionados |
| `/apoderado/calendar` | `CalendarController::index` | React por defecto; `Apoderado.calendar` con `?legacy=1` | Calendario día/semana |
| `/apoderado/tools` | `ToolController::index` | `Apoderado.tools` | Herramientas |
| `/apoderado/support` | `SuportController::index` | `Apoderado.suport` | Soporte |

Archivos existentes `Apoderado/eti.blade.php` y `Apoderado/qualifications.blade.php` no tienen página GET correspondiente observada. No asignarles nueva ruta sin análisis/decisión.

## Público, acceso y vistas compartidas

| Ruta | Controlador/vista | Estado |
|---|---|---|
| `/web`, `/propuesta-educativa` | `Web_Principal` → `web_principal`, `propuesta` | Páginas públicas legacy |
| `/pagina_institucional` | `Pagina_InstitucionalController::index` → React wrapper por defecto; Blade legacy con `?legacy=1` | Público institucional |
| `/matricula`, `/matricula/formulario` | `MatriculaController` → `matricula`, `matricula_formulario` | Flujo público; reglas de negocio fuera de migración implícita |
| `/auth/intranet` | `intranet` | Portal de acceso |
| `/auth/login-academia`, `/auth/login-colegio`, `/auth/login-familia`, `/auth/login-user` | `LoginController` → Auth Blade/React según acción | Autenticación excluida del plan |
| `/react-test` | `react-test` | Ruta diagnóstica, no funcionalidad de usuario |

Layouts por rol (`layouts/*landing.blade.php`) y `partials/qualifications_dynamic.blade.php` son dependencias compartidas, no destinos GET independientes. `usuario.blade.php`, `auxiliar/web.php` y algunos archivos restantes requieren `rg` de referencias/usos antes de clasificar definitivamente como huérfanos.

