# Análisis de identidad visual y consistencia

## Resumen

El estilo objetivo que ya se reconoce en las pantallas recientes es **institucional contemporáneo**: azul marino profundo, rojo vino como acento, base gris azulada clara, superficies limpias, tarjetas redondeadas con sombras suaves, fotografía del campus, titulares editoriales serif y texto operativo sans serif. Es una mezcla de carácter académico y panel administrativo moderno, sobrio, con llamadas a acción puntuales en rojo.

La identidad está codificada, pero no es todavía transversal. Las cuatro pantallas administrativas React recientes (dashboard, cursos, usuarios y gestión institucional) comparten el shell `MainLayout` y paleta coherente. La mayoría de los módulos de docente, auxiliar, alumno y apoderado siguen en Blade/Bootstrap, con layouts repetidos, colores funcionales de Bootstrap, CSS por rol y distinta densidad. En estos no se puede inferir consistencia visual plena a partir de usar azul y rojo.

**No hubo validación visual en navegador** en esta auditoría. Toda clasificación es provisional y estática. No hay vistas aprobadas con evidencia visual en esta ejecución.

## Referencias existentes

### React administrativo reciente

- `resources/js/react/layouts/layout.css` define `--nl-blue: #0F2749`, `--nl-red: #B01030`, tinta azul, fondo `#f3f6fa`, bordes gris claro y familia Inter/Segoe UI. La barra lateral es un degradado azul oscuro; estado activo y acentos usan rojo; la barra superior es blanca translúcida.
- `MainLayout.jsx`, `Sidebar.jsx` y `Topbar.jsx` unifican el marco en Dashboard, Cursos, Usuarios y Página institucional administrativa. El sidebar incluye marca, navegación activa, submenús y motivo institucional; Topbar reúne búsqueda, acceso a comunicaciones, avatar y cierre de sesión.
- `dashboard.css`, `courses.css`, `users.css` e `institucional.css` usan tarjetas y paneles blancos con radios de 8–14 px, bordes sutiles y sombras discretas. Los hero incorporan fotografía de campus y franja geométrica roja. Los encabezados usan Georgia/Times; los controles usan Inter, Segoe UI o Arial.
- El fondo general es gris azulado claro y gran parte del contenido son superficies blancas. Es más equilibrado que un lienzo completamente blanco, aunque persiste una proporción alta de paneles blancos frente a superficies tintadas.
- Hay tonos cercanos pero no idénticos al token de marca (por ejemplo, `#C8092F`, `#C20E31`, `#E50934`, `#ED092D`). Son variaciones de rojo para hover/gradientes/estados; convendría gobernarlas con tokens para conservar jerarquía y evitar deriva.

Estas pantallas son la mejor referencia de lenguaje visual ya implementado, no evidencia de que toda interfaz esté aprobada. No se las marca “Aprobadas” sin render real.

### Calendario señalado como referencia reciente

Las vistas `Admin/calendar`, `Docentes/calendar`, `Alumno/calendar` y `Apoderado/calendar` presentan una agenda de día/semana: barra de siete días, controles de fecha, cuadrícula por hora, chips de evento y colores por curso. La interacción es clara y el código usa contenedores con radios, hover y scroll interno.

Sin embargo, no coincide plenamente con la identidad oficial:

- El azul primario es `#0D6EFD` de Bootstrap, no el azul institucional `#0F2749`; botones activos y selección heredan ese azul.
- Los eventos agregan verde, cian, ámbar, naranja, violeta y rosa por curso. Esto puede tener una razón funcional, pero debe considerarse una excepción de semántica de calendario, no un patrón cromático global.
- La jerarquía tipográfica, el espaciado compacto y los controles Bootstrap son distintos al hero editorial y a las tarjetas amplias del dashboard/cursos React.
- El estilo se escribe inline en Blade; hay cuatro vistas paralelas con markup casi repetido y pequeñas diferencias. La hoja `public/css/alumno/calendar.css` existe, pero no la importa el Blade de calendario, por lo que no es el sistema activo de esa pantalla.
- En semana se fija un ancho mínimo de 500 px dentro de un contenedor con `overflow-x:auto`; en móvil habrá desplazamiento horizontal interno intencional. No se evaluó si se descubre/usa bien con tacto ni si el día de siete columnas conserva legibilidad.

Por eso, el calendario es una referencia útil de interacción y densidad de agenda, pero no debe interpretarse como la fuente completa de tokens cromáticos sin resolver su diferencia con la paleta oficial.

## Sistemas visuales observados

| Sistema | Dónde aparece | Rasgos | Diferencia respecto al lenguaje nuevo |
|---|---|---|---|
| React Admin | Dashboard, Cursos, Usuarios, gestión institucional | Sidebar navy, topbar clara, fondo gris azulado, hero fotográfico, tarjetas y formularios propios | Cobertura concentrada en admin; componentes nuevos no son usados por los shells Blade. |
| Blade/Bootstrap autenticado | Vistas admin antiguas y roles | Layouts separados, utilidades Bootstrap, tarjetas white, topbar/sidebar compartidos en `landing.css` | Fondo `body` azul-violeta-rojo y panel principal blanco translúcido; color de Bootstrap `#0D6EFD/#198754/#FFC107/#17A2B8` domina varias páginas. |
| Institucional y landing público Blade | Web, propuesta, matrícula, intranet | Fotografías, gradientes y secciones promocionales | No comparte shell con el panel administrativo; paleta/tipografía y botones difieren. `propuesta.css` incluso define `--next-blue` con valor rojo `#B01030`, señal de deuda de nomenclatura. |
| Login React / login Blade | Login de usuario versus academia/colegio/familia | React usa navy, rojo, campus y panel diagonal; Blade carga Plus Jakarta Sans y estilos independientes | Las rutas de autenticación se ven como productos visuales distintos; no hubo render ni se propone alterar el flujo de login. |

Tailwind CSS 4 está instalado y el plugin está conectado en Vite; `resources/css/app.css` importa Tailwind. Aun así, las pantallas React revisadas se construyen mayormente con CSS específico de clase. El resto combina Bootstrap 5 servido por CDN desde los layouts, CSS propio de `public/css` y utilidades Blade. No se encontró una única capa efectiva de tokens/componentes que cubra los cinco roles.

## Componentes y duplicación

- **Navegación React:** `MainLayout`, `Sidebar` y `Topbar` son reutilizables dentro del grupo administrativo nuevo. No están conectados a los layouts Blade de los otros roles; no deben reutilizarse a ciegas porque los menús y rutas son distintos.
- **Shell Blade:** `Adminlanding`, `Docentelanding`, `Auxiliarlanding`, `Alumnoslanding` y `Apoderadolanding` repiten encabezado móvil, sidebar, topbar y perfil. Cargan `landing.css`, pero incluyen variaciones y navegación por rol. El HTML duplicado es fuente de deriva.
- **Calificaciones:** `partials/qualifications_dynamic.blade.php` ya consolida la interfaz dinámica para admin/docente/alumno; los wrappers Blade solo cambian URL base. Buen punto de reutilización existente.
- **Mensajería:** las hojas Admin/Docente/Auxiliar tienen hash idéntico; la de Alumno difiere. Las vistas/messages.js están duplicadas por rol con contratos y permisos distintos. Unificar los estilos comunes parece viable, pero primero se debe preservar identidad de actor y contexto por ruta.
- **Calendario:** cuatro vistas son copias del mismo patrón de agenda, con CSS inline. Es la duplicación más visible por markup y paleta.
- **Actividad:** admin/docente/alumno/auxiliar/apoderado comparten intención y estructura de actividad pero tienen hojas distintas o reutilizadas de forma desigual.
- **Formularios/listados:** el listado de alumnos y personal comparte `admin/listados.css`; matrícula administrativa de `Admin.users` y la pantalla React de `admin/users` ofrecen sistemas separados.

## Responsive inferido del código

- El shell React mueve el sidebar fuera de pantalla hasta 850 px, muestra menú/overlay y compacta la topbar; bajo 540 px oculta notificación y divisor. Es el soporte más explícito del diseño nuevo para 768×1024 y 390×844.
- Dashboard React cambia columnas a 1250/780/560 px. Cursos React cambia grid y filtros a 1100/700 px; la hoja de calificaciones ya tiene wrapper `overflow:auto` y primera columna sticky.
- Institucional React cambia a una columna bajo 760 px, pero su tabla tiene ancho mínimo 840 px y depende de un wrapper horizontal. Formularios React pasan a una columna a 700 px.
- Shell Blade desplaza sidebar a menos de 992 px y añade cabecera móvil. Varias hojas por módulo tienen solo cortes a 768 o 992 px. Esto no garantiza que los controles se reordenen, que las tablas sean navegables o que el ancho no quede atrapado por CSS.
- La matriculación larga y los sitios públicos tienen CSS mobile-first o breakpoints propios (640/768/992/1024), con reglas diferentes a paneles autenticados.
- No hay evidencia de viewport, interacción táctil, zoom, desbordamiento, lector de pantalla ni carga real de fuentes. Todas las tres resoluciones solicitadas quedan como **pendientes de comprobación**.

## Dictamen de estilo de las páginas ya modificadas

El conjunto React administrativo reciente tiene un aspecto sobrio y editorial: azul marino como estructura, rojo vino como llamada a acción, gris frío como fondo, módulos blancos redondeados, imágenes del campus y tipografía serif en títulos con sans serif en datos. La gestión institucional pública React sigue la misma identidad, con una cabecera pública propia.

Los dashboards de docente/alumno y los módulos de cursos/calificaciones/mensajería/calendario que siguen en Blade usan una estética más tradicional: Bootstrap, barra lateral oscura, contenido claro/translúcido, cards más densas y botones de varios azules/estados. El alumno y auxiliar conservan variaciones de su layout; el auxiliar reutiliza como inicio la página institucional, no un dashboard autónomo. Por código, se ven como partes de una misma aplicación pero no como un sistema visual único.

La recomendación es conservar el lenguaje React reciente como referencia para estructura y componentes nuevos, y tratar el calendario aprobado como referencia de interacción. Antes de adaptar sus colores, hay que resolver expresamente la diferencia entre el azul Bootstrap del calendario y el azul institucional aprobado.
