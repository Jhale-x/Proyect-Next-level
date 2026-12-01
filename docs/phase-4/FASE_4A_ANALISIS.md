# Fase 4-A — Análisis integral

**Proyecto:** Next Level, Laravel 12 / PHP 8.5 / React 19 / Vite 7  
**Fecha:** 2026-12-01  
**Tipo:** inspección estática y comprobaciones de rutas de solo lectura.  
**Estado:** Fase 4-A documentada; Fase 4-B no iniciada.

## Alcance y método

Se revisaron las cinco referencias documentales exigidas, la estructura de controladores, modelos, servicios, middleware, rutas, migraciones, vistas, entradas Vite, pruebas existentes y configuración pertinente. Se ejecutó `php artisan route:list` filtrado para mensajes, matrícula y calendario; no se ejecutaron suites, no se hicieron solicitudes de escritura, no se abrió una conexión de base de datos y no se realizó validación visual.

El estado observado corresponde al árbol de trabajo presente. La rama es `Jhalex` y existen numerosos cambios preexistentes, entre ellos controladores, rutas, servicios, React, pruebas, dependencias y artefactos bajo `storage`. No se restauró ni sobrescribió ninguno. Los cinco archivos de esta entrega son documentación nueva; el informe ZIP existente también se preservó. No se inspeccionó el contenido de `.env`, secretos ni logs que puedan contener datos personales.

## Arquitectura actual

- Laravel atiende rutas web, sesión, autorización, validación, persistencia y cálculos. El middleware `role` aplica roles sobre el guard web; `auth:alumno` y `auth:apoderado` usan guards separados. No se encontraron policies ni gates; las reglas por recurso son comprobaciones manuales en controladores y servicios.
- Blade continúa siendo la interfaz dominante. React/Vite se monta dentro de vistas Blade en login, portal institucional y algunas pantallas administrativas (dashboard, cursos, usuarios e institucional). No hay una SPA general para los cinco roles.
- `vite.config.js` declara entradas React y heredadas. `public/build/manifest.json` existe, pero su vigencia respecto de las fuentes actuales y la carga en navegador no se comprobaron. `package.json` y `package-lock.json` presentan cambios preexistentes.
- Servicios académicos identificados: `CourseGradeCalculator`, `PercentageDistributionService`, `CourseSalonAssignmentRules`, `EtaGradebookService` y `GradebookImportService`. La documentación académica define reglas de promedio que se deben preservar.
- Las migraciones modelan usuarios, alumnos, cursos, salones, actividades, notas, relaciones y anuncios. No se comprobó el esquema activo; una migración no prueba el estado real de ninguna base.

## Hallazgos actuales priorizados

| ID | Prioridad / severidad | Hallazgo y evidencia actual | Archivos principales | Riesgo / tratamiento recomendado |
|---|---|---|---|---|
| A4-01 | P0 / Alto | Mensajería mezcla endpoints compartidos entre roles. `usuariosSalon`, `salonesCurso`, `buscarUsuarios`, `chat`, `conversaciones`, `storeAjax`, `responder` y `responderAlumno` no hacen comprobaciones uniformes de participante, asignación y vínculo curso-salón. `cursosDocente` y `cursosAuxiliar` devuelven el catálogo completo. El guard de alumno solo se maneja explícitamente en algunos métodos. | `MessageController.php`, `routes/web.php`, `Message.php` | Exposición de directorios y lectura/escritura en contextos no autorizados o datos incoherentes. Aplicar la política aprobada por rol en cada lectura y escritura; obtener identidad del guard correcto; verificar grupo, curso, salón, asignación y participante. No ampliar permisos. |
| A4-02 | P0 / Alto | `Role::handle` permite a cualquier auxiliar pasar por toda ruta etiquetada `role:docente`. El controlador `CalendarController` no tiene rama auxiliar y otras acciones hacen validaciones distintas. | `Role.php`, `routes/web.php`, controladores compartidos | Superficie de acceso dependiente de controles ad hoc; potenciales 403/errores o permisos excesivos. Sustituir gradualmente el alias general por permisos explícitos por endpoint, preservando capacidades autorizadas. |
| A4-03 | P1 / Medio | Rutas de mensajería apuntan a `MessageController@getMessagesByCurso` y `MessageController@buscarAlumnos`, cuyos métodos no existen en el controlador actual. También hay una definición duplicada de `POST /admin/messages/store-ajax`; `route:list` expone una sola fila con el nombre final `admin.messages.store`. | `routes/web.php`, `MessageController.php` | Llamadas fallidas o consumidor con nombre de ruta inválido. Identificar primero enlaces y fetches consumidores; conservar compatibilidad y corregir nombres/acciones. |
| A4-04 | P1 / Alto | `bootstrap/app.php` no registra `routes/api.php`. La lista actual de rutas de matrícula contiene solo las tres rutas web de página/verificación; los endpoints JSON y `POST /matricula/guardar` definidos en `routes/api.php` no están registrados. | `bootstrap/app.php`, `routes/api.php`, `MatriculaController.php` | El formulario puede no cargar catálogos o no finalizar registro. No activar escritura pública automáticamente: decidir y proteger contrato, rate limit, validación, idempotencia y errores antes de exponerlo. |
| A4-05 | P1 / Alto | Asistencia no tiene ciclo de persistencia observado: `asistenciaController` y `asispController` solo retornan vistas. En las migraciones revisadas no se encontró tabla de asistencia ni existe un grupo funcional de rutas visible para ello. | controladores de asistencia, `routes/web.php`, `database/migrations` | La interfaz puede aparentar módulo operativo sin registro real. Hace falta definir esquema y reglas antes de implementar; no inventar estados ni frecuencia. |
| A4-06 | P1 / Medio | Calendario es una vista de actividades de cursos y fechas de entrega; el controlador solo lista datos y no ofrece ciclo de crear/editar/eliminar eventos. Apoderado y alumno filtran por hijos/salón; docente por cursos asignados; no hay ruta de calendario auxiliar. | `CalendarController.php`, rutas y vistas por rol | No satisface por sí mismo un calendario de eventos institucionales. Decidir si el alcance es agenda de actividades académicas o administración de eventos antes de añadir persistencia. |
| A4-07 | P1 / Medio | No se encontró un sistema de notificaciones persistentes, destinatarios, estados o relación a eventos. Hay iconos/enlaces de navegación, y el modelo Alumno usa el trait Laravel `Notifiable`, lo cual no acredita un flujo de notificaciones implementado. | modelos, rutas, layouts React/Blade | Riesgo de presentar indicadores sin contenido real. Definir tipos, destinatarios y ciclo de lectura antes de construirlo. |
| A4-08 | P1 / Medio | Matrícula depende de `routes/api.php` para catálogos y escritura; hay además una verificación DNI por servicio externo con token de entorno. El procesamiento tiene una transacción, pero no se pudo verificar su operatividad o unicidad efectiva sin esquema/datos. | `MatriculaController.php`, `routes/api.php`, modelos/migraciones | Formulario inaccesible/incompleto o dependiente de servicio externo. Revisar contrato y validaciones sin exponer endpoint público de escritura hasta completar revisión de seguridad. |
| A4-09 | P2 / Medio | Blade y React conviven; módulos académicos y roles distintos consumen respuestas JSON de controladores compartidos. El manifest existe pero no se comprobó contra build/browser. | `resources/views`, `resources/js`, `vite.config.js` | Posibles divergencias de UX, contrato o bundle. Corregir solo defectos reproducibles y validar rutas/bundles en ambos renderizadores. |
| A4-10 | P2 / Medio | No hay evidencia visual actual para escritorio, tablet y móvil ni pruebas de navegador nuevas. Los resultados en `docs/academic-module/operations.md` son históricos. | vistas Blade, React/CSS, `docs/phase-4/evidence/` | La aceptación visual no está demostrada. Requiere Edge u Opera GX y capturas posteriores a correcciones. |
| A4-11 | P2 / Bajo-medio | Los informes previos describen cobertura académica y pruebas en una instancia aislada; esta inspección no confirmó esquema, versión de BD ni datos presentes. | `docs/academic-module/*`, migraciones, archivos de operación | No generalizar evidencia histórica como estado runtime o producción. Confirmar instancia aislada antes de cualquier prueba de escritura. |

### Seguridad por dominio

- **Guards y acceso:** los tres guards de sesión están definidos. Rutas admin/docente/auxiliar usan `auth` más rol; alumno y apoderado usan guards propios. CSRF lo proporciona el grupo web de Laravel. No se comprobó el comportamiento real de sesión en navegador.
- **IDs y recursos:** varios flujos académicos comprueban relación curso-salón y asignación; `CourseController`, `QualificationController`, servicios ETA e import/export contienen validaciones útiles. Estas comprobaciones no se extienden de forma uniforme a mensajería, catálogos, asistencias y calendarios.
- **Archivos:** importación de Excel valida extensión declarada y autorización docente/auxiliar por asignación en `SalonController`; pruebas de archivo malicioso/tamaño/race no se ejecutaron. Las rutas exactas de almacenamiento y políticas de descarga requieren revisión adicional.
- **Datos personales:** búsquedas/listas pueden exponer nombre y apellido de alumnos o docentes fuera del alcance autorizado. Limitar campos y ámbito; no se inspeccionó el contenido de `.env`.
- **Persistencia:** el guardado académico utiliza transacciones en operaciones identificadas; matrícula también envuelve su procesamiento en transacción. No hubo escrituras para demostrar rollback, constraints o atomicidad sobre la BD activa.

## Estado por módulos

La matriz exhaustiva está en `INVENTARIO_MODULOS.md`. Síntesis: cursos, calificaciones, actividades y ETI/ETA tienen lógica real, servicios, persistencia y pruebas existentes/históricas, pero requieren regresión y verificación de permisos. Usuarios y matrícula tienen ciclos parciales con rutas API de matrícula sin registrar. Mensajería contiene riesgos y contratos sin resolver. Asistencia carece de persistencia observada; calendario solo presenta vencimientos de actividades; notificaciones persistentes no se identificaron. Reportes, soporte, herramientas, anuncios e institucional tienen rutas/vistas, pero su aceptación integral requiere flujo funcional y navegador.

## Integración y operación

- `php artisan route:list` fue ejecutado como lectura; mostró 44 rutas de mensajes y confirmó los targets de acciones ausentes. Filtrando matrícula aparecen tres rutas web y ninguna ruta de la API definida. Calendario expone cuatro rutas web: admin, alumno, apoderado y docente.
- Existe `public/build/manifest.json`; no se ejecutó build porque no se ha iniciado la Fase 4-C y no se necesita modificar frontend en análisis.
- `.env` no se leyó ni se copiaron valores secretos al informe. `config/session.php` usa `SESSION_DRIVER` con default database; el valor efectivo no se confirmó. Logs, conexiones y puertos de base de datos no se consultaron.
- No se cambió Composer/NPM, PHP, migraciones, base de datos, login ni código de producto.

## Límites y evidencia histórica

Los documentos `docs/phase-4/audit/INFORME.md`, `docs/phase-4/f4.1/INFORME.md` y `docs/academic-module/operations.md` incluyen análisis y pruebas de 2026-11-23. Fueron usados como referencia y contrastados con el código actual; sus pruebas no se repitieron. No se conectó a la base aislada `127.0.0.1:13307` ni al puerto 3306. No se probaron endpoints con actores, no se generaron capturas, no se importó un Excel y no se ejecutó una prueba de escritura.

## Decisiones que requieren definición

1. Asistencia: estados permitidos, unidad de registro, quién puede registrar/editar, horario/cierre, regla de duplicidad y visibilidad de alumno/apoderado.
2. Calendario: confirmar si se necesita CRUD de eventos institucionales además de mostrar entregas de actividades; visibilidad y participantes.
3. Notificaciones: tipos de evento, destinatarios por rol, canales y definición de leído/pendiente.
4. Matrícula pública: aprobar el contrato público y protecciones para registrar alumno/apoderado antes de habilitar `routes/api.php`.
5. Mensajería grupal: la política aprobada restringe grupos a contextos autorizados; definir si los grupos incluyen a todos los miembros o solo participantes iniciados antes de cambiar el comportamiento actual.

Las demás áreas pueden avanzar con las reglas ya escritas sin alterar estos puntos.

## Entregables relacionados

- `INVENTARIO_MODULOS.md`
- `MATRIZ_ROLES_PERMISOS.md`
- `MATRIZ_RUTAS.md`
- `PLAN_IMPLEMENTACION.md`

**Puerta de aprobación:** antes de Fase 4-B, revisar hallazgos y plan. Ninguna corrección de código ha comenzado.
