# Informe — auditoría integral de identidad visual

**Fecha:** 2026-12-01  
**Resultado:** auditoría estática completada; aceptación visual pendiente.  
**Cambios de producto:** ninguno. Solo se creó documentación dentro de `docs/phase-4/visual-audit/`.

## Resumen ejecutivo

Next Level tiene una identidad visual identificable, pero conviven dos generaciones de interfaces. El patrón más reciente se ve en las áreas administrativas React: navy `#0F2749`, rojo vino `#B01030`, fondos gris azulados, cards blancas redondeadas, sombras suaves, hero con fotografía del campus, títulos serif y contenido sans serif. El shell nuevo usa sidebar oscuro, estado activo rojo y topbar clara.

La mayoría de las pantallas de Docente, Auxiliar, Alumno, Apoderado y parte del Admin permanecen en Blade/Bootstrap con cinco layouts similares pero independientes, el fondo degradado azul-violeta-rojo de `landing.css`, CSS por módulo/rol y acentos estándar Bootstrap. En consecuencia, el sistema se percibe como una familia de aplicaciones relacionadas, no como una interfaz completamente unificada.

El Calendario ofrece un patrón de agenda razonable como referencia de interacción, pero sus controles principales son azules Bootstrap `#0D6EFD`, hay colores de evento adicionales y existen cuatro plantillas paralelas. Esto debe resolverse frente a la identidad aprobada antes de adoptar el Calendario como referencia de color.

## Inventario y clasificación

El inventario estático encontró **55 rutas protegidas de página**: administrador 21, docente 11, auxiliar 7, alumno 10 y apoderado 6. Además, encontró **10 rutas públicas de página** y una ruta de diagnóstico (`/react-test`). Se excluyeron endpoints JSON y operaciones POST/PUT/DELETE. Algunos paths son aliases o comparten template; los modos `?legacy=1` se describen aparte.

En las 66 rutas enumeradas, la clasificación provisional del código es:

| Categoría | Cantidad |
|---|---:|
| Aprobada con evidencia visual | 0 |
| Parcial | 43 |
| Antigua | 15 |
| Pendiente | 8 |
| **Total** | **66** |

Los números son conteo por URL, por lo que aliases se cuentan por separado. “Parcial”, “Antigua” y “Pendiente” son evaluaciones estáticas; no equivalen a screenshots ni a resultados de navegador. Detalle en `MATRIZ_CONSISTENCIA_VISUAL.md` e `INVENTARIO_VISTAS.md`.

### Resultado por rol

- **Administrador (21 rutas):** cuatro módulos principales ofrecen versión React reciente (Dashboard, Cursos, Usuarios, Página institucional) y pueden volver a Blade con `?legacy=1`. El resto es mayormente Blade/Bootstrap. No se encontró `Admin/salones.blade.php`, aunque el controlador declara esa vista.
- **Docente (11 rutas):** dashboard, cursos, actividades, ETA/ETI, calendario, mensajes, página institucional y calificaciones en Blade. El archivo de Organizaciones existe pero no se localizó ruta GET activa.
- **Auxiliar (7 rutas):** dashboard e institucional apuntan al mismo template. ETA y mensajes existen. No se encontró la vista `Auxiliar.activity` que `ActivityController` intenta devolver; se marca como riesgo de ruta rota por verificar.
- **Alumno (10 rutas):** dashboard, cursos, actividad, calendario, ETA, mensajería, institucional, calificaciones y utilidades en Blade. Calificaciones tiene ruta activa, pero el enlace en el sidebar está comentado. `Alumno/course_detail.blade.php` no tiene ruta HTML localizada; el endpoint de detalle es JSON.
- **Apoderado (6 rutas):** actividad, calendario, cursos, institucional y utilidades Blade. No hay dashboard propio ni mensajería. Las vistas de ETA y calificaciones existen en disco, pero sin rutas GET encontradas.
- **Público (10 rutas):** sitio web, portal intranet, propuesta, matrícula (2 pantallas), institucional pública, y login. La ruta familiar comparte template `login_colegio`; login de usuario sí devuelve una pantalla React independiente.

## Inconsistencias principales

1. **Separación React/Blade por módulo y rol.** El marco React de administración comparte Sidebar/Topbar; los roles restantes no lo usan. Hay diferencias de tamaños, densidad, sombras y composición.
2. **Deriva de color.** Junto al navy/vino aparecen Bootstrap azul `#0D6EFD`, verde, celeste y ámbar, y varios rojos cercanos. El sitio público conserva gradientes fuertes. En `propuesta.css`, el token `--next-blue` tiene valor rojo.
3. **Shells y CSS duplicados.** Los layouts Blade repiten sidebar/topbar; los calendarios son cuatro vistas paralelas; CSS de mensajes Admin/Docente/Auxiliar tiene hash idéntico; hay hojas de actividad y layout compartidas parcialmente.
4. **Tablas en pantallas angostas.** El React institucional fija tabla a 840 px dentro de un scroll; la libreta de notas también necesita scroll horizontal. El Calendario semanal fuerza 500 px. En código hay contención, pero falta confirmar affordance táctil y ausencia de overflow externo.
5. **Navegación y vistas huérfanas.** Dashboard auxiliar duplicado; ruta de Salones y ruta de actividad auxiliar apuntan a vistas que no aparecen; varias plantillas (Organizaciones docente, detalle de curso alumno, ETA/Calificaciones apoderado) no tienen ruta pública activa localizada.
6. **Tipografía y framework.** Inter/Segoe UI/Georgia en React, Plus Jakarta Sans en login y Bootstrap/default/Segoe UI en Blade. Tailwind 4 está configurado, pero los nuevos componentes usan en su mayoría CSS de clase propio y la zona heredada depende de Bootstrap.

## Responsive y evidencia

El React Admin implementa breakpoints explícitos: sidebar móvil bajo 850 px; topbar compacta bajo 540 px; Dashboard 1250/780/560; Cursos 1100/700; institucional 1100/760/480; Usuarios 1100/700. Varias vistas Blade usan 992/768. Matrícula tiene CSS mobile-first. Estos son indicios de adaptación programada, no verificaciones de pantallas reales.

No se pudo usar un navegador controlable en la sesión previa de Fase 4-C.1 y no hay capturas reales asociadas a esta auditoría. No se afirma aceptación de 1920×1080, 768×1024 o 390×844, ni contraste renderizado, ausencia de 404 o legibilidad en condiciones reales.

## Recomendación de prioridad

1. **P0 — confirmar rutas sin vista:** `/admin/salones` y `/auxiliar/activity`; ambos riesgos de pantalla no renderizable.
2. **P1 — acordar los tokens con el Calendario como interacción:** unificar color principal/activo y distinguir los colores de eventos solo si tienen significado funcional.
3. **P1 — ampliar el shell reciente:** primero módulos de alto uso Admin en Blade (Alumnos, ETA, Calificaciones, Mensajes, Calendario) y después flujos de Docente/Auxiliar/Alumno, reutilizando navegación propia por rol.
4. **P2 — extraer patrones duplicados:** cuatro calendarios, estilos de mensajes, shells y tarjetas/estados vacíos; priorizar tokens y partials compartidos antes de mover funcionalidad.
5. **P2 — revisar zona pública:** armonizar portal, formularios de matrícula y logins con la marca de forma acotada, sin tocar rutas ni autenticación.

Plan y dependencias completos en `PLAN_UNIFICACION_VISUAL.md`.

## Alcance y preservación

Se inspeccionaron rutas activas, controladores que seleccionan vistas, Blade, wrappers React, componentes `MainLayout`/`Sidebar`/`Topbar`, CSS de roles y módulos, Vite/Tailwind/Bootstrap y breakpoints disponibles. No se inició sesión real, no se abrieron pantallas, no se ejecutaron pruebas, no se consultó ni modificó la base de datos, no se instalaron dependencias y no se modificó código. Los cambios preexistentes de Git se preservaron; no se ejecutaron comandos destructivos ni commits.

La Fase 4-C visual continúa pendiente. La autorización para esta auditoría no implica autorización para implementar el plan de unificación visual; esperar revisión y autorización explícita.
