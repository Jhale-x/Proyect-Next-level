# Fase 4.1 — Auditoría de seguridad y autorización por recurso

**Proyecto:** C:\xampp\htdocs\laravel\Proyect_Next_Level  
**Fecha:** 23 de noviembre de 2026  
**Tipo:** auditoría estática de solo lectura.  
**Ejecución de pruebas:** no se hicieron solicitudes HTTP, no se ejecutaron pruebas y no se conectó a ninguna base. No se intentó explotar los hallazgos ni escribir datos. Los hallazgos se derivan de rutas y código revisados; su impacto en runtime queda pendiente de confirmar en un entorno autorizado.

## 1. Resumen ejecutivo

Laravel separa las sesiones web, alumno y apoderado. Los grupos de administrador, docente y auxiliar usan auth más el middleware role; alumno y apoderado usan guards dedicados. No se encontraron policies o gates; la autorización está en el middleware y en comprobaciones manuales de controladores y servicios.

El aislamiento académico es razonable en varias operaciones centrales: CourseController::guardarNotasSalon, detalleSalon, detalleAlumno, detalleApoderado; QualificationController::notas; SalonController::import/export; y EtaGradebookService::saveMany cotejan asignaciones o vínculos de salón/curso/alumno. No toda la superficie tiene esos controles.

**Hallazgos prioritarios:**

1. **Alto — Mensajería permite leer directorios de salones ajenos y consultar catálogos fuera del ámbito asignado.** usuariosSalon, buscarUsuarios y salonesCurso usan IDs del cliente, pero no comprueban asignación o pertenencia del rol; cursosDocente y cursosAuxiliar devuelven todos los cursos.
2. **Alto — Mensajería permite escribir mensajes con relaciones ajenas o incoherentes.** storeAjax, responder y responderAlumno validan principalmente tipos/formato, pero no que curso, salón y destinatario estén vinculados al actor. Los endpoints se exponen bajo grupos docente, auxiliar y alumno, no solo administrador.
3. **Alto — Role concede a auxiliares todas las rutas etiquetadas role:docente.** Algunas acciones limitan datos por asignación; otras tienen reglas distintas. El alias es global al grupo y no representa autorización recurso por recurso.
4. **Medio — chat y conversaciones usan Auth::user() también en rutas de alumno, que autentican con auth:alumno.** Esa identidad web no corresponde a la sesión del alumno; esos métodos no resuelven correctamente al actor y carecen de comprobación de relación curso/salón.
5. **Medio — routes/web.php define dos veces POST /admin/messages/store-ajax.** Ambas apuntan al mismo método y middleware; se distinguen por el nombre, creando ambigüedad operacional, aunque ambas conservan la protección admin.
6. **Medio — getMessagesByCurso y buscarAlumnos aparecen como acciones de ruta, pero no se encontraron como métodos de MessageController.** Si se ejecutan, el despacho puede terminar en error 500.
7. **Medio — bootstrap/app.php no muestra la carga de routes/api.php.** El archivo define rutas públicas de matrícula, incluido POST /matricula/guardar, pero withRouting solo indica web, commands y health. Según esa configuración, esas rutas API no quedarían registradas; hay que confirmarlo con route:list.

No se encontró evidencia estática de que un alumno pueda modificar calificaciones: sus rutas de notas son de lectura y QualificationController::notas filtra al alumno autenticado. Tampoco se encontró una ruta académica de apoderado que acepte directamente un id_alumno arbitrario; los datos parten de la relación del apoderado. Esto no sustituye pruebas HTTP negativas.

## 2. Arquitectura de autenticación

### Guards y proveedores

En config/auth.php:

| Guard | Driver/proveedor | Modelo/identificador |
|---|---|---|
| web | sesión, users | App\Models\User, PK id_usuario |
| alumno | sesión, alumnos | App\Models\Alumno, PK id_alumno |
| apoderado | sesión, apoderados | App\Models\Apoderado, PK id_apoderado |

Alumno::apoderado() vincula por id_apoderado; Apoderado::alumnos() devuelve alumnos vinculados. Alumno::salon() devuelve su salón. User::salones() usa docente_salon con id_usuario, id_salon e id_curso.

### Middleware

app/Http/Middleware/Role.php consulta el guard por defecto con Auth::check() y compara Auth::user()->rol. Si la ruta exige docente, permite docente o auxiliar. Si un usuario web tiene otro rol, redirige a la página de su rol en vez de devolver 403. Sin sesión web, redirige a login.user.

bootstrap/app.php define role como alias y configura redirecciones de invitados por prefijo. Las rutas alumno y apoderado usan guards dedicados, sin depender de Role.

No se encontraron declaraciones Gate::define, llamadas a authorize() de policies ni archivos de policy en la búsqueda estática. Los checks de propiedad se implementan manualmente.

## 3. Matriz de permisos observada

Esta tabla resume las rutas/código observados; no representa una política de producto aprobada.

| Rol | Rutas/capacidades observadas | Límite/observación |
|---|---|---|
| Administrador | Grupo /admin/*: dashboard, gestión institucional, alumnos, usuarios, cursos/salones, configuración, ETI, calificaciones, actividades, mensajes, calendario, herramientas y soporte. | Acceso global esperado. Mensajería valida débilmente la integridad de IDs, aunque el alcance global admin sea intencional. |
| Docente | /docente/*: dashboard, cursos/salones, notas y Excel, actividades, calificaciones, mensajes, ETI, calendario, herramientas y soporte. | Listas académicas suelen consultar docente_salon; operaciones de salón cotejan curso/salón asignado. Mensajería no tiene alcance consistente. |
| Auxiliar | /auxiliar/*: dashboard, institucional, ETA, actividad, mensajes, herramientas/soporte. | Role también permite entrar a todo /docente/*. ETA limita por asignación; otras acciones tienen reglas diferentes o fallan. |
| Alumno | Guard auth:alumno: dashboard, institucional, cursos/detalle, actividad, calificaciones de lectura, mensajes, calendario, herramientas/soporte y vista ETI. | Cursos/notas/calendario suelen limitarse por su salón; QualificationController::notas reduce a su id_alumno. Mensajería tiene IDs sin relación y guard incorrecto en ciertos métodos. No hay rutas de escritura de notas bajo este grupo. |
| Apoderado | Guard auth:apoderado: institucional, cursos/detalle, actividad, calendario, herramientas y soporte. | Cursos/actividad/calendario consultan alumnos vinculados. No hay rutas /apoderado para calificaciones, ETI o mensajes. |

## 4. Inventario de rutas y exposición

### Rutas públicas web

- /, /web, /propuesta-educativa, /pagina_institucional, /matricula, /matricula/formulario, /matricula/verificar y /react-test no declaran middleware de autenticación en routes/web.php.
- /auth/* contiene formularios/login/logout.
- /matricula/verificar usa MatriculaController::store; debe distinguirse del procesarMatricula en routes/api.php.

### Grupos protegidos

| Prefijo | Middleware | Superficie principal |
|---|---|---|
| /admin | auth, role:administrador | Gestión global, con IDs de curso, salón, usuario y alumno. |
| /docente | auth, role:docente | El middleware también acepta auxiliares. Cursos/salones/notas/Excel, actividades, calificaciones, mensajes y ETI. |
| /auxiliar | auth, role:auxiliar | ETA, actividad, mensajes, búsqueda, herramientas y soporte. |
| /alumno | auth:alumno | Cursos/detalle, actividad, calificaciones de lectura, mensajes, calendario y vista ETI. |
| /apoderado | auth:apoderado | Cursos/detalle, actividad, calendario, herramientas y soporte. |

### Controladores compartidos

- CourseController: admin, docente, alumno y apoderado.
- QualificationController: admin/docente/alumno comparten métodos con chequeos internos.
- ActivityController: index compartido por cinco roles; escritura en admin/docente.
- EtisController y EtiController: ETI/ETA con comprobaciones internas y EtaGradebookService.
- MessageController: endpoints compartidos entre grupos; varios no delimitan por rol/recurso.
- CalendarController, ToolController y SuportController: reciben rutas de distintos roles y seleccionan vista/consulta dentro de index.

### Rutas duplicadas o con acciones no resueltas

- routes/web.php líneas 163–164 define dos veces POST /admin/messages/store-ajax a MessageController::storeAjax, con nombres admin.messages.ajax y admin.messages.store. Ambas están protegidas por auth y role:administrador.
- GET /{prefijo}/messages/get-chat/{id_curso} apunta a MessageController::getMessagesByCurso en admin/docente/auxiliar/alumno; no se encontró ese método.
- GET /admin/buscar-alumnos y /auxiliar/buscar-alumnos apuntan a MessageController::buscarAlumnos; no se encontró ese método. La búsqueda existente se llama buscarUsuarios.
- Las rutas de alumno /messages/chat/{idCursoSalon} y /messages/conversaciones/{idSalon} invocan métodos que leen Auth::user(), no Auth::guard('alumno').

## 5. Hallazgos por recurso

### F4.1-01 — Directorios y catálogos ajenos por mensajería

**Prioridad: ALTA | Dificultad: MEDIA**  
**Evidencia:** MessageController::usuariosSalon (línea 454), salonesCurso (654), buscarUsuarios (827), cursosDocente (236), cursosAuxiliar (337); rutas de mensajes en routes/web.php.

- usuariosSalon(idCursoSalon) obtiene el registro por ID y devuelve alumnos del salón y personal asignado al par curso/salón. No valida que el actor sea admin, docente/auxiliar asignado, alumno del salón o apoderado de alumno del salón. Alumno y auxiliar tienen ruta a este método.
- buscarUsuarios acepta id_curso_salon y busca alumnos de ese salón y docentes globales; no valida relación del actor ni restringe los docentes al curso/salón.
- salonesCurso(id_curso) devuelve salones de cualquier curso recibido sin comprobar asignación o salón propio.
- cursosDocente() y cursosAuxiliar() devuelven todos los cursos, aunque sus páginas principales sí filtran por asignaciones.

**Impacto potencial:** enumerar cursos/salones y nombres de alumnos fuera del ámbito del usuario. usuariosSalon devuelve nombre y apellido. No se ejecutaron solicitudes.

### F4.1-02 — Mensajes con IDs de contexto/destinatario no vinculados

**Prioridad: ALTA | Dificultad: MEDIA**  
**Evidencia:** MessageController::storeAjax (865), responder (916), responderAlumno (961); rutas POST /messages/store-ajax por admin/docente/auxiliar/alumno y /messages/responder por admin/docente/auxiliar y alumno.

- storeAjax valida que curso y salón sean enteros, que contenido y tipo tengan formato válido y que destinatario sea entero nullable. No valida existencia del par curso-salón, asignación del actor, pertenencia del alumno o relación del destinatario. En tipo individual asigna receptor_tipo=user incluso si el destinatario lógico fuese alumno.
- responder escribe con el usuario web actual, pero no comprueba que participe en el hilo, que el salón pertenezca al curso, que el docente/auxiliar esté asignado o que el receptor pertenezca al grupo.
- responderAlumno conserva como emisor el id_alumno autenticado, lo cual evita suplantar al emisor, pero acepta destinatario, curso y salón sin cotejar que correspondan al actor o conversación.
- **POST /admin/messages/store-ajax** está protegido por auth y role:administrador; no es anónimo y el acceso global del administrador es esperado. El mismo storeAjax también está expuesto bajo rutas docente, auxiliar y alumno; allí la falta de chequeos de recurso sí crea riesgo de aislamiento. La definición duplicada admin usa el mismo handler.

**Impacto potencial:** escribir mensajes para otro curso/salón o destinatario, o crear relaciones inconsistentes. Las claves foráneas pueden rechazar IDs inexistentes, pero no impiden usar IDs existentes ajenos. No se hicieron escrituras.

### F4.1-03 — Lectura de chats sin permiso de recurso y guard alumno incorrecto

**Prioridad: ALTA para aislamiento; MEDIA para fallo funcional | Dificultad: MEDIA**  
**Evidencia:** MessageController::chat (779), conversaciones (673), rutas de mensajes de alumno/docente/auxiliar.

- chat usa Auth::user() y parámetros tipo/usuario del cliente. Filtra mensajes del curso-salón y de participantes, pero no valida asignación del actor ni que el destinatario pertenezca al salón. Un docente puede probar IDs de salón ajenos; el filtro de participante reduce exposición, pero no sustituye permiso por recurso.
- Con sesión alumno, Auth::user() puede ser null porque la ruta usa auth:alumno; el acceso a $admin->id_usuario falla.
- conversaciones usa Auth::user()->id_usuario y consulta un ID de curso-salón sin comprobar asignación. Solo devuelve hilos donde aparece ese usuario web, pero no valida autorización de salón; la ruta alumno no usa el guard consultado.
- iniciarConversacion valida enteros y los devuelve; no persiste ni comprueba pertenencia.

### F4.1-04 — Auxiliar entra a todo el grupo docente

**Prioridad: ALTA | Dificultad: MEDIA**  
**Evidencia:** Role::handle (app/Http/Middleware/Role.php:17–20), grupo /docente en routes/web.php:179.

El middleware permite explícitamente rol auxiliar para cada ruta role:docente. Los métodos secundarios no son uniformes: docenteDashboard filtra por el id_usuario actual; CourseController y QualificationController consultan asignaciones; ActivityController::authorizeCourse permite admin/docente y rechaza auxiliar; CalendarController solo acepta rol docente o administrador; ETA usa filtros propios. El riesgo es una superficie más amplia y dependiente de controles ad hoc. Definir por ruta las funciones auxiliares aprobadas; no quitar el alias sin preservar ETA y las funciones actuales.

### F4.1-05 — Rutas de mensajería duplicadas/no resueltas

**Prioridad: MEDIA | Dificultad: BAJA**  
**Evidencia:** routes/web.php:59, 154, 241, 327, 408; métodos de MessageController.

getMessagesByCurso y buscarAlumnos no aparecen como métodos, pese a que rutas los referencian. La duplicación admin de store-ajax usa la misma URI, handler y middleware y solo cambia el route name. Si se invocan las acciones ausentes, se espera un error de resolución; no se confirmó por HTTP.

### F4.1-06 — ETI/ETA: controles de nota razonables; catálogos algo más amplios

**Prioridad: MEDIA-BAJA | Dificultad: BAJA**  
**Evidencia:** EtaGradebookService::visibleEtaCourseIds/saveMany/relationshipErrors; EtisController y EtiController.

- saveMany valida rol, curso ETA visible, salón asociado, asignación, alumno y actividad; revalida dentro de transacción. No se identificó ruta de escritura ETI/ETA para alumno o apoderado.
- notes limita por cursos ETA visibles; averages vuelve a limitar a esos cursos.
- getAlumnos limita no administradores a asignaciones ETA, pero devuelve nombre, apellido y DNI. Confirmar si el DNI completo se necesita para docentes/auxiliares.
- getGradosByNivel devuelve todos los grados del nivel solicitado sin cotejar curso ETA asignado. Parece catálogo no sensible, pero puede acotarse.
- getPromedios/exportarPromedios empiezan con IDs globales; el servicio averages limita los resultados por cursos visibles. Confirmar el payload final con prueba de respuesta.

### F4.1-07 — Alumno/apoderado: aislamiento académico observado

**Observación positiva; aceptación HTTP pendiente.**  
**Evidencia:** CourseController::detalleAlumno/detalleApoderado; QualificationController::cursos/salones/notas; ActivityController::index; CalendarController::index.

- Alumno: detalle verifica curso-salón propio y lee notas solo con su id_alumno; las calificaciones reducen alumnos a la identidad de sesión. Actividad/calendario se acotan por salón propio.
- Apoderado: cursos, actividad y calendario parten de alumnos vinculados; detalle de curso devuelve únicamente hijos con salón asociado a ese curso.
- Si apoderado solicita un curso ajeno, detalleApoderado carga actividades del curso y devuelve alumnos vacío. No se observó nota de terceros, pero recomendar 404 cuando el curso no tenga relación con ningún hijo y evitar metadatos de cursos ajenos.
- No hay rutas de calificaciones, ETI o mensajes en /apoderado; es ausencia de ruta, no permiso otorgado.

### F4.1-08 — Matrícula pública y rutas API

**Prioridad: MEDIA | Dificultad: MEDIA**  
**Evidencia:** bootstrap/app.php, routes/api.php, MatriculaController::procesarMatricula (151).

- bootstrap/app.php muestra withRouting(web, commands, health) sin argumento api ni inclusión explícita de routes/api.php. No se puede asumir que POST /api/matricula/guardar esté registrado.
- Si se activa, procesarMatricula crea alumno/apoderado/matrícula en transacción y no exige autenticación, aparentemente por ser matrícula pública. La ruta no declara throttling explícito. Revisar automatización/duplicados de DNI, idempotencia y límites de monto_total contra el precio oficial.
- El catch retorna el mensaje de excepción al cliente en JSON 500, lo que puede revelar detalles internos si el endpoint se expone.

## 6. Controladores prioritarios

| Controlador | Evidencia de acceso | Conclusión estática |
|---|---|---|
| CourseController | Listas por asignación/guard; detalleSalon y guardarNotasSalon verifican curso-salón, asignación, curso-actividad y alumno-salón, con revalidación transaccional. detalleAlumno usa su id; detalleApoderado usa relación de hijos. | Aislamiento fuerte en libreta/notas; cobertura runtime pendiente. |
| SalonController | CRUD/porNivel en grupo admin; import/export usan authorizeCourseSalon, admin global o docente/auxiliar asignado. | Bien delimitado por curso-salón según código. |
| QualificationController | Docente/auxiliar por docente_salon; alumno por su salón y, en notas, su propio id_alumno. | Solo lectura en rutas revisadas; buen filtro estático. |
| ActivityController | Índice admin global, docente/auxiliar por cursos asignados, alumno por salón, apoderado por hijos. authorizeCourse acepta admin/docente y exige asignación. | Escritura de auxiliar rechazada por helper aunque middleware permita entrar al grupo docente. |
| EtisController/EtiController | ETA delega acceso y escritura a EtaGradebookService; los datos usan visibleEtaCourseIds. | No se halló escritura fuera de asignación. Revisar DNI de alumnos y catálogo de grados. |
| MessageController | Consultas genéricas por IDs; métodos no filtran actor/curso/salón/asignación en varios endpoints. | Mayor riesgo de exposición y escritura cruzada. |
| AlumnosController | Rutas de registro/listado/detalle/edición dentro de /admin; show/edit/update toman id_alumno. | No hay IDOR entre roles por las rutas observadas; depende de middleware efectivo. |
| UsersController | CRUD por id_usuario únicamente bajo /admin; rol validado como admin/docente/auxiliar. | Manipulación del ID queda tras prefijo admin; último administrador/autorreducción son reglas de negocio no especificadas. |
| MatriculaController | Catálogos y procesamiento público; rutas API posiblemente no cargadas. | Confirmar registro de rutas; revisar abuso, duplicados y filtración de errores antes de activar. |

## 7. Matriz de pruebas positivas/negativas propuesta

No ejecutada en esta fase. Preparar con fixtures desechables en la base aislada identificada; para pruebas negativas de escritura, usar una base de prueba transaccional y verificar que no quede ninguna fila. No usar datos reales.

| Prueba | Actor/recurso | Resultado esperado |
|---|---|---|
| Invitado → /admin, /docente, /auxiliar | Sin sesión | 302 al login del prefijo en navegación web; 401 si el contrato JSON lo establece. |
| Invitado → /alumno o /apoderado | Sin guard correspondiente | 302 al login de alumno/familia en navegación web; 401 para JSON según contrato. |
| Rol incorrecto → grupo protegido | Alumno en admin; admin en docente; docente en auxiliar | Denegación; actualmente Role redirige 302 a landing propia en sesión web. |
| Auxiliar → cada ruta /docente | Usuario auxiliar autenticado | Determinar permiso ruta por ruta; 403 en funciones no aprobadas, preservar ETA y capacidades autorizadas. |
| Docente consulta curso/salón ajeno | IDs existentes no asignados | 403; 404 si relación curso-salón no existe, según contrato; cero datos en payload. |
| Docente guarda nota de otro salón/actividad | ID alumno o curso-actividad ajena | 403/422 sin cambios. |
| Docente importa/exporta curso-salón ajeno | IDs manipulados | 403 o 404 sin escritura; descarga no debe devolver datos. |
| Alumno cambia idCurso/idSalon | Detalle/calificaciones | 404 para vínculo curso-salón inexistente; 403 para otro salón existente; ningún alumno/notas ajenos en respuesta. |
| Apoderado solicita curso de familia ajena | ID de curso no asociado a hijos | 404 recomendado; jamás incluir notas/nombres ajenos. |
| Apoderado intenta ID de alumno ajeno | Rutas disponibles | 403/404 y sin datos del alumno. |
| Alumno/apoderado llama endpoint de escritura | Notas o ETA de otros grupos | 404/302/403 conforme ruta; cero cambios. |
| Roster de mensajería con ID ajeno | usuariosSalon/buscarUsuarios | 403/404 y sin nombres del salón ajeno. |
| Cursos/salones de mensajería con ID ajeno | cursos/salonesCurso | Solo asignados/salón propio; 403/404. |
| Mensaje con curso y salón incongruentes | store-ajax, responder | 403/422, sin fila. |
| Respuesta a destinatario/hilo ajeno | responder/responderAlumno | 403/404, sin fila. |
| Actividad de otro curso | Asignar/editar por docente | 403; no cambiar actividad ajena. |
| ETI/ETA de otro alumno/curso | Docente/auxiliar altera IDs | 422 con error de fila; lote atómico sin cambios. |
| Admin sobre recurso fuera de asignación | Operación administrativa autorizada | Permitido con validación/integridad ordinaria, sin restricción accidental. |
| get-chat/buscar-alumnos | Llamar rutas si aparecen activas | Acción resuelta y permiso documentado; verificar posibles errores 500 actuales. |

### Códigos HTTP

- **302:** comportamiento actual de navegación cuando falta autenticación o Role redirige un rol web no esperado. No es un contrato JSON estable.
- **401:** apropiado para API/petición JSON sin sesión, si así se configura la negociación.
- **403:** actor autenticado sin permiso sobre recurso existente; aparece en checks de asignación.
- **404:** recurso o vínculo curso-salón inexistente; algunos detalles ya lo usan.
- **422:** datos inválidos/relaciones inválidas. Debe comprobarse cero escritura al recibirlo.

## 8. Recomendaciones priorizadas

| Prioridad | Recomendación | Dificultad | Dependencia/riesgo |
|---|---|---|---|
| P0 | Centralizar autorización de mensajería por actor, curso, curso-salón, destinatario y participante; aplicar a roster, búsqueda, listas, chat y escritura. | Media-alta | Acordar si alumno puede contactar a otros alumnos o solo personal. Preservar admin global. |
| P0 | En storeAjax, responder y responderAlumno, derivar emisor del guard y validar el par curso-salón, asignación, alumno y destinatario. | Media | Casos individuales/grupales, IDs legacy y relaciones históricas. Añadir pruebas de cero escritura. |
| P0 | Filtrar usuariosSalon, buscarUsuarios, salonesCurso y cursosDocente/Auxiliar por asignación o salón propio; reducir campos personales y revisar si DNI completo es necesario. | Media | La UI puede depender de listas globales actualmente expuestas. |
| P0 | Decidir explícitamente qué rutas docentes puede utilizar el auxiliar y cambiar el alias global por permiso específico, preservando ETA y funciones auxiliares necesarias. | Media | Auditar todas las rutas de /docente antes de retirar acceso. |
| P1 | Corregir guard en chat/conversaciones de alumno y limitar por id_alumno, salón y participantes autenticados. | Baja-media | Definir chat grupal/directo para alumno. |
| P1 | Resolver acciones de ruta inexistentes y eliminar duplicidad admin después de buscar consumidores de ambos nombres. | Baja | Inspeccionar JS/Blade y route:list. |
| P1 | Confirmar carga de routes/api.php; antes de activarlo, definir rate limit, idempotencia, restricciones de matrícula y errores públicos. | Baja-media | Evitar activar escritura pública por accidente. |
| P2 | Uniformar autorización y códigos 403/404 en actividades y detalles por apoderado. | Baja-media | Confirmar requisito de negocio sobre cursos compartidos. |
| P2 | Añadir policies/servicios compartidos solo gradualmente, tras tener matriz aprobada por rol/recurso. | Media-alta | Evitar refactor transversal que cambie permisos legítimos. |

## 9. Límites de verificación

- No se conectó a la base 127.0.0.1:13307 ni a bases originales.
- No se ejecutaron route:list, pruebas HTTP, pruebas de permisos ni navegador.
- No se comprobaron constraints activas de la base ni el registro efectivo de routes/api.php.
- No se explotaron hallazgos; el riesgo de mensajería deriva de rutas expuestas y ausencia de chequeos de pertenencia en métodos.
- La definición exacta de funciones permitidas a auxiliar/alumno/apoderado requiere política de negocio; este informe no amplía permisos.

## 10. Conclusión

Las operaciones académicas de calificaciones y ETA/ETI contienen verificaciones explícitas de asignación y relación que deben preservarse. Mensajería es el foco principal: acepta IDs manipulables sin autorización consistente por curso/salón/participante. El alias auxiliar→docente aumenta la superficie y hace desigual la aplicación de permisos. Además, las rutas API de matrícula no aparecen conectadas en bootstrap/app.php.

**Estado:** se recomienda revisar el contrato de mensajería por rol y decidir el alcance del auxiliar antes de implementar. Después, corregir los P0 y ejecutar pruebas negativas con fixtures aislados. No se implementó ninguna corrección en esta fase.
