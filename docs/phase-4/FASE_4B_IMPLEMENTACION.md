# Fase 4-B — Implementación

**Estado:** implementada dentro del alcance autorizado. **Fase 4-C:** no iniciada.

## Alcance realizado

### P0 — Mensajería y permisos

- Se añadió `MessageAccessService` como punto común para identificar actor, validar contexto curso-salón y calcular destinatarios permitidos.
- Se limitaron cursos, salones, directorios, conversaciones y búsquedas a las asignaciones del docente/auxiliar o al salón propio del alumno. El administrador conserva acceso global conforme al plan.
- Las lecturas y escrituras directas validan actor, destinatario y coincidencia del par curso-salón. El alumno usa su guard y sus columnas tipadas. Se mantienen bloqueados apoderados y contactos no permitidos.
- Se eliminó la equivalencia global auxiliar→docente. Se habilitaron explícitamente las rutas docentes compartidas que tienen control de asignación y las rutas de calificaciones aprobadas; los endpoints de mensajes/ETI no quedan habilitados por ese alias.
- Se retiraron las cuatro rutas `get-chat/{id_curso}` que apuntaban a un método inexistente y no tenían consumidor activo localizado; se quitó el duplicado `admin.messages.ajax`, preservando la ruta efectiva `admin.messages.store`.
- Las vistas y scripts de mensajería escapan texto del servidor antes de construir HTML y permiten abrir las tarjetas de curso con teclado.
- Los grupos no crean membresía automática ni se les añadió una regla de pertenencia.

### P1 — Matrícula administrativa interna

- El `store` de `AlumnosController` valida existencia de catálogos y exige una selección coherente de salón: facultad o grado+sección. Los IDs deben coincidir con un salón del nivel seleccionado.
- Se validan DNI de ocho dígitos y unicidad del alumno/apoderado, además de datos básicos del formulario.
- Si se solicita o se empieza a llenar el apoderado, los tres campos son obligatorios. El registro de apoderado, alumno, archivo QR y referencia QR queda dentro de transacción; ante error se elimina el archivo QR generado y se revierten las filas.
- No se alteraron login, guards, reglas de asignación académica ni el flujo de actualización. La API pública de matrícula permanece sin cambios.

## Esquema y entorno de pruebas

Antes de integrar escrituras se confirmó listener únicamente en `127.0.0.1:13307`, base `next_level_recovery_import`, MariaDB 10.11.16 y `datadir` bajo `storage/app/phase26_integration/mariadb-data`. Se inspeccionaron columnas y claves de `messages`, usuarios/alumnos, cursos, asignaciones, niveles, grados, secciones, salones y apoderados. No se utilizó el servicio 3306 ni se consultaron bases originales o respaldos.

## Verificaciones ejecutadas

- Pruebas focalizadas en instancia aislada: `Phase4AdminEnrollmentTest` (3 pruebas, 19 aserciones) y `Phase4MessageSecurityTest` (3 pruebas, 32 aserciones): **6 pasaron, 51 aserciones**.
- Cálculos académicos existentes: `CourseGradeCalculatorTest`: **11 pasaron, 36 aserciones**.
- `php -l` en PHP modificado y pruebas; `node --check` en los cuatro scripts de mensajería; `php artisan route:list` para mensajería y matrícula; `git diff --check`: sin errores.
- No se ejecutó build frontend ni validación visual en navegador. No se declara aceptación visual.

## Pendientes y límites

Se dejan en pausa hasta definir reglas de negocio: asistencia, calendario institucional, notificaciones persistentes, matrícula pública por API y membresía automática de grupos. La validación visual, smoke HTTP integral y cierre de aceptación son Fase 4-C y no se iniciaron. Los cambios preexistentes del árbol Git se conservaron; consultar `ARCHIVOS_MODIFICADOS.md` para distinguirlos.
