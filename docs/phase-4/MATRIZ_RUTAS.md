# Fase 4 — Matriz de rutas y contratos

**Fecha:** 2026-12-01. Contraste realizado con el código actual y `php artisan route:list` (lectura). Esta tabla destaca contratos de riesgo; el resto de rutas se agrupa por prefijo para mantener el informe útil.

## Grupos principales

| Prefijo | Guard/middleware en código | Funciones principales | Contrato/observaciones |
|---|---|---|---|
| Público `/`, `/web`, `/propuesta-educativa`, `/pagina_institucional`, `/matricula*` | Grupo web; sin autenticación de rol | Portal, vistas de matrícula, verificación DNI | CSRF de web. `POST /matricula/verificar` almacena estado de verificación en sesión. No equivale a registrar matrícula. |
| `/auth/*` | Web; endpoints de login/logout | Login admin/docente/auxiliar, alumno, familia | No cambiar en esta fase salvo defecto reproducible y aprobación expresa. |
| `/admin/*` | `auth` + `role:administrador` | Usuarios, alumnos, cursos, salones, notas, ETI, actividades, mensajes, calendario, anuncios, soporte/herramientas y catálogos | Backend debe seguir validando IDs aunque el prefijo sea admin. |
| `/docente/*` | `auth` + `role:docente`; el middleware también acepta auxiliares | Cursos, salones, notas, Excel, actividades, ETI, mensajes, calendario | Toda operación de recurso debe comprobar asignación docente+curso+salón. |
| `/auxiliar/*` | `auth` + `role:auxiliar` | ETA, mensajería, actividad, soporte/herramientas | No calendario observado; además el alias `role:docente` abre acciones adicionales. |
| `/alumno/*` | `auth:alumno` | Cursos, detalle/notas lectura, actividad, ETI lectura, mensajería, calendario, soporte/herramientas | Controladores deben usar el guard alumno en todos los métodos. |
| `/apoderado/*` | `auth:apoderado` | Cursos, actividad, calendario, institucional, soporte/herramientas | Derivar alumnos del apoderado autenticado en toda consulta; sin grupo de mensajes. |
| API definida en `routes/api.php` | No registrada en `bootstrap/app.php` | Catálogos y `POST /matricula/guardar` | `route:list` no muestra endpoints; no habilitarlos antes de revisión de escritura pública. |

## Rutas de mensajería con fallo o riesgo

| Método / URI | Nombre observado | Acción | Middleware | Hallazgo y contrato esperado |
|---|---|---|---|---|
| GET `/admin/buscar-alumnos` | `admin.messages.search` | `MessageController@buscarAlumnos` | Admin | Método no existe en controlador actual. Confirmar consumidor y escoger acción real compatible. |
| GET `/{admin,docente,auxiliar,alumno}/messages/get-chat/{id_curso}` | nombres `*.messages.getChat` | `MessageController@getMessagesByCurso` | Grupo correspondiente | Método ausente. Corregir solo tras mapear UI/JS y acordar respuesta JSON. |
| GET `/admin/messages/curso/{id}/salones` y equivalentes docente/auxiliar/alumno | `*.messages.salones` | `salonesCurso` | Grupo | Método existe; debe exigir el curso autorizado por actor. Alumno debería limitarse a su salón. |
| GET `/.../messages/usuarios/{idCursoSalon}` | `*.messages.usuarios` | `usuariosSalon` | Grupo | Método existe; comprueba y obtiene curso-salón, pero no autorización del actor sobre ese recurso. |
| GET `/.../messages/buscar-usuarios` | `*.buscar.usuarios` | `buscarUsuarios` | Grupo | Usa `id_curso_salon`, no verifica asignación/participación; devuelve docentes globales además de alumnos del salón. |
| GET `/.../messages/chat/{idCursoSalon}` | `*.messages.chat` | `chat` | Grupo; alumno `auth:alumno` | Método usa `Auth::user()` y no resuelve identidad del alumno; tampoco comprueba permiso del actor sobre el salón/curso. |
| GET `/.../messages/conversaciones/{idSalon}` | `*.messages.conversaciones` | `conversaciones` | Grupo; alumno `auth:alumno` | Usa usuario web y consulta el parámetro como `id_curso_salon`; guard y autorización de recurso inconsistentes. |
| POST `/admin/messages/store-ajax` | `admin.messages.ajax` y luego `admin.messages.store` en fuente; route:list solo presenta `admin.messages.store` | `storeAjax` | Admin | Definición duplicada de misma URI y acción. Resolver consumidores de ambos nombres antes de eliminar duplicidad. |
| POST `/.../messages/store-ajax` | `*.messages.store` | `storeAjax` | Admin/docente/auxiliar/alumno | Valida formato, pero no relación actor-destinatario-contexto. Alumno no debe pasar por identidad web. Grupos solo dentro de contexto autorizado. |
| POST `/.../messages/responder` | `*.messages.responder` | `responder` o `responderAlumno` | Web; alumno usa guard separado | Validación de campos no demuestra participación en hilo, asignación, vínculo ni pertenencia del receptor. |
| GET `/docente/messages/cursos`, `/auxiliar/messages/cursos` | `*.messages.cursos` | `cursosDocente`, `cursosAuxiliar` | Grupo | Ambos métodos devuelven todos los cursos; deben respetar asignación. |

Política de destinatarios fijada en `MATRIZ_ROLES_PERMISOS.md`: admin global; docente a admin/auxiliar/alumnos asignados; auxiliar a admin/docentes/alumnos asignados; alumno a docentes/auxiliares del propio salón; apoderado sin mensajes; grupos solo en ámbito autorizado.

## Rutas académicas y archivos

| Operación | Ruta/prefijo | Autorización observada | Verificación pendiente |
|---|---|---|---|
| Cursos/gestión/asignación | `/admin/courses*`, rutas docentes y de vista para alumno/apoderado | Middleware por rol; `CourseController` usa relaciones y `CourseSalonAssignmentRules` | Negativos por IDs cruzados, duplicados, auxiliares y datos no persistidos parcialmente. |
| Detalle de salón y notas | `/admin/salones/{id}/*`, `/docente/salones/{id}/*` | Comprobación curso-salón y asignación en controladores; transacción para guardado | Verificar todos los endpoints y códigos HTTP con recursos ajenos. |
| ETI/ETA | `/admin/eti/*`, `/docente/eti/*`, `/auxiliar/eta/*` | Guard/middleware y `EtaGradebookService` | Guards, asociación actividad-salón y rechazo atómico. |
| Importar/exportar libro | `POST /{admin,docente}/salones/{id}/import`, `GET /{admin,docente}/salones/{id}/export/{idCurso}` (más alcance permitido por rutas existentes) | `SalonController` valida curso-salón/asignación para usuarios no admin | Revisar tipo/tamaño/contenido XLSX, atomicidad, descarga y aislamiento con fixtures. |
| Actividades/porcentajes | `/admin/activities/*`, `/docente/activities/*` | Validaciones en `ActivityController`; autorización manual | Revisar métodos y consumidores Blade, incluidas acciones por lote. |
| Calificaciones alumno | `/alumno/qualifications*` | Lectura, filtros de alumno/salón en `QualificationController` | No permitir IDs alterados ni ampliar lectura a hermanos/otros salones. |

## Matrícula, calendario y asistencia

| Área | Estado de rutas/contrato | Requisito previo |
|---|---|---|
| Matrícula pública | `GET /matricula`, `GET /matricula/formulario`, `POST /matricula/verificar`; solo 3 rutas salen en filtro. Los catálogos y `POST /matricula/guardar` viven en `routes/api.php`, no registrado. | Revisar consumidores del formulario, schema, limitación de solicitudes, idempotencia, errores y protección de datos antes de registrar API de escritura. |
| Calendario | `GET /{admin,docente,alumno,apoderado}/calendar` | Solo entrega actividades académicas; definir si habrá eventos CRUD y su política antes de añadir rutas. |
| Asistencia | No aparece ciclo de rutas funcional ni endpoints de escritura en controladores citados | Requiere reglas de negocio y esquema aprobado antes de diseñar contratos. |
| Notificaciones | No se identificó grupo de rutas/servicio persistente | Requiere catálogo de evento, destinatario y leído/no leído. |

## Contratos HTTP y convenciones

En fase de implementación se debe preservar método, URI, nombre de ruta y consumidores hasta demostrar que se pueden cambiar en conjunto. JSON de éxito/validación debe conservar forma esperada por cada consumidor; las denegaciones deben ser consistentes (401 invitado, 403 recurso no autorizado o 404 donde se oculta existencia según convención). Los formularios Blade mantienen CSRF de web; no mover operaciones de escritura al grupo API sin protección explícita.

## Comprobaciones ejecutadas

- `php artisan route:list --path=messages --except-vendor --no-ansi`: 44 rutas listadas; acciones `getMessagesByCurso` aparecen en ruta aunque no en clase; se muestra una sola ruta admin para `store-ajax`.
- `php artisan route:list --path=matricula --except-vendor --no-ansi`: 3 rutas web, sin rutas API.
- `php artisan route:list --path=calendar --except-vendor --no-ansi`: 4 rutas, correspondientes a admin, alumno, apoderado y docente.
- Búsqueda estática de métodos/actions, guards, políticas y consumers. No se hicieron solicitudes HTTP.
