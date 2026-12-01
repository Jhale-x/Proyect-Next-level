# Archivos modificados — Fase 4-B

Este inventario identifica el trabajo atribuible a Fase 4-B dentro de un árbol que ya tenía cambios y archivos no versionados. No se revirtieron cambios anteriores. En particular, `routes/web.php`, `app/Http/Controllers/MessageController.php` y `AlumnosController.php` ya tenían modificaciones previas; los diffs mezclan ambos momentos.

## Código y vistas tocados para Fase 4-B

- `app/Services/MessageAccessService.php` — servicio nuevo para autorización/contexto y destinatarios de mensajería.
- `app/Http/Controllers/MessageController.php` — aislamiento de lectura/escritura, filtros por asignación y tipos de actor; búsqueda de alumnos segura.
- `app/Http/Middleware/Role.php` — retiro del bypass global auxiliar→docente y lista acotada de capacidades compartidas.
- `app/Http/Controllers/AlumnosController.php` — validación y atomicidad de matrícula administrativa interna. El import `DB` ya estaba en el diff previo y se preservó.
- `resources/views/Admin/users.blade.php` — el checkbox del apoderado envía su intención al servidor para validar el formulario legado.
- `routes/web.php` — limpieza limitada de rutas de mensajería inexistentes/duplicadas, sobre un archivo con cambios previos ajenos.
- `public/js/admin/messages.js`, `public/js/docentes/messages.js`, `public/js/auxiliar/messages.js`, `public/js/alumno/messages.js` — escape de contenido dinámico, etiquetas de rol y navegación de tarjeta con teclado.
- `resources/views/Admin/messages.blade.php`, `resources/views/Docentes/messages.blade.php`, `resources/views/auxiliar/messages.blade.php`, `resources/views/Alumno/messages.blade.php` — tarjetas con datos como atributos escapados y semántica de teclado.
- `tests/Feature/Phase4MessageSecurityTest.php` — cobertura focalizada de autorización, aislamiento y denegación sin escritura (archivo no versionado previo en el árbol de trabajo; se mantuvo).
- `tests/Feature/Phase4AdminEnrollmentTest.php` — pruebas nuevas de registro, validación y rollback QR.
- `docs/phase-4/FASE_4B_IMPLEMENTACION.md`, `ARCHIVOS_MODIFICADOS.md`, `DECISIONES_TECNICAS.md` — documentación solicitada.

## Cambios previos preservados

`git status` al inicio mostraba modificaciones en controladores académicos y de UI, `UsersController`, paquetes/manifiestos, rutas, vistas, pruebas, artefactos de `storage`, recursos React y documentación Fase 4-A, entre otros. No se descartaron ni sobrescribieron deliberadamente esos cambios. La API de matrícula, autenticación, DB originales y respaldos no se modificaron.
# Addendum — Fase 4-C.1

Cambios específicos de la validación de smoke (sin reemplazar los cambios preexistentes de la rama):

- `routes/web.php` — destino de `auxiliar.dashboard` conectado al controlador auxiliar existente; ruta de alumno conectada a su acción de dashboard.
- `app/Http/Controllers/CourseController.php` — acción de lectura `alumnoDashboard`, filtrada por salón autenticado.
- `resources/views/Docentes/dashboard.blade.php` — corrección de expresión `Carbon`.
- `resources/views/Alumno/dashboard.blade.php` — atributo de curso y nombre de ruta alineados con esquema y rutas disponibles.
- `tests/Feature/Phase4SmokeTest.php`, `tests/Feature/Phase4CatalogRoutesTest.php` — pruebas dirigidas con modelos transitorios y transacciones.
- `phpunit.xml` — exclusión de las pruebas de integración nuevas del perfil SQLite en memoria; el XML `phpunit.integration.xml` mantiene uso exclusivo de la base aislada.
- `docs/phase-4/README.md` (nuevo), `FASE_4C_VALIDACION.md`, `INFORME_FINAL_FASE_4.md`, `MATRIZ_PRUEBAS.md`, `INCIDENCIAS_Y_CORRECCIONES.md`, `evidence/README.md` — estado, incidencias y pasos pendientes de evidencia.

No se generaron capturas visuales ni se cambió el login, las reglas académicas, las dependencias o las funciones pausadas.
