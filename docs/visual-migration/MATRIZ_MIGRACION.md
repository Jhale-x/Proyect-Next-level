# Matriz de migración

Estados: **Integrada** = React conectado a ruta existente; **Implementada** = componente listo pero sin destino activo; **Pendiente** = Blade sigue siendo destino; **Bloqueada** = falta contrato/ruta o verificación crítica. “Build aprobada” solo indica compilación, no QA visual ni funcional completo.

| Rol | Módulo | Vista anterior | Vista React | Ruta | Funcionalidad | Pruebas | Estado |
|---|---|---|---|---|---|---|---|
| Admin | Dashboard | `Admin.dashboard` | `pages/admin/dashboard.jsx` | `admin.dashboard` | Indicadores y resúmenes | Build anterior; browser pendiente | Integrada (referencia existente) |
| Admin | Página institucional | `Admin.pagina_institucional` | `pages/admin/institucional.jsx` | `admin.pagina_institucional` | CRUD de anuncios | Build anterior; DB/browser pendientes | Integrada (referencia existente) |
| Admin | Cursos | `Admin.courses` | `pages/admin/courses.jsx` | `admin.courses` | Catálogo, asignaciones, notas/Excel | Build anterior; DB/browser pendientes | Integrada (referencia existente) |
| Admin | Usuarios | `Admin.users` | `pages/admin/users.jsx` | `admin.users.index` | Registro alumno/personal | Build anterior; DB/browser pendientes | Integrada (referencia existente) |
| Admin | Herramientas | `Admin.tools` | `UtilityModule/Tools` | `admin.tools` | Soporte y tarjeta estática de documentación | Build; rutas/middleware | Integrada |
| Docente | Herramientas | `Docentes.tools` | `UtilityModule/Tools` | `docente.tools` | Navegación a soporte | Build; rutas/middleware | Integrada |
| Auxiliar | Herramientas | `auxiliar.tools` | `UtilityModule/Tools` | `auxiliar.tools` | Navegación a soporte | Build; rutas/middleware | Integrada |
| Alumno | Herramientas | `Alumno.tools` | `UtilityModule/Tools` | `alumno.tools` | Navegación a soporte | Build; rutas/middleware | Integrada |
| Apoderado | Herramientas | `Apoderado.tools` | `UtilityModule/Tools` | `apoderado.tools` | Navegación a soporte | Build; rutas/middleware | Integrada |
| Admin/Docente/Auxiliar/Alumno/Apoderado | Soporte | vistas Blade por rol | `UtilityModule/Support` | rutas `*.support`/`*.suport` | Contactos, teléfonos y retorno | Build; rutas/middleware | Integrada |
| Admin | Organizaciones | `Admin.organizations` | `UtilityModule/Organizations` | `admin.organizations` | Filtros visuales y estado vacío | Build; ruta/middleware; DB no consultada | Integrada |
| Docente/Alumno | Organizaciones | vistas Blade existentes | — | Sin ruta activa | Ninguna operación verificable | No aplica | Bloqueada: falta contrato/ruta |
| Docente | Página institucional | `Docentes.pagina_institucional` | `UtilityModule/Announcements` | `docente.pagina_institucional` | Lectura de anuncios publicados | Build; rutas/middleware | Integrada |
| Auxiliar | Dashboard/Página institucional | `auxiliar.Pagina_institucional` | `UtilityModule/Announcements` | `auxiliar.dashboard`, `auxiliar.pagina_institucional` | Lectura de anuncios publicados | Build; rutas/middleware | Integrada |
| Alumno | Página institucional | `Alumno.pagina_institucional` | `UtilityModule/Announcements` | `alumno.pagina_institucional` | Lectura de anuncios publicados | Build; rutas/middleware | Integrada |
| Apoderado | Página institucional | `Apoderado.pagina_institucional` | `UtilityModule/Announcements` | `apoderado.pagina_institucional` | Lectura de anuncios publicados | Build; rutas/middleware | Integrada |
| Admin/Docente/Alumno/Apoderado | Calendario | vistas Blade por rol | `UtilityModule/Calendar` | rutas `*.calendar` | Navegación día/semana y agenda | Build; rutas/middleware; browser pendiente | Integrada |
| Admin/Docente/Auxiliar/Alumno/Apoderado | Actividades | vistas Blade por rol | `UtilityModule/Activities` | rutas `*.activity`; alias docente/admin | Línea de tiempo y filtros existentes | Build; rutas/middleware; browser pendiente | Integrada |
| Auxiliar | Actividades legacy | No existía `Auxiliar.activity` | React compartido | `auxiliar.activity` | Listado ya filtrado por cursos del auxiliar | Build; ruta/middleware | Integrada; Blade legacy no disponible |
| Docente | Dashboard | `Docentes.dashboard` | `UtilityModule/TeacherDashboard` | `docente.dashboard` | Métricas, cursos y actividades recientes | PHP lint, route list, build; browser pendiente | Integrada |
| Alumno | Dashboard | `Alumno.dashboard` | `UtilityModule/StudentDashboard` | `alumno.dashboard` | Resumen/cursos y enlace al catálogo | PHP lint, route list, build; browser pendiente | Integrada |
| Admin | Alumnos (CRUD/listados) | vistas `Admin.*Alumno*` | — | `admin.alumnos.*` | Registro, listado, detalle y edición | Esquema/validación por revisar | Pendiente |
| Admin | Personal (listado/detalle/edición) | vistas `Admin.*Personal*` | — | `admin.users.*` | Consulta/edición de personal | Esquema/validación por revisar | Pendiente |
| Admin/Docente/Alumno | Calificaciones | vistas Blade + parcial | — | `*.qualifications*` | Consulta de notas | Alto riesgo académico; pendiente | Pendiente |
| Admin/Docente/Alumno | ETI/ETA | vistas Blade | — | `admin.eti`, `docente.eti`, `alumno.eti`, `auxiliar.eta` | Consulta/captura/exportación según rol | Alto riesgo académico; pendiente | Pendiente |
| Admin/Docente/Auxiliar/Alumno | Mensajes | vistas Blade por rol | — | `*.messages` | Conversaciones y respuestas | Contratos/seguridad por revisar | Pendiente |
| Público | Inicio/propuesta/matrícula | Blade | — | `web`, `propuesta-educativa`, `matricula*` | Contenido y flujo existente | Pendiente; no API nueva | Pendiente |
| Público/intranet | Login | varias vistas Blade y login React | —/React existente | `login.*` | Autenticación existente | Fuera de cambios backend; pendiente inventario visual | Pendiente |

La matriz se actualizará módulo a módulo. No se declara migración global completa.

