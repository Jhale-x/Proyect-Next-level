# Fase 4 — Plan de implementación propuesto

**Estado:** aprobado por el usuario el 2026-12-01; cambios autorizados en Fase 4-B, sujetos al alcance y pendientes funcionales indicados.

## Orden de trabajo y aceptación

| Prioridad | Cambio propuesto | Archivos/áreas | Criterios de aceptación | Riesgo/dependencia |
|---|---|---|---|---|
| P0 | Endurecer mensajería por actor/recurso; usar guard correcto; filtrar cursos, salones, búsquedas y participantes; validar destinatario y par curso-salón antes de leer/escribir; mantener admin global y prohibición apoderado | `MessageController`, posible servicio/policy pequeña, `routes/web.php`, pruebas Feature | Casos permitidos por política responden correctamente; alteración de ID y destinatarios ajenos devuelve denegación; rechazo no escribe; alumno usa `Auth::guard('alumno')`; grupos solo dentro de ámbito autorizado | Alto riesgo de cambiar flujos legacy. Inventariar consumidores; decidir semántica de membresía automática de grupos. |
| P0 | Remover alias global auxiliar→docente por decisión por endpoint, permitiendo explícitamente solo capacidades auxiliares aprobadas (en particular ETA y flujos existentes legítimos) | `Role.php`, grupos/controladores/rutas afectados | Alumno/auxiliar/docente reciben acceso esperado por matriz; ETA funciona; operaciones docentes de recurso ajeno fallan | No quitar permisos sin mapear y cubrir todas las rutas compartidas. |
| P1 | Resolver `getMessagesByCurso`, `buscarAlumnos` y nombres/duplicados de rutas tras mapa de consumidores | `routes/web.php`, `MessageController`, Blade/JS | Ninguna ruta activa apunta a método inexistente; nombres consumidos resuelven; JSON de contrato documentado; `route:list` sin targets no resueltos | Eliminar o renombrar puede romper vistas si no se localizan todos los consumidores. |
| P1 | Decidir con seguridad el flujo de API de matrícula; solo si está aprobado, registrar ruta API y aplicar controles al registro público | `bootstrap/app.php`, `routes/api.php`, `MatriculaController`, formulario | Catálogos accesibles; escritura validada, idempotente, transaccional, protegida contra abuso; pruebas negativas y atomicidad en BD aislada | Actualmente API no registrada. Aprobación de exposición pública y reglas DNI/datos requerida. |
| P1 | Preservar y verificar cálculos académicos centrales; corregir diferencias de consumidores si se demuestran | `CourseGradeCalculator`, servicios, `QualificationController`, controladores académicos, vistas Blade | Pendiente NULL, cero explícito, decimales, estados, porcentaje 100 y redondeo siguen coherentes en todos los consumidores; sin nueva fórmula | Reglas ya documentadas: no reinterpretar porcentajes ni nota aprobatoria. |
| P1 | Revisar ciclo de matrícula interna y relación alumno-apoderado, unicidad, transacción y catálogos sin cambiar login | `AlumnosController`, `UsersController`, `MatriculaController`, modelos/migraciones | No hay alumnos o apoderados duplicados; relación correcta; rollback completo en fallo; autorizaciones y errores legibles | Solo probar con MariaDB aislada confirmada. Migraciones requieren revisión separada; no ejecutar contra prod ni 3306. |
| P1 | Definir especificación de asistencia y calendario antes de implementar persistencia | controladores/rutas/modelos/migraciones futuros | Criterios aprobados para estados, fechas, edición, participantes y permisos; luego pruebas por rol | Requiere respuestas funcionales; no inventar reglas. |
| P1 | Definir eventos/destinatarios/estados de notificación | modelos/servicios/rutas/vistas futuras | Cada notificación identifica origen, tipo, fecha, destinatario y estado; destinatario autorizado; persistencia real | Requiere catálogo funcional; no implementar solo badges. |
| P2 | Corregir defectos UI reproducibles y contratos del bundle sin rediseño masivo | vistas, JSX/CSS, `vite.config.js` solo si evidencia lo requiere | Navegación, errores, estados vacíos, formularios, tablas y responsive validados; Blade y React muestran valores coherentes | Requiere Edge u Opera GX y capturas; preservar vistas legacy operativas. |
| P2 | Mejorar respuestas, manejo de errores, documentación operativa y archivos | controladores, config y docs | Errores sin secretos; rutas de descarga/import autorizadas; procedimientos reproducibles | Revisar logs solo evitando exponer PII. |

## Fase 4-C — validación propuesta

Después de implementar los cambios aprobados:

1. Verificar sintaxis PHP, ruta y `git diff --check`.
2. Ejecutar pruebas unitarias y de cálculo actuales, añadiendo casos solo donde la política requiera cobertura (solo durante implementación aprobada).
3. Antes de integración con escrituras: confirmar proceso/puerto, base `next_level_recovery_import`, servicio MariaDB y directorio aislado `storage/app/phase26_integration/mariadb-data` en `127.0.0.1:13307`. No usar 3306 ni directorios `data`, `dataold` o `data_recovery_20261117`; no migrar producción.
4. Probar flujos de curso, asignación, matrícula, ETI/ETA, Excel, asistencia, calendario, mensajería y notificaciones según la disponibilidad/decisiones aprobadas. Verificar que fallos no persistan datos.
5. Ejecutar `npm run build` si cambian recursos frontend; revisar manifest y smoke HTTP si servidor disponible.
6. Usar Edge u Opera GX en escritorio/tablet/móvil, guardar evidencia en `docs/phase-4/evidence/`; no declarar aceptación visual sin capturas.
7. Emitir Fase 4-C, matriz final y cierre con resultados pasados/fallidos/pendientes separados. No declarar completa una prueba no ejecutada ni módulo sin evidencia.

## Archivos que no deben modificarse sin necesidad y aprobación pertinente

- Login, contraseñas, guards y sesiones, salvo defecto reproducible y autorización expresa.
- Reglas académicas de `CourseGradeCalculator` y criterios de evaluación ya documentados.
- `.env`, credenciales, bases originales y copias de recuperación MariaDB.
- Composer/NPM locks/versiones, si no hay incompatibilidad demostrada.
- Vistas Blade existentes por el solo hecho de introducir React; conservar compatibilidad.
- Cambios preexistentes del árbol de trabajo, pruebas, artefactos de recuperación y archivos `storage`.

## Dependencias y riesgos

- Revisión de integridad de esquema y disponibilidad del entorno de integración aislado, sin tocar bases de operación.
- Definición de semántica de membresía de grupos, asistencia, calendario institucional, notificaciones y habilitación de escritura pública de matrícula.
- Retest funcional de rutas/JS Blade existentes antes de modificar contratos.
- Aceptación visual manual asistida en navegador si no está disponible automatización compatible.

## Aprobación solicitada

Revisar los cinco documentos de Fase 4-A. Si apruebas el orden propuesto, la Fase 4-B puede comenzar con los cambios P0 de mensajería y permisos, manteniendo en pausa únicamente las funciones que dependen de las decisiones señaladas. No se necesita aprobar de nuevo la protección de datos ni las restricciones sobre bases.
