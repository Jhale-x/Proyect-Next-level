# Arquitectura y contratos académicos

## Flujo de datos

1. React o Blade solicita cursos, salones, actividades, alumnos y notas mediante rutas Laravel.
2. Los controladores verifican rol, asignaciones y pertenencia al contexto académico.
3. Los servicios académicos validan relaciones y entradas antes de persistir.
4. `CourseGradeCalculator` calcula el resultado oficial y devuelve promedio, estado, total de porcentajes y conteos.
5. Los consumidores solo presentan el resultado recibido. La exportación Excel usa el mismo valor calculado en servidor.

## Tablas y relaciones relevantes

| Tabla | Clave y relación relevante |
| --- | --- |
| `cursos` | PK `id_curso`; materia del curso. |
| `actividades` | PK `id_actividad`; nombre y porcentaje base. |
| `curso_actividades` | PK `id_curso_actividad`; FK a curso y actividad; fecha/hora y porcentaje de curso nullable; índice único curso+actividad. |
| `salones` | PK `id_salon`; relacionado con nivel y, según el tipo, grado, sección o facultad. |
| `curso_salon` | Relaciona curso y salón disponibles. |
| `docente_salon` | Relaciona usuario, curso y salón asignados. |
| `alumnos` | PK `id_alumno`; FK a salón y apoderado opcional. |
| `notas` | PK `id_nota`; FK a alumno y actividad de curso; decimal 5,2; única por alumno+actividad. |
| `users` | PK `id_usuario`; contiene el rol y un campo heredado `id_curso` que no gobierna asignaciones. |

Las migraciones existentes establecen el fallback del porcentaje de curso desde `actividades.porcentaje` para filas heredadas. En la restauración de pruebas, las tablas académicas inspeccionadas concuerdan con esas relaciones y restricciones. Las 21 migraciones aparecen registradas en la base restaurada; no se ejecutó ninguna migración durante esta validación.

## Rutas académicas

| Operación | Rutas principales | Roles de ruta |
| --- | --- | --- |
| Cursos y asignación | `GET/POST /admin/courses`, `POST /admin/courses/asignar-salones` | Administrador |
| Detalle y notas | `GET /admin/salones/{id}/detalle`, `POST /admin/salones/{id}/guardar-notas` | Administrador |
| Detalle y notas docentes | `GET/POST /docente/salones/{id}/...` | Docente; el middleware existente también admite auxiliar en el grupo docente |
| Actividades y porcentajes | `POST /admin/activities/store`, `/asignar`; `PUT /admin/activities/{id}/fecha`; equivalentes docentes | Administrador/docente según grupo |
| Libreta Excel | `POST /{admin|docente}/salones/{id}/import`, `GET /{admin|docente}/salones/{id}/export/{idCurso}` | Administrador/docente; el controlador comprueba la asignación para no administradores |
| ETI | `/admin/eti/*`, `/docente/eti/*` | Administrador/docente |
| ETA | `/auxiliar/eta/*` | Auxiliar |
| Vista de cursos | `GET /alumno/courses`, `/apoderado/courses` y detalle por curso | Guards `alumno` y `apoderado` |

Los endpoints individuales `guardar-promedio` continúan disponibles. Los endpoints `guardar-multiples-promedios` reciben `{ "notas": [...] }`; cada entrada contiene `alumno_id`, `curso_actividad_id` y `nota` nullable. La respuesta entrega `promedios` calculados por Laravel. Los guardados de libreta reciben `id_curso` y `notas[]` con `id_alumno`, `id_curso_actividad` y `nota` nullable.

## Autorización

- El grupo `admin` exige guard web y rol `administrador`.
- El grupo `docente` exige guard web y rol `docente`; `Role` permite también `auxiliar` para ese grupo.
- El grupo `auxiliar` exige rol `auxiliar`.
- Las rutas de alumnos y apoderados usan guards separados.
- Para editar notas, además del middleware se verifica la asignación usuario+curso+salón. Alumnos y apoderados consultan sus resultados y no pueden escribirlos.
- La asignación de salones acepta docentes y auxiliares como destino; rechaza otros roles.

## Consumidores y compatibilidad

- El dashboard React y el módulo Cursos React usan el layout administrativo compartido. Cursos conserva la vista Blade disponible con `?legacy=1`.
- Vistas ETI/ETA Blade, Cursos Blade, Curso React, estudiantes y apoderados muestran los promedios enviados por Laravel.
- `QualificationController`, dashboard y Excel usan `CourseGradeCalculator`; JavaScript no recalcula promedios oficiales.
- La navegación sigue usando las rutas Laravel existentes; no se añadió un segundo sistema de autenticación ni rutas duplicadas.
