# Módulo académico

Este directorio documenta Cursos, calificaciones, asignaciones docentes y auxiliares, ETI/ETA y el flujo de Excel. Laravel es la autoridad para autenticación, autorización, validación, persistencia y cálculo de promedios. React y Blade presentan los datos y consumen los endpoints existentes.

## Arquitectura

- `CourseController` atiende Cursos, asignaciones, detalle de salón y guardado de calificaciones.
- `ActivityController` registra/asigna actividades y edita porcentajes.
- `CourseGradeCalculator` es la única fuente del promedio oficial.
- `EtaGradebookService` prepara y valida ETI/ETA, guarda notas individuales o por lotes y calcula resultados.
- `GradebookImportService` valida libros completos y solo persiste si no hay errores.
- `SalonController` importa y exporta libretas; `SalonExport` recibe el promedio ya calculado por Laravel.
- React de administración usa `MainLayout`, `Sidebar` y `Topbar`; la vista Blade original permanece accesible con `?legacy=1` en Cursos.

## Reglas y estados

- Una nota pendiente es `NULL` o no tiene fila; la nota explícita `0` sí cuenta como calificación.
- Los porcentajes de `curso_actividades` tienen prioridad. Si son `NULL`, se usa `actividades.porcentaje`, como prevé la migración de normalización. Si ambos faltan o no forman un total entero válido de 100, el promedio se bloquea.
- La actividad llamada `promedio` es un marcador calculado y se excluye de actividades calificables, incluso en ETI/ETA.
- Estados posibles: `PORCENTAJES_INVALIDOS`, `SIN_CALIFICACIONES`, `PROVISIONAL` y `DEFINITIVO`.
- El promedio provisional normaliza sobre el peso que ya tiene nota. El definitivo usa el total 100. El cálculo usa centésimas y redondea HALF-UP a dos decimales.
- La redistribución de porcentajes usa Largest Remainder; los empates se resuelven por ID ascendente y la suma final es 100.

## Asignaciones, notas y Excel

- `docente_salon` relaciona docente/auxiliar, salón y curso. REPLACE elimina y vuelve a crear solo las filas del par seleccionado usuario+curso. No altera `curso_salon` ni `users.id_curso`.
- Las notas deben estar entre 0 y 20 y corresponden a alumno, actividad, curso, salón y asignación autorizados. Los lotes ETI/ETA validan el conjunto completo antes de escribir y guardan dentro de una transacción.
- Excel identifica alumnos y actividades por nombre normalizado; las coincidencias inexistentes o ambiguas invalidan el libro. Los errores informan hoja, fila y columna. Celda vacía elimina solo esa nota; columna ausente no cambia la nota asociada.
- La exportación calcula el promedio con `CourseGradeCalculator`, no con una fórmula de hoja alternativa.

Para rutas, tablas, permisos, migraciones y limitaciones, consulta [architecture.md](architecture.md). Para pruebas y operación, consulta [operations.md](operations.md).

## Estado de validación

La validación documentada corresponde al esquema restaurado en MariaDB 10.11.16 de pruebas, en `127.0.0.1:13307`, base `next_level_recovery_import`. No representa una validación de producción ni un despliegue real.
