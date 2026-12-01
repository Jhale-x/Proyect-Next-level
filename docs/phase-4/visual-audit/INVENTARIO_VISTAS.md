# Inventario de vistas — auditoría de identidad visual

**Método:** revisión estática de `routes/web.php`, `php artisan route:list`, controladores que devuelven vistas, Blade, entradas React y CSS. No hubo navegación visual en navegador. Responsive describe reglas que existen en el código; no acredita resultados a 1920×1080, 768×1024 ni 390×844.

## Convenciones

- **Parcial (React nuevo):** paleta, componentes y breakpoints siguen la dirección institucional; sin inspección de render no se concede aprobación.
- **Parcial (Blade):** algunos elementos institucionales existen, pero la plantilla usa patrones/paletas compartidos antiguos o presenta diferencias conocidas.
- **Antigua (código):** pantalla construida con shell Bootstrap/Blade heredado, no con el conjunto visual reciente.
- **Pendiente:** archivo sin ruta activa, destino no encontrado o cobertura insuficiente.
- `legacy=1` selecciona la versión Blade en algunas rutas administrativas que por defecto sirven React.

## Administrador — 21 rutas de página (20 plantillas distintas por alias de Actividad)

| Módulo / ruta | Vista y tecnología | Layout / piezas | Estado estático y observaciones |
|---|---|---|---|
| Dashboard `/admin/dashboard` | `Admin/dashboard-react.blade.php` + `pages/admin/dashboard.jsx`; alternativa `Admin/dashboard.blade.php` | React: `MainLayout`, `Sidebar`, `Topbar`, tarjetas/gráficos. Blade: `layouts.Adminlanding` | Parcial (React nuevo); alternativa antigua. Hero fotográfico, estadísticas y tarjetas; breakpoints 1250/780/560. |
| Actividades `/admin/activity`, `/admin/activities` | `Admin/activity.blade.php` | `layouts.Adminlanding`, `public/css/admin/activity.css` | Parcial/antigua: tarjetas y cronograma Blade con responsive 992/768; ambos GET llegan al mismo controlador. |
| Alumnos — registro `/admin/alumnos/registro` | `Admin/users.blade.php` | `layouts.Adminlanding`, formulario Blade/Bootstrap | Antigua; distinta del formulario React de personal/alumnos en `/admin/users`. |
| Alumnos — listado `/admin/alumnos/listado` | `Admin/ListadoAlumno.blade.php` | `layouts.Adminlanding`, `admin/listados.css` | Antigua/parcial; tabla/filtros heredados, breakpoint 768; verificar scroll horizontal real. |
| Alumnos — detalle `/admin/alumnos/detalle/{id}` | `Admin/AlumnoDetalle.blade.php` | `layouts.Adminlanding`, `admin/listados.css` | Antigua/parcial; diseño de ficha Blade. |
| Alumnos — edición `/admin/alumnos/editar/{id}` | `Admin/AlumnoEditar.blade.php` | `layouts.Adminlanding`, `admin/listados.css` | Antigua/parcial; formulario en shell heredado. |
| Cursos / catálogos `/admin/courses` | React `Admin/courses-react.blade.php` + `pages/admin/courses.jsx`; alternativa `Admin/courses.blade.php` | React: shell administrativo común, filtros, tarjetas, modales y tabla de notas; Blade: shell Bootstrap | Parcial (React nuevo); alternativa antigua. CSS responde a 1100/700; en móvil apila cursos, filtros y acciones, conserva tabla de notas con ancho mínimo y necesita comprobar desplazamiento. |
| ETI/ETA `/admin/eti` | `Admin/eti.blade.php` | `layouts.Adminlanding`, `auxiliar/eta.css` | Antigua/parcial; Bootstrap y acentos verdes/azules independientes de la paleta oficial. |
| Calendario `/admin/calendar` | `Admin/calendar.blade.php` | `layouts.Adminlanding`, estilos principalmente inline | Parcial; semana/día, controles Bootstrap azules y scroll horizontal intencional en semana. No es una implementación compartida. |
| Mensajería `/admin/messages` | `Admin/messages.blade.php` | `layouts.Adminlanding`, `admin/messages.css` | Parcial/antigua; CSS cercano al de otros roles, pero shell y densidad propios. Breakpoint 768. |
| Organizaciones `/admin/organizations` | `Admin/organizations.blade.php` | `layouts.Adminlanding`, Bootstrap | Antigua; filtros y tarjetas/tablas tradicionales. |
| Página institucional `/admin/pagina-institucional` | React `Admin/pagina-institucional-react.blade.php` + `pages/admin/institucional.jsx`; alternativa `Admin/pagina_institucional.blade.php` | React: `MainLayout`, hero, paneles, historial y modal; alternativa Blade/Bootstrap | Parcial (React nuevo); alternativa antigua. Responsive 1100/760/480; historial fija tabla de al menos 840 px, requiere confirmar que el scroll queda contenido. |
| Calificaciones `/admin/qualifications` | `Admin/qualifications.blade.php` + `partials/qualifications_dynamic.blade.php` | `layouts.Adminlanding`, partial compartido entre admin/docente/alumno | Parcial/antigua; reutiliza contenido, pero el shell no es el React reciente. Breakpoint depende del partial y Bootstrap. |
| Salones `/admin/salones` | Controlador pide `Admin.salones`, pero el archivo no se localizó | Se esperaba `layouts.Adminlanding` | Pendiente / posible ruta rota: no existe `resources/views/Admin/salones.blade.php` en el árbol. Requiere confirmación funcional, no se corrigió. |
| Usuarios `/admin/users` | React `Admin/users-react.blade.php` + `pages/admin/users.jsx`; alternativa `Admin/users.blade.php` | `MainLayout`, hero, tabs y formularios en paneles | Parcial (React nuevo); alternativa antigua. Responsive 1100/700 y columnas pasan a una en móvil. |
| Personal — listado `/admin/users/listado` | `Admin/ListadoPersonal.blade.php` | `layouts.Adminlanding`, `admin/listados.css` | Antigua/parcial; comparte patrón de listado con alumnos. |
| Personal — detalle `/admin/users/detalle/{id}` | `Admin/PersonalDetalle.blade.php` | `layouts.Adminlanding`, `admin/listados.css` | Antigua/parcial. |
| Personal — edición `/admin/users/editar/{id}` | `Admin/PersonalEditar.blade.php` | `layouts.Adminlanding`, `admin/listados.css` | Antigua/parcial; formulario del personal separado del React de alta. |
| Soporte `/admin/support` | `Admin/suport.blade.php` | `layouts.Adminlanding` | Pendiente de apariencia; página Blade sin sistema de componentes común visible. |
| Herramientas `/admin/tools` | `Admin/tools.blade.php` | `layouts.Adminlanding` | Antigua/parcial; utilidades en vista heredada. |

## Docente — 11 rutas de página (10 plantillas; alias de Actividad)

| Módulo / ruta | Vista y tecnología | Layout / piezas | Estado / observaciones |
|---|---|---|---|
| Dashboard `/docente/dashboard` | `Docentes/dashboard.blade.php` | `layouts.Docentelanding`, Bootstrap y `landing.css` | Parcial/antigua; cuatro tarjetas de métricas, actividad reciente, colores Bootstrap. La expresión Carbon fue corregida en el smoke previo. |
| Actividad `/docente/activity`, `/docente/activities` | `Docentes/activity.blade.php` | Shell docente, `docente/activityDocente.css` | Parcial/antigua; dos URL sirven el mismo flujo; responsive 992/768. |
| Cursos y salones `/docente/courses` | `Docentes/courses.blade.php` | `layouts.Docentelanding`, CSS heredado compartido de cursos | Antigua/parcial; interacción de lista/detalle propia de esta vista. |
| ETI `/docente/eti` | `Docentes/eti.blade.php` | `layouts.Docentelanding`, `docente/eta.css` | Antigua/parcial; patrón Bootstrap, acento verde y selectores azules/rojos. |
| Calendario `/docente/calendar` | `Docentes/calendar.blade.php` | `layouts.Docentelanding`, estilo inline | Parcial; copia funcional paralela a calendario de otros roles, colores Bootstrap azules. |
| Mensajería `/docente/messages` | `Docentes/messages.blade.php` | `layouts.Docentelanding`, `docente/messages.css` | Parcial/antigua; hoja casi idéntica a Admin/Auxiliar, pero duplicada. |
| Página institucional `/docente/pagina-institucional` | `Docentes/pagina_institucional.blade.php` | `layouts.Docentelanding`, `docente/PaginaInstitucional.css` | Parcial; más cuidada que vistas de catálogo, diseño autónomo y hoja propia. |
| Calificaciones `/docente/qualifications` | `Docentes/qualifications.blade.php` + partial compartido | `layouts.Docentelanding` | Parcial/antigua. |
| Soporte `/docente/support` | `Docentes/suport.blade.php` | `layouts.Docentelanding` | Pendiente de apariencia; no se observó CSS de módulo dedicado. |
| Herramientas `/docente/tools` | `Docentes/tools.blade.php` | `layouts.Docentelanding` | Antigua/parcial. |

`Docentes/organizations.blade.php` existe y `OrganizationController` sabe devolverla, pero no se localizó una ruta GET activa `/docente/organizations`; se registra como vista huérfana, no como pantalla disponible confirmada.

## Auxiliar — 7 rutas

| Módulo / ruta | Vista y tecnología | Layout / piezas | Estado / observaciones |
|---|---|---|---|
| Inicio/dashboard `/auxiliar/dashboard` y página institucional `/auxiliar/pagina-institucional` | `auxiliar/Pagina_institucional.blade.php` | `layouts.Auxiliarlanding`, CSS de página auxiliar | Parcial; ambas rutas resuelven al mismo método/vista, no hay dashboard independiente. |
| Actividad `/auxiliar/activity` | `ActivityController@index` selecciona `Auxiliar.activity` | Se esperaba `layouts.Auxiliarlanding` | Pendiente / hallazgo de inventario: no existe `resources/views/Auxiliar/activity.blade.php` entre las vistas del proyecto. La ruta podría fallar al renderizar; requiere comprobación funcional separada. |
| ETA `/auxiliar/eta` | `auxiliar/eta.blade.php` | `layouts.Auxiliarlanding`, `auxiliar/eta.css` | Antigua/parcial; formulario Bootstrap, encabezado verde, tabs y filtros por nivel. Breakpoint 768. |
| Mensajería `/auxiliar/messages` | `auxiliar/messages.blade.php` | `layouts.Auxiliarlanding`, `auxiliar/messages.css` | Parcial/antigua; hoja compartida en contenido con otros roles. |
| Soporte `/auxiliar/support` | `auxiliar/suport.blade.php` | `layouts.Auxiliarlanding` | Pendiente de apariencia. |
| Herramientas `/auxiliar/tools` | `auxiliar/tools.blade.php` | `layouts.Auxiliarlanding` | Antigua/parcial. |

`resources/views/auxiliar/web.php` contiene texto con definiciones tipo rutas y es una copia residual, no una vista servida por Laravel ni una fuente activa de rutas.

## Alumno — 10 rutas de página

| Módulo / ruta | Vista y tecnología | Layout / piezas | Estado / observaciones |
|---|---|---|---|
| Dashboard `/alumno/dashboard` | `Alumno/dashboard.blade.php` | `layouts.Alumnoslanding` | Parcial/antigua; cards compactas con hover y estilo rojo en CSS inline. El smoke previo corrigió datos/ruta que faltaban. |
| Actividad `/alumno/activity` | `Alumno/activity.blade.php` | `layouts.Alumnoslanding`, `alumno/activityAlumno.css` | Parcial; variante propia de actividad y breakpoints 992/768. |
| Cursos `/alumno/courses` | `Alumno/courses.blade.php` | `layouts.Alumnoslanding`, `alumno/cursos.css`, JavaScript de detalle | Parcial/antigua; tarjetas interactivas. |
| ETI `/alumno/eti` | `Alumno/eti.blade.php` | `layouts.Alumnoslanding` | Antigua/parcial; estilo diferenciado. |
| Calendario `/alumno/calendar` | `Alumno/calendar.blade.php` | `layouts.Alumnoslanding`, estilo inline | Parcial; calendario duplicado con variantes Bootstrap. |
| Mensajería `/alumno/messages` | `Alumno/messages.blade.php` | `layouts.Alumnoslanding`, `alumno/messages.css` | Parcial; su hoja difiere de la copia administrativa/docente/auxiliar. |
| Página institucional `/alumno/pagina-institucional` | `Alumno/pagina_institucional.blade.php` | `layouts.Alumnoslanding`, `alumno/PaginaInstitucional.css` | Parcial; pantalla informativa con estilo propio. |
| Calificaciones `/alumno/qualifications` | `Alumno/qualifications.blade.php` + partial compartido | `layouts.Alumnoslanding` | Parcial; el enlace lateral está comentado, aunque la ruta GET existe. |
| Soporte `/alumno/support` | `Alumno/suport.blade.php` | `layouts.Alumnoslanding` | Pendiente de apariencia. |
| Herramientas `/alumno/tools` | `Alumno/tools.blade.php` | `layouts.Alumnoslanding` | Antigua/parcial. |

`Alumno/course_detail.blade.php` existe, pero la ruta activa `alumno.courses.detalle` devuelve JSON; no se localizó una ruta GET que renderice esta plantilla. No se cuenta como pantalla activa confirmada.

## Apoderado — 6 rutas de página

Todas usan `layouts.Apoderadolanding` y vistas Blade; no hay mensajería habilitada ni dashboard propio en las rutas GET revisadas.

| Módulo / ruta | Vista | Estado / observaciones |
|---|---|---|
| Actividad `/apoderado/activity` | `Apoderado/activity.blade.php`, reutiliza CSS de actividad de alumno | Parcial/antigua. |
| Calendario `/apoderado/calendar` | `Apoderado/calendar.blade.php` | Parcial; variante copiada. |
| Cursos `/apoderado/courses` | `Apoderado/courses.blade.php`, CSS de cursos de alumno | Parcial/antigua. |
| Página institucional `/apoderado/pagina-institucional` | `Apoderado/pagina_institucional.blade.php` | Parcial; CSS institucional compartido con alumno. |
| Soporte `/apoderado/support` | `Apoderado/suport.blade.php` | Pendiente de apariencia. |
| Herramientas `/apoderado/tools` | `Apoderado/tools.blade.php` | Antigua/parcial. |

`Apoderado/eti.blade.php` y `Apoderado/qualifications.blade.php` existen, pero no se encontró una ruta GET activa que las sirva.

## Público y autenticación — 10 rutas de página (+ una ruta de diagnóstico)

| Ruta | Vista / tecnología | Estado estático / observaciones |
|---|---|---|
| `/web` | `web_principal.blade.php`, Blade/CSS propio | Parcial; landing promocional con fotografías, gradientes y carrusel; CSS responsive a varios anchos. |
| `/auth/intranet` | `intranet.blade.php`, Blade + `intranet.css` | Parcial; portal de acceso visualmente separado, panel oscuro/azul y opciones de login. |
| `/propuesta-educativa` | `propuesta.blade.php`, Blade/CSS propio | Parcial; institucional/promocional, comparte CSS de sitio público. |
| `/pagina_institucional` | `pagina_institucional-react.blade.php` por defecto; alternativa Blade `pagina_institucional.blade.php?legacy=1` | Parcial (React nuevo); mismo sistema tipográfico/paleta del diseño público institucional. |
| `/matricula` | `matricula.blade.php`, Blade/CSS web | Parcial/antigua; formulario público visualmente independiente. |
| `/matricula/formulario` | `matricula_formulario.blade.php`, Blade/CSS wizard | Parcial; CSS extenso con breakpoints mobile-first, apariencia distinta a intranet. |
| `/auth/login-academia` | `Auth/login_academia.blade.php` | Parcial; login Blade independiente, Plus Jakarta Sans y paleta propia. |
| `/auth/login-colegio`, `/auth/login-familia` | ambos muestran `Auth/login_colegio.blade.php` | Una plantilla para dos rutas; “familia” no tiene un diseño independiente verificable. |
| `/auth/login-user` | `Auth/react-login.blade.php` + React login | Parcial (React nuevo); paleta oficial, fondo de campus, panel diagonal; responsive en 1200/850/520/360. |

`/` redirige al portal. `/react-test` sirve `react-test.blade.php` y se clasifica como utilidad de diagnóstico, no producto. `Auth/login_user.blade.php` existe, pero el controlador revisado devuelve React; no es el target por defecto.

## Conteo y cobertura

- **55 rutas de página protegidas** en los cinco roles inventariados (21 administrador, 11 docente, 7 auxiliar, 10 alumno, 6 apoderado). Algunas son alias de un mismo template; se listan arriba.
- **10 rutas públicas de página** (algunas comparten template) y una utilidad `/react-test`.
- Los endpoints JSON/POST/PUT/DELETE y las rutas de detalle de calificaciones no se cuentan como páginas visuales.
- Hay **variantes `legacy=1`** en Dashboard, Cursos, registro de Usuarios y página institucional administrativa, y en institucional pública. La fila identifica cada una.
- La inspección fue estática. No se probó contenido real, overflow, contraste renderizado ni fidelidad de fuentes cargadas en navegador.
