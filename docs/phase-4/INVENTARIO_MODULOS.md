# Fase 4 — Inventario de módulos

**Fecha de inspección:** 2026-12-01. Estados basados en código y documentación, no en una aceptación funcional completa. Las pruebas previas se identifican como históricas, no reejecutadas.

## Estados

- **Parcial:** hay implementación real, pero faltan permisos exhaustivos, verificación de flujo, cobertura o aceptación visual.
- **Defecto identificado:** hay una falla concreta de contrato, alcance o persistencia.
- **No implementado/No observado:** no se halló persistencia o ciclo operativo suficiente en el código inspeccionado.
- **No verificado:** requiere navegador, BD o prueba de flujo.

## Inventario

| Módulo | Roles/capacidades observadas | Implementación, validación y persistencia | Interfaz | Pruebas / estado actual | Prioridad y trabajo pendiente |
|---|---|---|---|---|---|
| Autenticación y guards | Admin, docente y auxiliar en `web`; alumno/apoderado en guards separados | Login Laravel y middleware. No revisar ni cambiar login salvo defecto reproducible y aprobación expresa. | Vistas Blade y login React disponible | Histórico; no ejecutado visualmente. Parcial | P2: smoke/regresión por guard sin tocar credenciales ni sesión. |
| Dashboard | Admin, docente, alumno; auxiliar/apoderado con vistas propias o landing | Controladores Blade/React; contenido depende de datos y consultas | Admin React y demás Blade | Parcial/no visualmente verificado | P2: validar enlaces, datos vacíos, responsive y errores de red. |
| Usuarios/personal | Admin crea, lista, edita personal; otros roles usan cuentas | `UsersController`, validaciones puntuales; hashing. Integridad contra esquema activo desconocida | React admin + Blade legacy | Hay test no ejecutado; parcial | P1: revisar role assignment, unicidad y transacción, no modificar login. |
| Alumnos | Admin registra, consulta y edita; alumno consulta su contexto; apoderado consulta hijos | `AlumnosController`, relación apoderado/salón; escritura admin. Algunas operaciones requieren revisión de atomicidad y DNI único en esquema activo | Admin React/Blade y Blade de alumno/apoderado | Parcial/no browser | P1: ciclo CRUD y pruebas IDOR/relación con apoderado. |
| Matrícula | Público | Formulario, verificación DNI externa, procesamiento transaccional en controlador. Catálogos/escritura declarados en `routes/api.php`, archivo no registrado por bootstrap | Blade + scripts de formulario | Defecto: endpoints API no aparecen en route:list; flujo end-to-end no verificado | P1: política/seguridad pública y contrato antes de activar. |
| Cursos | Admin administra; docente ve asignados; alumno y apoderado ven cursos relacionados | `CourseController`; consultas de rol y asignaciones; guardado de notas en servicio/controlador | Admin React + Blade; docente/alumno/apoderado Blade | Pruebas históricas; parcial | P1: pruebas de IDs cruzados, consistencia React/Blade y asignaciones. |
| Salones/asignaciones | Admin asigna; docente/auxiliar acceden según asignación | `CourseSalonAssignmentRules`, transacción y relación `docente_salon`/`curso_salon`; revisar rutas docente con alias auxiliar amplio | Blade y React admin-cursos | Históricas/no browser | P1: autorización por cada recurso y casos de asignación concurrente. |
| Calificaciones/promedios | Admin/docente escriben; alumno lectura propia; apoderado acceso según hijos cuando hay ruta/controlador | `CourseGradeCalculator` central: `NULL`/ausencia pendiente; cero explícito válido; porcentaje curso/fallback base; total 100; estados provisional/definitivo; redondeo centésimas HALF-UP. No cambiar regla | Blade; vistas dinámicas compartidas; no hay módulo React académico completo | Test unitario e integración existen, históricos | P0/P1: regresión de cálculo, autorización y equivalencia de valores en consumidores. |
| Actividades | Admin/docente CRUD/fecha/asignación; vistas por roles | `ActivityController`, validación y autorización manual por curso | Blade; frontend heredado | Históricas parciales | P1: acceso por asignación, estados y relación con calendario. |
| ETI/ETA | Admin/docente ETI; auxiliar ETA; alumno ETI lectura | `EtisController`, `EtiController`, `EtaGradebookService`; lote/transacción y cálculo central según docs académicos | Blade por rol; JS embebido | Históricas; no browser actual | P1: acceso por salón/curso y cero escrituras en rechazo. |
| Excel import/export | Admin/docente y auxiliares según asignación/ruta | `GradebookImportService`, `SalonController`, `SalonExport`; carga XLS/XLSX; autorización curso-salón; uso del promedio de Laravel | Formularios Blade | Históricas; no importación de datos en esta fase | P1: pruebas de archivo inválido, atomicidad, descarga y recursos ajenos en BD aislada. |
| Asistencia | Rutas/vistas heredadas sin rol/alcance completo visible | Controladores `asistenciaController` y `asispController` solo devuelven vistas. No se encontró migración de asistencia ni persistencia | Blade no localizada por rol con ciclo verificable | No observado; no funcional según evidencia actual | P0 para análisis, bloqueado por reglas de negocio y definición de esquema. |
| Calendario | Admin, docente, alumno, apoderado | Solo consulta fechas de entrega en `curso_actividades`; filtros distintos por rol; sin endpoints de CRUD/eventos | Blade por rol | Parcial/no verificado visualmente | P1: decidir alcance y probar accesos a fechas por curso/alumno/hijo. |
| Mensajería | Admin global; docente/auxiliar/alumno según política aprobada; apoderado sin acceso | Controller amplio con validación de formato, pero autorización recurso/participante no uniforme; rutas con actions ausentes; alumnos usan guard mixto en métodos comunes | Blade por rol | Defectos P0/P1; no hay pruebas negativas actuales ejecutadas | P0: corregir lectura/escritura y compatibilidad de rutas según matriz aprobada. |
| Notificaciones | Iconos/links en layouts; `Notifiable` en modelo Alumno | No se encontró tabla/servicio/controlador/rutas de notificación operativa en la búsqueda | Indicador visual/enlace de comunicación en topbar | No implementado/no probado | P1: definir catálogo de eventos, destinatarios y estado primero. |
| Anuncios/página institucional | Público ve anuncios; admin gestiona; vistas por rol | `Pagina_InstitucionalController`, modelo/migraciones de anuncios, operaciones CRUD. Revisar autorización de archivos y visibilidad | Blade + React admin y portal | Parcial/no browser | P2: permisos sobre archivos, empty state, CRUD y responsive. |
| Organizaciones | Admin/docente/alumno según rutas/vistas | Controlador/modelo/rutas existen; alcance y persistencia funcional por rol no comprobados íntegramente | Blade | No verificado | P2: mapear endpoints y probar visibilidad antes de declarar completo. |
| Reportes | Rutas/vistas administrativas y/o docentes observadas en documentación | No hay aceptación que pruebe cálculos, filtros o exportación en todos los roles | Principalmente Blade | No verificado | P2: especificar reportes y probar datos de ámbito. |
| Herramientas | Vistas por roles | Controlador/rutas comunes; permisos finos y acciones verificables pendientes | Blade | Parcial/no probado | P2: inventariar qué herramientas persisten o son solo enlaces. |
| Soporte | Vistas por roles | Controlador/rutas comunes; flujo de solicitud/cierre y almacenamiento no aceptados | Blade | Parcial/no probado | P2: definir persistencia/estados y acceso. |
| Configuración académica | Admin administra catálogos nivel, grado, sección, facultad y datos relacionados | Controladores y migraciones con relaciones/FK; el esquema activo no se cotejó | Formularios Blade y endpoints JSON | Parcial/no DB actual | P1: revisar jerarquía, unicidad y referencias en entorno aislado. |
| Sesión, errores y logs | Global | `config/session.php` default database configurable; `bootstrap/app.php` redirect de invitados; logging Laravel configurable | Infraestructura | No se probó sesión, ni se inspeccionaron logs | P2: verificar expiración/redirects y manejo de errores sin divulgar datos. |

## Roles por módulo — lectura resumida

| Módulo | Administrador | Docente | Auxiliar | Alumno | Apoderado |
|---|---|---|---|---|---|
| Gestión global/usuarios/catálogos | Sí | No observado | No observado | No | No |
| Cursos/notas | Global | Asignados | Algunas rutas de docente por alias; ETA por rol | Solo salón/propio | Cursos ligados a hijos según controlador |
| Actividades/calendario | Global | Cursos asignados en calendario/actividades | Sin calendario observado; actividad depende de endpoint | Su salón | Actividades ligadas a hijos |
| ETI/ETA | ETI | ETI | ETA | ETI lectura | No ruta de módulo identificada |
| Mensajería | Global institucional | Permitida solo a admin/auxiliar/alumnos de ámbito autorizado | Igual, según ámbito | Docentes/auxiliares del propio salón | Sin acceso aprobado |
| Matrícula | Admin atiende registros; escritura pública propuesta | No | No | No | No |
| Asistencia | Sin definición | Sin definición | Sin definición | Sin definición | Sin definición |

## Cobertura de interfaz y pruebas

Las vistas Blade incluyen módulos administrativos, docentes, auxiliares, alumnos, apoderados y públicos. React está concentrado en login, portal institucional y administración; no sustituye las variantes Blade académicas. Hay tests unitarios, de aceptación e integración en el árbol actual, pero no se ejecutaron en esta Fase 4-A. `docs/academic-module/operations.md` contiene resultados históricos que no equivalen a la validación del árbol actual.

## No declarar completos

No declarar completos los módulos porque exista una ruta o una vista. Para cada fila falta al menos una comprobación de autorización por recurso, persistencia efectiva, contratos UI/HTTP y aceptación visual/funcional según alcance. La matriz de rutas y el plan de remediación complementan este inventario.
