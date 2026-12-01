# Auditoría general Next Level y plan maestro de Fase 4

**Fecha:** 23 de noviembre de 2026  
**Alcance:** inspección estática del código, rutas, vistas, modelos, servicios, migraciones, pruebas y documentación disponible. No se modificó código, configuración ni base de datos.  
**Limitación visual:** no se pudieron abrir las pantallas en Opera GX o Edge desde la automatización disponible. La herramienta Playwright de esta estación apunta a una instalación de Chrome que no existe; el intento previo de Edge headless no inició de forma estable y no hay un driver local compatible confirmado. No se instaló software ni se cambió la configuración. Por ello, no hay capturas nuevas y la aceptación visual queda **NO VERIFICADA**.

## 1. Resumen ejecutivo

El sistema combina Laravel 12 como backend MVC y autoridad de sesión, autorización, validación y persistencia, vistas Blade para la mayoría de los módulos y entradas React/Vite para login, dashboard de administración, cursos de administración, registro de usuarios y gestión institucional. React se monta dentro de vistas Blade y recibe datos serializados por el controlador. La migración es gradual: las pantallas Blade originales siguen presentes y varios controladores permiten volver a ellas con `?legacy=1`.

El módulo académico de Cursos y calificaciones tiene una capa de servicios central para promedio, porcentajes, asignaciones, ETI/ETA y Excel. La documentación local registra pruebas unitarias e integración anteriores, además de un smoke HTTP, pero no una inspección visual aprobada. Esos resultados son evidencia histórica, no pruebas repetidas durante esta auditoría.

Los principales riesgos de seguimiento son: cobertura React parcial por rol; numerosas pantallas y lógica de interacción aún en Blade; grupos de rutas con endpoints reutilizados entre roles que requieren mantener autorización a nivel de controlador/consulta; rutas duplicadas; y módulos institucionales/administrativos cuya mera existencia no acredita aceptación funcional. No se inspeccionó una base de datos ni se consultó el esquema activo. La integridad del esquema en ejecución queda sin verificar.

El estado de Git ya estaba muy modificado antes de esta auditoría: `git status` muestra numerosos cambios previos, archivos eliminados bajo `storage/framework/views`, artefactos de integración y `LoginController.php` modificado. No se atribuyen esos cambios a esta auditoría ni se restauraron. El único archivo creado para este encargo es este informe.

## 2. Arquitectura actual

### Backend y navegación

- `routes/web.php` define rutas públicas, autenticación y grupos por rol. Administrador, docente y auxiliar usan middleware `auth` más `role:*`; alumno y apoderado usan guards `auth:alumno` y `auth:apoderado`.
- `app/Http/Middleware/Role.php` compara `users.rol`. El middleware permite que el rol auxiliar atraviese rutas que requieren `docente`; esto es una decisión amplia que debe mantenerse respaldada por pruebas endpoint a endpoint.
- Controladores Laravel sirven vistas y datos iniciales, y proporcionan endpoints JSON. React usa `fetch` y formularios HTTP convencionales para las operaciones.
- Los endpoints declarados en `routes/api.php` no sustituyen la integración principal: las operaciones web observadas están en `routes/web.php`, bajo middleware web/CSRF.

### React, Vite y Blade

- `vite.config.js` declara múltiples entradas independientes para cada pantalla React.
- `resources/js/react/admin.jsx`, `admin-courses.jsx`, `admin-users.jsx` y `admin-institucional.jsx` montan sus componentes en raíces HTML específicas y reutilizan `MainLayout`, `Sidebar` y `Topbar`.
- Las vistas Blade `Admin/*-react.blade.php` proveen el punto de montaje, CSRF y datos serializados. Por tanto, React no es una SPA que reemplace Laravel ni gestiona autorización por sí mismo.
- `resources/js/react/main.jsx` monta el login React. No se modificó en esta auditoría.
- Las páginas de docente, auxiliar, alumno y apoderado son predominantemente Blade. El dashboard React es de administración; los cursos React integrados son la variante administrativa.

### Datos y dominio académico

- Modelos relevantes observados: `Course`, `Salon`, `User`, `Alumno`, `Activity`, `CursoActividad`, `Nota`, `CursoSalon` y modelos de nivel, grado, sección y facultad.
- Migraciones declaran cursos, actividades, salones, matrícula/alumnos, usuarios, relación curso-actividad, notas, asignaciones docente-salón, curso-salón y normalización posterior. Entre las restricciones visibles están claves foráneas, unicidad de nota por alumno/actividad, unicidad de actividad por curso y unicidad de curso/salón.
- No se conectó a MySQL/MariaDB ni se comparó el esquema activo durante esta auditoría. La definición migratoria no prueba que la instancia local esté al día.

## 3. Inventario de módulos y estado

Estados usados: **COMPLETA** solo si la evidencia disponible muestra cobertura y comprobación suficiente para el alcance indicado; **PARCIAL** si hay implementación pero falta migración/cobertura/aceptación; **PENDIENTE** si no se encontró una implementación suficiente; **CON DEFECTOS** si hay una inconsistencia concreta en el código; **NO VERIFICADA** si requiere ejecución, datos, navegador o evidencia adicional. Un estado no implica que todo el módulo esté terminado.

| Módulo | Estado | Evidencia revisada y límites |
|---|---|---|
| Login y guards | PARCIAL | `LoginController.php`, vistas en `resources/views/Auth/`, rutas `/auth/*`, middleware/grupos en `routes/web.php`. El login no se probó visualmente en esta auditoría. Hay modificación previa en el árbol de trabajo de `LoginController.php`; se dejó intacta. |
| Dashboard administrativo | PARCIAL | Ruta `admin.dashboard`, `Pagina_InstitucionalController::adminDashboard`, vista `Admin/dashboard-react.blade.php`, `resources/js/react/admin.jsx` y `pages/admin/dashboard.jsx`. HTTP smoke anterior figura en `docs/academic-module/operations.md`; layout, responsive y consola no comprobados en navegador. |
| Cursos administrativos React | PARCIAL | `CourseController::index`, `Admin/courses-react.blade.php`, `resources/js/react/admin-courses.jsx`, `pages/admin/courses.jsx`; alternativa Blade `Admin/courses.blade.php` mediante `?legacy=1`. No se verificaron visualmente filtros, diálogos ni flujos en esta auditoría. |
| Cursos de docente | PARCIAL | `CourseController::docenteIndex`, `resources/views/Docentes/courses.blade.php`, rutas `/docente/courses` y salones. Excel y detalle dependen de endpoints compartidos. Sin navegador actual. |
| Cursos de alumno/apoderado | PARCIAL | Vistas `Alumno/courses.blade.php`, `Alumno/course_detail.blade.php`, `Apoderado/courses.blade.php`; `CourseController` contiene índices y detalles por rol. No visualmente verificado. |
| Salones y calificaciones | PARCIAL | `CourseController`, `SalonController`, `QualificationController`, `resources/views/Admin/qualifications.blade.php`, `partials/qualifications_dynamic.blade.php`; servicio `CourseGradeCalculator`. Pruebas de integración históricas documentadas, sin repetirlas. |
| ETI/ETA | PARCIAL | `EtisController`, `EtiController`, vistas Blade por rol y servicio `EtaGradebookService`; rutas individuales y por lote. Pruebas históricas documentadas. No se verificó UX ni estado de red. |
| Importación/exportación Excel | PARCIAL | `SalonController`, `GradebookImportService`, `app/Exports/SalonExport.php`, formularios en cursos. Pruebas históricas cubren casos importantes, pero la selección de archivo y descarga no se observaron en browser en este encargo. |
| Registro/edición de alumnos y personal | PARCIAL | `AlumnosController`, `UsersController`, Blade `Admin/users.blade.php` y React `pages/admin/users.jsx`. No se encontró evidencia de migración completa de listados, detalle y edición a React; las rutas Blade siguen activas. |
| Actividades | PARCIAL | `ActivityController`, vistas por rol y rutas admin/docente. Actividades forman parte de cursos, calificaciones y ETI/ETA. No se verificó el ciclo completo fuera de las pruebas históricas académicas. |
| Matrícula pública | PARCIAL | `MatriculaController`, rutas públicas `/matricula*`, formulario y endpoints dependientes de catálogos. No se encontró evidencia de integración o aceptación actual del proceso completo. |
| Calendario | PARCIAL | `CalendarController`, vistas Blade por rol y rutas `/calendar`. Diseño/acciones y permisos por recurso sin verificación visual actual. |
| Mensajería | PARCIAL / CON DEFECTO DE RUTAS | `MessageController` y vistas Blade para todos los roles. En `routes/web.php`, admin declara dos veces `POST /admin/messages/store-ajax` con nombres `admin.messages.ajax` y `admin.messages.store`. Revisar duplicado y contrato de nombres. |
| Anuncios y página institucional | PARCIAL | `Pagina_InstitucionalController`, `Anuncio`, CRUD admin en Blade y React, portal público Blade/React. Hay una variante `legacy` en controlador. Falta comprobar permisos de archivos, estados y rendering en entorno navegable. |
| Asistencia | NO VERIFICADA | Migración de `asistencias` y controladores `asistenciaController.php`/`asispController.php` aparecen en el repositorio; no se identificó en este barrido una matriz completa de rutas, vistas y aceptación por rol. |
| Reportes, herramientas, soporte, organizaciones | PARCIAL | Controladores/vistas/rutas existen en administración y roles. No hay evidencia suficiente en esta revisión para declarar flujos completos o consistentes. |
| Configuración académica (nivel/grado/sección/facultad) | PARCIAL | Controladores y endpoints múltiples están en `routes/web.php`; formularios existentes en Blade de cursos. Debe documentarse y comprobarse integridad de jerarquía con casos extremos. |
| Notificaciones/permisos finos | PENDIENTE / NO VERIFICADA | Hay indicadores visuales en mockups/componentes, pero no se confirmó un sistema completo de notificaciones ni permisos granulares más allá de middleware/guards y validaciones puntuales. |

## 4. Matriz de roles

| Rol | Implementado según rutas/vistas | Estado general |
|---|---|---|
| Administrador | Dashboard; gestión institucional; usuarios/alumnos; cursos/salones/asignaciones; calificaciones; ETI; actividades; mensajes; calendario; herramientas/soporte. Varias pantallas React y Blade coexistentes. | PARCIAL: amplia cobertura declarada, aceptación visual y funcional integral pendiente. |
| Docente | Dashboard/institucional; cursos/salones; notas y Excel; actividades; calificaciones; ETI; mensajes; calendario; herramientas/soporte. Mayormente Blade. | PARCIAL: debe comprobarse aislamiento por asignación y cada endpoint compartido. |
| Auxiliar | Dashboard; institucional; ETA; actividad, mensajes, herramientas/soporte. No existe un módulo general independiente de Cursos explícito en grupo auxiliar. | PARCIAL: alcance de acceso académico general no debe inferirse por el permiso que admite auxiliares en rutas docentes. |
| Alumno | Dashboard; página institucional; cursos/detalle; calificaciones; ETI; actividad; mensajes; calendario/herramientas/soporte. Guard separado. | PARCIAL: acceso a datos propios y recursos relacionados requiere aceptación de seguridad por ID. |
| Apoderado | Página institucional; cursos/detalle; actividad; calendario/herramientas/soporte. Guard separado. | PARCIAL: debe comprobarse el vínculo apoderado-alumno en cada lectura académica y la cobertura funcional frente a alumno. |

## 5. Seguridad, integridad y deuda técnica

1. **Autorización por recurso.** Un prefijo de rol no basta para probar que un docente solo modifica sus cursos, que un alumno ve solo su salón o que un apoderado ve solo a sus dependientes. Los controladores académicos incluyen verificaciones puntuales; se requiere matriz de pruebas negativa por endpoint y rol.
2. **Middleware compartido.** `Role.php` concede a auxiliares acceso a cualquier ruta declarada con `role:docente`. Esto hace que límites reales dependan de comprobaciones posteriores en cada controlador. Documentar una matriz de rutas y restringir en el futuro al alcance explícitamente aprobado.
3. **Rutas duplicadas.** Doble definición de `POST /admin/messages/store-ajax`. Revisar colisión de nombres y cuál definición resuelve Laravel antes de cambiarla.
4. **Rutas con controladores compartidos.** `ActivityController`, `QualificationController`, `MessageController`, `CourseController` y ETI sirven varios grupos de rol. Mantener reglas de autorización centralizadas y evitar confiar en IDs proporcionados por cliente.
5. **Duplicación Blade/React.** Cursos React y Blade permanecen; ETI/ETA tiene scripts embebidos en vistas, y React aún se limita a pantallas de administración. Cambios de reglas deben permanecer en Laravel y probar ambos renderizadores.
6. **Integración Vite.** Múltiples entradas elevan el riesgo de que una vista apunte a un bundle distinto o falte en manifest. El build previo está documentado como exitoso con aviso de ruta absoluta de imagen no resuelta en build. Revalidar visualmente esa imagen en runtime.
7. **Mantenibilidad.** `routes/web.php` concentra una cantidad grande de rutas y `MessageController.php` es extenso. Se recomienda modularizar con cautela solo después de inventariar contratos/nombres y probar todas las rutas.
8. **Migraciones frente al entorno.** Las migraciones incluyen claves y normalización académica; no se verificó `migrate:status` ni el esquema vivo en esta auditoría. No afirmar compatibilidad de producción.
9. **Accesibilidad y responsive.** No medidos. No se inspeccionaron anchos de escritorio, tablet o móvil, contraste, foco/teclado, semántica de formularios o lectores de pantalla.
10. **Pruebas de navegador.** No hay capturas nuevas, consola ni bitácora de solicitudes del navegador. El smoke HTTP previo solo prueba respuestas y marcadores HTML, no interacción ni apariencia.

## 6. Estado de validación disponible

`docs/academic-module/operations.md` registra resultados anteriores: unitarias `13/13` con 39 aserciones; suite de integración `9/9` con 73 aserciones; verificador de concurrencia; build Vite; sintaxis PHP/JS; rutas; y smoke HTTP autenticado para login, dashboard React, Cursos React y Cursos Blade. También registra que no se consiguió inspección visual, por falta de Chrome y fallo de Edge headless.

Esta auditoría no repitió esas operaciones. No se conectó a ninguna base; no se consultó ni modificó la base de pruebas. Las pantallas solicitadas en el cierre visual —dashboard, cursos React/Blade, salón, calificaciones, ETI/ETA y Excel— quedan **NO VERIFICADAS visualmente**. No hay capturas que adjuntar. El navegador instalado indicado por el usuario es Opera GX y Edge, pero la infraestructura de automatización disponible no ofrece control compatible listo para usar. La validación manual en uno de esos navegadores sigue pendiente.

## 7. Plan maestro de Fase 4

Prioridades propuestas por dependencia y riesgo, no iniciadas.

### F4.1 — Cierre de acceso y autorización por recurso (P0)

- **Objetivo:** demostrar aislamiento de datos entre roles y usuarios para lectura, escritura, importación y exportación.
- **Alcance:** matriz de rutas/controladores académicos, checks de asignación docente/auxiliar, propiedad alumno/apoderado, ids manipulados, guard correspondiente y respuestas 401/403/404.
- **Archivos:** `routes/web.php`, `Role.php`, `CourseController.php`, `SalonController.php`, `QualificationController.php`, `ActivityController.php`, `EtisController.php`, `EtiController.php`, `MessageController.php`, pruebas Feature.
- **Dependencias:** base aislada de pruebas y fixtures reproducibles.
- **Riesgos:** incompatibilidad con permisos usados actualmente; bloquear acceso legítimo de auxiliares.
- **Aceptación:** pruebas positivas y negativas por ruta/rol; ninguna escritura cruzada; ningún dato de otro alumno/apoderado filtrado.

### F4.2 — Revisión de rutas, contratos y consistencia HTTP (P0)

- **Objetivo:** eliminar ambigüedades y documentar API web usada por Blade/React.
- **Alcance:** duplicados/nombres/rutas sin nombre; métodos y middleware; CSRF; respuestas JSON y errores; rutas con acciones compartidas.
- **Archivos:** `routes/web.php`, `routes/api.php`, consumidores `resources/js/react` y scripts Blade, pruebas de rutas.
- **Dependencias:** F4.1 para no alterar la autorización.
- **Riesgos:** enlaces Blade/React o integraciones internas pueden depender de nombres duplicados.
- **Aceptación:** route:list sin colisiones no intencionales; contratos documentados; smoke automatizado en sesión válida e inválida.

### F4.3 — Aceptación visual con Opera GX/Edge (P0)

- **Objetivo:** cerrar el alcance visual de Fase 3.0 en los navegadores disponibles al usuario.
- **Alcance:** dashboard admin; Cursos React y `?legacy=1`; detalle de salón; edición de notas; ETI/ETA; importación/exportación; escritorio, tablet y móvil; consola y Network; capturas con viewport/fecha.
- **Archivos:** no modificar salvo defecto reproducible aprobado; evidencias en `docs/phase-4/audit/evidence/`.
- **Dependencias:** sesión de prueba y navegador Edge/Opera con acceso al servidor aislado. Puede ejecutarse manualmente si no se habilita automatización compatible.
- **Riesgos:** fixtures o login/datos no disponibles; diferencias entre navegador y headless.
- **Aceptación:** lista de pantallas con captura, viewport, resultado de consola/HTTP y pasos reproducibles para cada defecto.

### F4.4 — Mapa de módulos y contratos por rol (P1)

- **Objetivo:** cerrar inventario de administrador, docente, auxiliar, alumno y apoderado con flujos reales.
- **Alcance:** dashboard, gestión académica, matrícula, asistencia, calendarios, mensajes, notificaciones, reportes, soporte, configuración.
- **Archivos:** controladores/modelos/vistas/rutas, migraciones, pruebas y docs.
- **Dependencias:** F4.1/F4.2.
- **Riesgos:** considerar completa una función por tener solo una vista; comportamiento heredado no documentado.
- **Aceptación:** matriz de casos de uso con estado, ruta, propietario de datos, prueba automatizada/manual y responsable.

### F4.5 — Consistencia académica y reconciliación de consumidores (P1)

- **Objetivo:** garantizar que Laravel calcula una sola nota oficial y que todas las vistas muestran su mismo estado/valor.
- **Alcance:** promedio, porcentajes nulos, ETI/ETA, Excel, cursos React/Blade, docente, alumno y apoderado; errores/pendientes en UI.
- **Archivos:** servicios `CourseGradeCalculator`, `EtaGradebookService`, `GradebookImportService`; controladores; Blade/React y pruebas.
- **Dependencias:** F4.1 y base de pruebas aislada.
- **Riesgos:** resultados previos almacenados, esquema activo distinto de migraciones.
- **Aceptación:** fixtures compartidos y comparación exacta del valor/estado por todos los consumidores; nulos, cero explícito y rollback cubiertos.

### F4.6 — Ciclo de matrícula, usuarios y relaciones académicas (P1)

- **Objetivo:** documentar y probar altas, edición, asociación de alumno/apoderado, asignación de salón y personal.
- **Archivos:** `MatriculaController`, `AlumnosController`, `UsersController`, modelos y migraciones pertinentes; React/Blade.
- **Dependencias:** jerarquía de catálogos confirmada y F4.1.
- **Riesgos:** unicidad histórica de datos, cambios de estado no visibles en el portal.
- **Aceptación:** transacciones atómicas, errores entendibles, restricciones y permisos por campo/rol comprobados.

### F4.7 — Asistencia, calendario, mensajería y notificaciones (P2)

- **Objetivo:** confirmar la funcionalidad end-to-end y resolver deuda de módulos periféricos.
- **Archivos:** controladores dedicados, migraciones, vistas, scripts; `MessageController` y rutas.
- **Dependencias:** F4.2, F4.4 y pruebas de acceso.
- **Riesgos:** actividad duplicada o vista que parece implementada sin persistencia real.
- **Aceptación:** CRUD/ciclo de vida documentado; acceso restringido; duplicados/fechas/estados probados; notificaciones con origen y destinatario identificables.

### F4.8 — Higiene de integración y operación (P2)

- **Objetivo:** hacer builds, pruebas y despliegue reproducibles sin tocar datos recuperados.
- **Alcance:** entradas Vite/manifest, dependencias npm, tests, manejo de archivos Excel/imágenes, errores, configuración de sesión y cache.
- **Archivos:** `vite.config.js`, `package.json`/lock, `phpunit*.xml`, tests, docs de operación.
- **Dependencias:** resultados F4.1–F4.7.
- **Riesgos:** cambios de dependencias pueden reabrir el login o romper Blade legacy.
- **Aceptación:** build limpio, suite separada contra DB desechable, logs sin secretos, rollback y procedimiento de instalación documentado.

## 8. Orden recomendado

1. F4.1 autorización por recurso.
2. F4.2 contratos y rutas.
3. F4.3 aceptación visual en Edge u Opera con capturas.
4. F4.4 inventario y pruebas por rol.
5. F4.5 consistencia de cálculo y consumidores.
6. F4.6 matrícula y ciclo de usuarios.
7. F4.7 asistencia, calendario, mensajes y notificaciones.
8. F4.8 cierre de integración y operación.

Las tareas de interfaz que dependan de la aceptación visual deben empezar después de documentar un defecto reproducible. No se recomienda reemplazar más vistas Blade en bloque hasta cerrar permisos, contratos y equivalencia funcional.

## 9. Cierre y alcance de cambios

- Archivos de aplicación, configuración, base de datos, login y recuperación: **sin cambios en esta auditoría**.
- Operaciones de base de datos: **ninguna**.
- Capturas de navegador: **ninguna**, por el bloqueo de automatización indicado.
- Archivo nuevo solicitado: `docs/phase-4/audit/INFORME.md`.
- Conclusión: el sistema tiene una base académica y varias migraciones parciales funcionales, pero la aceptación visual de Fase 3.0 no se puede declarar cerrada y la auditoría no da por completo el sistema. Fase 4 debe comenzar por autorización por recurso, contratos de rutas y cierre visual con evidencia.
