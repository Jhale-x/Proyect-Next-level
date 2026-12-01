# Matriz de consistencia visual

Clasificación **estática y provisional**; no se inspeccionaron capturas ni se abrió cada vista en navegador. “Responsive por código” significa que hay media queries o layout fluido, no que la resolución haya pasado aceptación.

| Vista / ruta | Rol | Estado visual | Responsive (código) | Problema identificado / evidencia | Prioridad |
|---|---|---|---|---|---|
| `/admin/dashboard` (React; `?legacy=1` Blade) | Admin | Parcial | React 1250/780/560; Blade 1200/992/768 | React es el referente más consistente; el modo legado conserva shell/paleta de otra generación. | P1 |
| `/admin/activity`, `/admin/activities` | Admin | Parcial | CSS 992/768 | Alias duplica la entrada; Blade/Bootstrap y color funcionales. | P2 |
| `/admin/alumnos/registro` | Admin | Antigua | Bootstrap/utilidades | No comparte el formulario React de `/admin/users`; mantener como flujo distinto hasta aclarar contrato. | P1 |
| `/admin/alumnos/listado` | Admin | Antigua | CSS 768 | Tabla Blade heredada; overflow en ancho móvil por verificar. | P1 |
| `/admin/alumnos/detalle/{id}` | Admin | Parcial | CSS 768 | Mismo lenguaje de ficha/listado, no React. | P2 |
| `/admin/alumnos/editar/{id}` | Admin | Parcial | CSS 768 | Formulario independiente. | P2 |
| `/admin/courses` (React; `?legacy=1` Blade) | Admin | Parcial | React 1100/700 | React tiene cards/filtros/módulos móviles; gradebook usa scroll horizontal contenido. Variante vieja separada. | P1 |
| `/admin/eti` | Admin | Antigua | CSS compartido ETA 768 | Bootstrap azul/verde y estilo de módulo aislado. | P1 |
| `/admin/calendar` | Admin | Parcial | Día fluido; semana min-width 500 y scroll | Azul Bootstrap `#0D6EFD`, múltiples colores por curso y estilos inline. Es referencia de interacción pero se desvía de paleta. | P1 |
| `/admin/messages` | Admin | Parcial | CSS 768 | Hoja casi igual a 3 roles, pero copy separado del shell. | P2 |
| `/admin/organizations` | Admin | Antigua | Grid Bootstrap | Catálogo tradicional, no se identificó patrón común reciente. | P2 |
| `/admin/pagina-institucional` (React; `?legacy=1` Blade) | Admin | Parcial | React 1100/760/480 | Buen panel reciente; tabla 840 px requiere scroll, variante Blade antigua. | P1 |
| `/admin/qualifications` | Admin | Parcial | Bootstrap/partial | Partial compartido, pero shell clásico. | P1 |
| `/admin/salones` | Admin | Pendiente | No evaluable | El controlador referencia `Admin.salones`, archivo no localizado. Potencial error de render. | P0 |
| `/admin/users` (React; `?legacy=1` Blade) | Admin | Parcial | React 1100/700 | Formulario modular reciente; no equivale a `/admin/alumnos/registro`. | P1 |
| `/admin/users/listado` | Admin | Antigua | CSS listado 768 | Tabla/acciones en estilo heredado. | P2 |
| `/admin/users/detalle/{id}` | Admin | Parcial | CSS listado 768 | Ficha Blade separada. | P2 |
| `/admin/users/editar/{id}` | Admin | Parcial | CSS listado 768 | Formulario Blade, distinto a alta React. | P2 |
| `/admin/support` | Admin | Pendiente | Sin CSS de módulo detectado | Apariencia/estados no sustentados por evidencia suficiente. | P2 |
| `/admin/tools` | Admin | Antigua | Sin responsive de módulo detectado | Vista Blade clásica. | P2 |
| `/docente/dashboard` | Docente | Parcial | Bootstrap responsive, layout móvil a 992 | Métricas con verde, ámbar, celeste además de azul; shell común, estética menos editorial. | P1 |
| `/docente/activity`, `/docente/activities` | Docente | Parcial | CSS 992/768 | Alias de la actividad; hoja independiente de admin. | P2 |
| `/docente/courses` | Docente | Antigua | Bootstrap responsive | Cards y navegación/estado de cursos separados del React Admin. | P1 |
| `/docente/eti` | Docente | Antigua | CSS 768 | Bootstrap y bloque verde, distinto a dashboard nuevo. | P1 |
| `/docente/calendar` | Docente | Parcial | Semana con scroll interno | Igual deriva cromática que calendario Admin y plantilla repetida. | P1 |
| `/docente/messages` | Docente | Parcial | CSS 768 | CSS idéntico al de Admin/Auxiliar, duplicado en disco. | P2 |
| `/docente/pagina-institucional` | Docente | Parcial | CSS 992/768 | Vista institucional cuidada, implementación independiente de nueva página pública. | P2 |
| `/docente/qualifications` | Docente | Parcial | Dependiente de Bootstrap/partial | Partial común pero shell heredado. | P1 |
| `/docente/support` | Docente | Pendiente | Sin CSS de módulo visible | No hay evidencia suficiente de sistema de componentes. | P2 |
| `/docente/tools` | Docente | Antigua | Shell común solamente | Vista heredada. | P2 |
| `Docentes/organizations.blade.php` (sin ruta GET hallada) | Docente | Pendiente | No evaluable | Archivo/controlador presentes, ruta no localizada. No contar como módulo activo. | P2 |
| `/auxiliar/dashboard`, `/auxiliar/pagina-institucional` | Auxiliar | Parcial | Layout Blade móvil a 992 | Dos rutas llegan a la misma vista institucional; no existe dashboard visual propio. | P1 |
| `/auxiliar/activity` | Auxiliar | Pendiente | No evaluable | `ActivityController` solicita `Auxiliar.activity`; la vista no aparece en disco. Riesgo de página fallida. | P0 |
| `/auxiliar/eta` | Auxiliar | Antigua | CSS 768 | Formulario Bootstrap verde/azul, separado del lenguaje React. | P1 |
| `/auxiliar/messages` | Auxiliar | Parcial | CSS 768 | Hoja compartida idéntica a Admin/Docente, shell propio. | P2 |
| `/auxiliar/support` | Auxiliar | Pendiente | Sin CSS de módulo visible | Apariencia no evaluable por falta de sistema local claro. | P2 |
| `/auxiliar/tools` | Auxiliar | Antigua | Shell común solamente | Vista heredada. | P2 |
| `/alumno/dashboard` | Alumno | Parcial | Shell móvil a 992; tarjetas fluidas | Tarjetas simples con acento rojo sobre shell heredado. | P1 |
| `/alumno/activity` | Alumno | Parcial | CSS 992/768 | Diseño propio y no igual a tarjeta React. | P2 |
| `/alumno/courses` | Alumno | Parcial | CSS de cursos; no auditado en browser | Cards e interacción AJAX separadas del catálogo React Admin. | P1 |
| `/alumno/eti` | Alumno | Antigua | No se detectó CSS específico enlazado en vista | Apariencia propia/simple, requiere inspección visual. | P2 |
| `/alumno/calendar` | Alumno | Parcial | Semana con scroll interno | Paleta Bootstrap e implementación duplicada. | P1 |
| `/alumno/messages` | Alumno | Parcial | CSS 768 | Hoja específica distinta del grupo idéntico de otros roles. | P2 |
| `/alumno/pagina-institucional` | Alumno | Parcial | CSS 992/768 | CSS propio, no comparte el nuevo componente público React. | P2 |
| `/alumno/qualifications` | Alumno | Parcial | Dependiente de partial y Bootstrap | Ruta existe, enlace lateral comentado; consistencia de navegación que revisar. | P1 |
| `/alumno/support` | Alumno | Pendiente | Sin CSS de módulo visible | Apariencia no evaluable. | P2 |
| `/alumno/tools` | Alumno | Antigua | Shell común solamente | Vista heredada. | P2 |
| `Alumno/course_detail.blade.php` (sin ruta HTML hallada) | Alumno | Pendiente | No evaluable | Existe plantilla, pero `alumno.courses.detalle` sirve JSON. | P2 |
| `/apoderado/activity` | Apoderado | Parcial | CSS actividad de alumno 992/768 | Reutilización no uniforme. | P2 |
| `/apoderado/calendar` | Apoderado | Parcial | Semana con scroll interno | Paleta Bootstrap e implementación paralela. | P1 |
| `/apoderado/courses` | Apoderado | Parcial | CSS de cursos de alumno | Reutiliza vista/estilo alumno, pero no shell ni contexto. | P2 |
| `/apoderado/pagina-institucional` | Apoderado | Parcial | CSS 992/768 de alumno | Reutiliza hoja institucional, revisar en viewport. | P2 |
| `/apoderado/support` | Apoderado | Pendiente | Sin CSS de módulo visible | Apariencia no evaluable. | P2 |
| `/apoderado/tools` | Apoderado | Antigua | Shell común solamente | Vista heredada. | P2 |
| `/web` | Público | Parcial | CSS múltiples 1200/1024/900/650 | Imagen y gradiente promocional difieren del panel interno. | P2 |
| `/auth/intranet` | Público | Parcial | CSS 1200/768 | Portal y paneles con estructura propia. | P2 |
| `/propuesta-educativa` | Público | Parcial | CSS 992 y menores | `--next-blue` está nombrado como azul pero vale rojo; semántica de token inconsistente. | P2 |
| `/pagina_institucional` (React/legacy) | Público | Parcial | React 720/440 | React usa tokens institucionales; alternativa Blade paralela. | P1 |
| `/matricula` | Público | Antigua | CSS 992 | Formulario público con estética separada. | P1 |
| `/matricula/formulario` | Público | Parcial | CSS mobile-first 640/768/1024 | Wizard largo y de CSS independiente; necesita prueba táctil/overflow. | P1 |
| `/auth/login-academia` | Público | Parcial | CSS 1024 | Login Blade/Plus Jakarta Sans separado del React login. | P1 |
| `/auth/login-colegio`, `/auth/login-familia` | Público | Parcial | CSS 1024 | Dos rutas, una plantilla compartida; diferencia de contexto visual no visible. | P1 |
| `/auth/login-user` | Público | Parcial | React 1200/850/520/360 | Paleta/campus del sistema reciente, pero hermano visual de logins Blade no está unificado. | P1 |
| `/react-test` | Diagnóstico | Pendiente | No evaluable | Ruta auxiliar no producto. | P2 |

## Totales por criterio estático

En **66 rutas de página/diagnóstico** enumeradas (55 protegidas, 10 públicas y `/react-test`), el inventario provisional resulta: **0 aprobadas, 43 parciales, 15 antiguas y 8 pendientes**. Se cuentan alias de URL como filas independientes; las vistas huérfanas de docente/alumno/apoderado no se suman a estas rutas. El estado puede cambiar tras abrir las pantallas y validar datos reales en navegador.
