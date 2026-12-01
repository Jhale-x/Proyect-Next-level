# Fase 4 — Matriz de roles y permisos

**Fecha:** 2026-12-01. Esta matriz separa alcance aprobado de cobertura que el código actual realmente demuestra. No autoriza a ampliar permisos.

## Política aprobada de mensajería

| Actor | Destinatarios y alcance aprobados | Estado de implementación observado |
|---|---|---|
| Administrador | Acceso institucional global | Rutas protegidas por `auth` + `role:administrador`; las validaciones de relación/contexto en escritura siguen siendo necesarias para integridad. |
| Docente | Administradores, auxiliares y alumnos de sus cursos y salones asignados | Parcial: el backend expone recursos con IDs y no verifica asignación/participación en todos los endpoints. |
| Auxiliar | Administradores, docentes y alumnos de sus cursos y salones asignados | Parcial: listado de cursos es global; alias docente amplía superficie; falta aplicar límites en endpoints comunes. |
| Alumno | Docentes y auxiliares de su propio salón | Parcial: algunos métodos usan `Auth::guard('alumno')`; los métodos comunes `chat`/`conversaciones` dependen de `Auth::user()`. |
| Apoderado | Sin acceso por ahora | No se encontró grupo `/apoderado/messages`, coherente con política. Mantener así. |
| Grupos | Únicamente dentro de cursos y salones autorizados | Requiere validar consistencia y pertenencia de curso/salón en todas las operaciones. No se define si un grupo añade automáticamente a todos sus miembros. |

## Guard y ruta de entrada

| Rol | Guard de sesión | Middleware observado | Alcance de rutas visible | Restricción crítica |
|---|---|---|---|---|
| Administrador | `web` | `auth`, `role:administrador` | `/admin/*` | Identidad global no elimina validación de existencia y consistencia de entidades. |
| Docente | `web` | `auth`, `role:docente` | `/docente/*` | Comprobar asignación usuario+curso+salón por endpoint. |
| Auxiliar | `web` | `auth`, `role:auxiliar`; además `Role` permite auxiliar en `role:docente` | `/auxiliar/*` y de facto todas las rutas con `role:docente` | El alias global no es permiso funcional aprobado. Enumerar y autorizar solo capacidades auxiliares previstas. |
| Alumno | `alumno` | `auth:alumno` | `/alumno/*` | Consultas y escrituras usan exclusivamente identidad guard alumno y su salón/ID propio. |
| Apoderado | `apoderado` | `auth:apoderado` | `/apoderado/*` | Cada consulta debe derivar alumnos de relación autenticada, no aceptar IDs de familia ajena. Sin mensajería. |

## Matriz funcional observada

Leyenda: **Sí** = ruta/capacidad visible; **Asignado** = limitado por relación en al menos el flujo principal; **Parcial** = existe, falta comprobación completa; **No observado** = no se encontró ruta funcional suficiente; **Pendiente** = requiere definición de negocio.

| Función | Admin | Docente | Auxiliar | Alumno | Apoderado |
|---|---|---|---|---|---|
| Dashboard/landing | Sí | Sí | Sí | Sí | Sí |
| Gestión de usuarios/personal | Sí | No | No | No | No |
| Gestión de alumnos/matrícula administrativa | Sí | No observado | No observado | No | No |
| Catálogos y asignaciones de cursos/salones | Sí | Consulta asignada | Parcial por alias/rutas ETA | No | No |
| Lectura de cursos | Global | Asignado | Parcial | Salón propio | Cursos de hijos según consultas |
| Edición de calificaciones | Sí | Asignado | Parcial: grupo docente deja entrar, endpoint debe decidir explícitamente | No (lectura propia) | No se halló ruta de notas confirmada en el grupo apoderado |
| ETI | Sí | Sí | No, salvo rutas no observadas | Lectura | No observado |
| ETA | No observado | No observado | Sí | No | No |
| Actividades | Sí | Sí/por curso | Parcial | Lectura | Lectura de actividades ligadas a hijos |
| Asistencia | Pendiente | Pendiente | Pendiente | Pendiente | Pendiente |
| Calendario | Global lectura | Asignado lectura | No observado | Salón propio | Hijos propios |
| Mensajería directa | Global | Solo ámbito autorizado | Solo ámbito autorizado | Personal de salón propio | Prohibido por ahora |
| Mensajería grupal | Cursos/salones institucionales | Solo cursos/salones asignados | Solo cursos/salones asignados | Solo salón/cursos propios | Prohibido |
| Anuncios/institucional | Admin crea/edita | Lectura | Lectura | Lectura | Lectura |
| Notificaciones persistentes | No verificado | No verificado | No verificado | No verificado | No verificado |
| Reportes, herramientas, soporte | Rutas/vistas existentes; alcance por acción no comprobado | Parcial | Parcial | Parcial | Parcial |

## Reglas de autorización por recurso

En Fase 4-B, una operación de lectura o escritura académica deberá comprobar todos los componentes pertinentes antes de consultar o persistir:

1. Actor de la sesión proveniente del guard correcto.
2. Rol/capacidad explícita para la acción.
3. Relación `curso_salon` vigente entre el curso y el salón.
4. Para docente/auxiliar: asignación del usuario al par curso-salón.
5. Para alumno: relación del alumno autenticado con salón, actividad y datos propios.
6. Para apoderado: relación entre apoderado autenticado y cada alumno consultado.
7. Para mensajería: remitente, destinatario, participantes, curso, salón y tipo de receptor deben coincidir con la política aprobada.
8. Para archivos: recurso, curso y salón autorizados antes de importar/exportar; errores no deben dejar escritura parcial.

Los códigos 401/403/404 se deben mantener coherentes con los contratos actuales y probarse con solicitudes positivas y negativas. No confiar en IDs, roles o tipo de destinatario enviados por el navegador.

## Riesgos por rol

- **Admin:** los permisos globales de administración son esperados, pero el uso de IDs inválidos/inconsistentes puede crear relaciones académicas incorrectas.
- **Docente:** los endpoints con IDs de curso, alumno y salón requieren denegación de recursos ajenos, incluidos Excel, conversación y vistas de detalle.
- **Auxiliar:** el alias a docente concede una superficie más amplia que ETA; no retirar a ciegas funciones usadas legítimamente, pero tampoco tratar el alias como política aprobada.
- **Alumno:** aislamiento de notas y cursos es más claro en servicios académicos que en mensajería común. Mensajería debe usar el guard `alumno` y no la identidad web.
- **Apoderado:** la relación de hijos es el límite de seguridad central. La falta de mensajería y de rutas de notas explícitas debe conservarse hasta decisión formal.

## Pruebas de aceptación requeridas después de implementación

Por cada endpoint, probar como mínimo: actor autorizado y contexto válido; actor del mismo rol con curso/salón ajeno; IDs alterados; participante/destinatario ajeno; guard incorrecto/no autenticado; y verificar que cada denegación no deja cambios. Las pruebas de escritura deben correr únicamente contra la instancia desechable confirmada en `127.0.0.1:13307`, nunca 3306 ni bases originales.
