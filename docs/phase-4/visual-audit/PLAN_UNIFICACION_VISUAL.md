# Plan propuesto de unificación visual (sin implementar)

Este plan conserva la identidad y componentes que ya existen. Es una secuencia de trabajo propuesta para revisión; **no se modificó código** durante la auditoría.

## Principio de referencia

Usar el shell React administrativo actual como referencia de estructura, espaciado, tipografía y superficie para componentes de panel; usar Calendario como referencia de interacción de agenda (día/semana, navegación temporal, chips). No copiar su azul Bootstrap `#0D6EFD` como color de marca: resolver primero la diferencia con los colores oficiales `#0F2749` y `#B01030`. Mantener los colores múltiples del calendario solo si se confirman como señal funcional accesible, con contraste suficiente.

## Fases propuestas

| Orden | Grupo de trabajo | Vistas objetivo | Reutilización | Dependencias / aceptación |
|---|---|---|---|---|
| 0 | Confirmar patrón y tokens | Admin React actual, calendario, login reciente | `layout.css` y variables de los CSS React ya existentes | Revisar con producto si calendario es referencia de estructura, color o ambas. Acordar colores de estado, fondos y fuentes; sin cambiar contratos del login. |
| 1 | Resolver destinos sin vista | `/admin/salones`, `/auxiliar/activity` | No crear componentes aún | Verificar mediante revisión funcional por qué se referencia `Admin.salones` y `Auxiliar.activity` sin plantilla encontrada. Corregir solo con autorización/definición una vez confirmado. Riesgo de bloqueo de página. |
| 2 | Unificar piezas seguras de shell | Layouts Admin/Docente/Auxiliar/Alumno/Apoderado | Tokens visuales del `MainLayout`; preservar menús distintos y cinco contextos de navegación | Antes de generalizar, mapear `routeIs`, guard/contexto de actor, csrf y cierre de sesión. No mezclar autenticación ni middleware con esta tarea visual. Criterio: misma geometría/color de shell, menú correcto por rol. |
| 3 | Cerrar primero el admin React | Cursos y usuarios, luego institucional y dashboard | `MainLayout`, `Sidebar`, `Topbar`; estilos `.nl-card`, botones y formularios actuales | Dashboard/cursos/institucional/usuarios ya son referencia. Definir tokens compartidos sin alterar las vistas nuevas; probar tabla y modal a 390/768/1920. |
| 4 | Alinear calendario y actividad | Cuatro calendarios; Admin/Docente/Alumno/Auxiliar/Apoderado activity | Conservar la semántica y organización de la agenda actual; evaluar partial Blade o componente compartido de calendario; compartir patrón de activity-card | Revisar si auxiliares ven actividad (vista no localizada). Mantener datos/colores de curso distintos de identidad de marca solo con leyenda accesible. Pruebas del scroll semanal móvil. |
| 5 | Consolidar mensajería y calificaciones | 4 `messages.blade`, 3 role wrappers de qualifications | `partials/qualifications_dynamic.blade.php`; el CSS idéntico Admin/Docente/Auxiliar; contraste con CSS Alumno | Respetar permisos/rutas/actor ya aprobados. No uniformar funciones por rol; hacer comunes solo layouts, bubbles, vacíos, input y tablas. |
| 6 | Adaptar catálogos y operaciones Blade | Listados, salones, ETI/ETA, cursos de docente/alumno, matrícula interna | `admin/listados.css`, patrones actuales de filtros/tarjetas/formularios y wrappers existentes | Resolver antes el target de Salones; conservar validación y contrato. ETI y ETA pueden compartir controles visuales, no reglas ni acceso. |
| 7 | Armonizar zona pública y logins | Web, propuesta, portal, 3 familias de login, matrícula | Tokens públicos institucionales React y sistema promocional existente | Acordar jerarquía marketing vs panel académico; matrimonio visual no debe cambiar URL, login, API ni reglas de matrícula. Formularios públicos requieren revisión de texto/errores/estados. |
| 8 | Completar roles de estudiante/familia y utilidades | Página institucional, soporte y herramientas por rol | Shell común, tarjetas/estados vacíos, tabla móvil | Resolver vistas huérfanas; preservar restricciones de apoderado y pantallas pausadas. |

## Componentes existentes que conviene reutilizar

- `MainLayout`, `Sidebar` y `Topbar` dentro del área React administrativa. La reusabilidad entre roles depende de permitir configuración de navegación, perfil, enlaces y comportamiento; no trasladar directamente estado de auth.
- `partials/qualifications_dynamic.blade.php` para mantener una sola implementación de consulta, actualmente usado por tres roles.
- `public/css/admin/listados.css` para el patrón común de listado/ficha/edición en admin.
- Las clases del shell legacy que ya se comparten desde `public/css/landing.css`, una vez acordada la solución a las copias de markup en layouts separados.
- Patrones de cards, vacíos, alertas y formularios de `pages/admin/*.css` como referencia. Evitar mantener cuatro copias de un control con diferencias solo de color.
- CSS de mensajes idéntico en Admin/Docente/Auxiliar como candidato a un único módulo visual; mantener la hoja de Alumno diferenciada solo donde la interacción realmente cambie.

## Dependencias y límites

1. El shell depende de configuración de navegación que hoy se prepara en controladores y de rutas/guards distintos. La unificación de JSX/Blade debe ser visual; no cambiar permisos.
2. Las vistas heredadas cargan Bootstrap desde CDN y varias CSS después del framework, por lo que los overrides de cada rol pueden cambiar componentes comunes. Inventariar la cascada antes de mover reglas.
3. El área React usa cuatro entradas principales para admin y una para institucional público. Sus payloads se ensamblan en controladores; cualquier sustitución de UI debe respetar los mismos contratos.
4. Mensajería y calificaciones son vistas compartidas con contexto por rol; no inferir equivalencia de funcionalidades porque el panel parezca igual.
5. Calendario institucional persistente está fuera de alcance de esta auditoría y permanece pausado; solo se propone uniformar visualmente la agenda que ya existe, sin agregar persistencia ni calendario nuevo.
6. No cambiar fórmulas, porcentajes, ETI/ETA, Excel, asignaciones, login, autenticación, datos ni APIs como parte de un trabajo únicamente visual.

## Criterio de cierre visual para cada vista

Abrir con datos representativos y navegación real a 1920×1080, 768×1024 y 390×844; revisar horizontal overflow, target táctil, foco, contraste, títulos truncados, tablas, formularios, modal/scroll, sidebar/topbar, estados vacío/error/éxito y consola/red. Guardar capturas auténticas por rol/módulo/resolución en el directorio de evidencia antes de marcar como aprobada.
