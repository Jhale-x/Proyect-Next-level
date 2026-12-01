# Funcionalidades que debe conservar la migración

## Contratos generales

- Rutas GET sirven vistas o datos; POST/PUT/DELETE realizan escrituras. No cambiar nombres/URLs por estética.
- Respetar middleware actual: administrador y docente combinan `auth` con rol; alumno y apoderado usan guards específicos; auxiliar usa `auth` más rol.
- Laravel conserva validación/autorización, CSRF, transacciones, cargas y descargas. Los mensajes y errores de sesión deben seguir mostrándose.
- No alterar cálculo académico, asignación de cursos, matrícula ni reglas de acceso aprobadas.
- Patrón compatible actual: wrapper Blade, payload inicial seguro, React renderizado en raíz dedicada y formularios/endpoints del servidor existentes.

## Administración y datos académicos

| Módulo | Funciones visibles/operativas | Servidor/dependencias a preservar |
|---|---|---|
| Dashboard | Indicadores, desempeño, distribución, anuncios, calendario, enlaces y próximas actividades | `Pagina_InstitucionalController::adminDashboard`; datos de usuarios/alumnos/cursos/actividades/anuncios y cálculo de desempeño actual |
| Alumnos | Registro, listado, búsqueda/detalle/edición; ubicación nivel + grado/sección o facultad; vínculo de apoderado opcional | `AlumnosController`; validación DNI 8 dígitos y unicidad, selección de salón compatible, transacción alumno/apoderado, contraseña cifrada y QR en disco público. Evitar asumir que `id_grado` o `id_seccion` son obligatorios en todas las variantes |
| Personal | Registro personal, listado con búsqueda/rol, detalle, edición y asignación docente a curso | `UsersController`; validación de DNI/usuario único, rol restringido a administrador/docente/auxiliar, curso requerido para docente según validador |
| Cursos/salones | Alta de curso y taxonomías; docentes y salones asignados; navegación jerárquica; crear/asignar actividad; notas, promedios, fechas y porcentajes; importación/exportación | `CourseController`, `SalonController`, `ActivityController`, `Nivel/Grado/Seccion/FacultadController`, export Excel y reglas `CourseSalonAssignmentRules`; CSRF y validación de servidor |
| Calificaciones | Consulta por cursos/salones/notas, tablas dinámicas | `QualificationController` y `partials/qualifications_dynamic.blade.php`; distinguir lectura por rol y respuestas JSON |
| ETI/ETA | Filtros nivel/grado/alumno, consulta/guardado individual y múltiple de promedios, exportación | `EtisController` para ETI y `EtiController` para ETA; no confundir nombres/rutas por rol |
| Anuncios | Buscar/filtrar, listar reciente e histórico, vista previa, crear/editar/eliminar, imagen y estado | `Pagina_InstitucionalController`; validación título (255), descripción, contenido opcional, imagen hasta 2 MB, estado `activo/inactivo/programado`, almacenamiento `public`, fechas gestionadas por servidor |
| Actividades | Admin, docente, auxiliar, alumno y apoderado | Línea de tiempo con filtros locales por tipo (tarea/anuncio/comunicación) y fecha (hoy/7 días/mes), como en Blade. El servidor conserva filtro de datos por rol y `CourseGradeCalculator`; el botón admin “Ver actividad” permanece sin acción porque ya era inerte |

## Otros módulos por rol

| Módulo | Roles/rutas | Funcionalidades y dependencias |
|---|---|---|
| Mensajes | Admin, docente, auxiliar y alumno | Navegación por cursos/salones/conversaciones, inicio, respuesta, escritura AJAX y búsqueda de usuarios/alumnos. Preservar guard, pertenencia a conversación y seguridad ya implementados; no inferir mensajes/notificaciones persistentes nuevas |
| Calendario | Admin, docente, alumno y apoderado | Vista día/semana, navegación por fecha, selección de día, actividades con/sin hora y colores por curso. Admin conserva el enlace “Nueva actividad”. No añadir persistencia institucional, recurrencias ni notificaciones persistentes |
| Cursos | Admin, docente, alumno y apoderado | Catálogo/curso de cada rol y detalles; diferenciar respuesta JSON de página Blade y aplicar filtro de pertenencia existente |
| Institucional | Público, admin, docente, auxiliar, alumno, apoderado | Lectura de anuncios publicados y área de administración. No transformar páginas de información en CRUD para roles que solo leen |
| Herramientas | Todos los roles protegidos | `ToolController::index` y vistas por rol; revisar acciones/enlaces de cada Blade antes de reconstrucción |
| Soporte | Admin, docente, auxiliar, alumno, apoderado | `SuportController::index` y vistas por rol; conservar enlaces/formularios existentes; no crear flujo nuevo |
| Organizaciones | Solo `/admin/organizations` tiene ruta activa comprobada | `OrganizationController::index`; la vista admin muestra filtros estáticos y estado vacío. Las vistas Blade de docente/alumno no tienen rutas activas observadas. No inferir filtrado ni nuevas reglas de visibilidad |
| Anuncios institucionales | Público y roles docente, auxiliar, alumno, apoderado; administrador ya React | Lectura de anuncios publicados con título, descripción, estado, fecha, imagen y contenido opcional. El servidor mantiene la consulta/filtro de publicación; React solo presenta los datos ya entregados |
| Matrícula pública | `/matricula`, `/matricula/formulario`, POST `/matricula/verificar` | `MatriculaController`; excluir cambios de API/mecánica de matrícula del esfuerzo visual. Solo presentación aprobada y con contratos intactos, en fase separada |

## Modelos/relaciones y verificación previa

En el código revisado aparecen entidades `User`, `Alumno`, `Apoderado`, `Course`, `Salon`, `Nivel`, `Grado`, `Seccion`, `Facultad`, `Activity`, `CursoActividad`, `Nota` y `Anuncio`, además de relaciones de asignación curso-salón. No se certifica aquí el esquema completo ni constraints de la base; el estado Git incluye cambios en modelos/controladores, por tanto antes de migrar cada módulo se debe revisar `SHOW CREATE TABLE`/migraciones aplicables y relaciones ORM reales, sin escribir en bases originales.

## Fuera de alcance explícito

Asistencia; calendario institucional; notificaciones persistentes; matrícula pública mediante API; membresía automática de grupos; autenticación; cambios a reglas académicas aprobadas; escritura a bases originales, respaldos o modificación de dependencias sin necesidad demostrada.

## Dashboards por rol adicionales

- Docente: conserva cuatro métricas, cursos asignados y hasta cinco actividades recientes, además de enlaces existentes a calificaciones y actividades.
- Alumno: conserva saludo, cursos asignados y enlace al catálogo de cursos.
- Ambos conservan la vista Blade bajo `?legacy=1`; no cambia la consulta ni la regla de asignación.
