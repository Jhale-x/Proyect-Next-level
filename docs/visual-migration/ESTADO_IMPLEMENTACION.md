# Estado de implementación del primer lote

## Resumen

El primer lote se implementó para los destinos con rutas activas comprobadas.

| Módulo | Rol | Estado | Ruta |
|---|---|---|---|
| Herramientas | Administrador, docente, auxiliar, alumno y apoderado | React activo; Blade disponible con `?legacy=1` | Rutas existentes por rol |
| Soporte | Administrador, docente, auxiliar, alumno y apoderado | React activo; Blade disponible con `?legacy=1` | Rutas existentes por rol |
| Organizaciones | Administrador | React activo; Blade disponible con `?legacy=1` | `admin.organizations` |
| Organizaciones | Docente y alumno | Sin migrar: no hay rutas activas observadas | Vistas Blade conservadas; no se crearon rutas |
| Página institucional (lectura) | Docente, auxiliar, alumno y apoderado | React activo; Blade conservado con `?legacy=1` | Rutas existentes; auxiliar dashboard e institucional comparten destino |
| Calendario | Administrador, docente, alumno y apoderado | React activo; Blade conservado con `?legacy=1` | Rutas existentes por rol |
| Actividades | Administrador, docente, auxiliar, alumno y apoderado | React activo; Blade conservado con `?legacy=1`, salvo auxiliar sin Blade previo | Rutas existentes; destino auxiliar ahora resuelve con React |

## Funcionalidad conservada

- Herramientas conserva el enlace existente a soporte por rol y la tarjeta estática de Documentación. No se agregó un sistema de tickets ni documentación descargable.
- Soporte conserva los cinco contactos, nombres, teléfonos, imagen de referencia y disponibilidad, y el enlace de retorno. Los teléfonos permanecen como texto, igual que en Blade.
- Organizaciones admin conserva el título, catálogo con enlace `#`, búsqueda, opciones de filtro, selector 100/50/25 y texto `No hay listado`. Esos controles no tenían filtrado/paginación conectado en la vista original y no se activó ese comportamiento.
- Anuncios para los cuatro roles conserva el alcance publicado, datos y estado vacío entregados por el controlador. No se añadieron actividades a esos paneles: las vistas Blade no las mostraban.
- Calendario conserva selección de fecha por query `fecha`, vista día/semana, navegación anterior/hoy/siguiente, actividades con y sin hora, 24 franjas y colores derivados del curso. Solo Admin tiene el enlace preexistente a “Nueva actividad”.
- Actividades conserva filtros locales de tipo/fecha, categorización textual existente, fecha/hora, curso/descripción y salón solo para los roles que lo veían. “Ver actividad” de Admin queda inerte porque no tenía acción en Blade.
- `/auxiliar/activity` estaba activa pero apuntaba a `Auxiliar.activity`, plantilla inexistente. El destino normal usa la UI React común y conserva el filtro de cursos aplicado por el controlador. `?legacy=1` muestra React para este rol porque no existe una vista Blade antigua recuperable.
- Se mantienen rutas, middleware, controladores y la consulta `Organization::all()`. No se alteraron reglas ni datos.
- Las vistas Blade originales no se editaron ni eliminaron; `?legacy=1` mantiene su presentación en rutas migradas.
- El marco React usa menú con navegación disponible por rol. El icono visual de campana permanece sin acción para estos módulos; no se añade una bandeja persistente.

## Archivos creados

- `app/Support/VisualMigrationPayload.php`
- `resources/js/react/utility.jsx`
- `resources/js/react/pages/utility-module.jsx`
- `resources/js/react/pages/utility-module.css`
- Secciones de anuncios, calendario y actividades añadidas a `resources/js/react/pages/utility-module.jsx` y estilos asociados.
- `resources/views/react/utility-module.blade.php`
- `docs/visual-migration/ESTADO_IMPLEMENTACION.md`

## Archivos modificados

- `app/Http/Controllers/ToolController.php`
- `app/Http/Controllers/SuportController.php`
- `app/Http/Controllers/OrganizationController.php`
- `app/Http/Controllers/Pagina_InstitucionalController.php`
- `app/Http/Controllers/CalendarController.php`
- `app/Http/Controllers/ActivityController.php`
- `resources/js/react/layouts/MainLayout.jsx`
- `resources/js/react/layouts/Sidebar.jsx`
- `resources/js/react/layouts/Topbar.jsx`
- `vite.config.js`
- `docs/visual-migration/INVENTARIO_VISTAS.md`
- `docs/visual-migration/FUNCIONALIDADES.md`
- `docs/visual-migration/RIESGOS.md`
- `docs/visual-migration/INVENTARIO_VISTAS.md`
- `docs/visual-migration/FUNCIONALIDADES.md`

## Verificaciones ejecutadas

- `npm run build`: pasó y Vite compiló la entrada React. Vite emitió un aviso de `next-level-campus.png` referenciado desde CSS no resuelto durante el build; dejó la ruta para resolución en runtime.
- `php -l` en `VisualMigrationPayload.php`, `ToolController.php`, `SuportController.php` y `OrganizationController.php`: sin errores de sintaxis.
- `php artisan route:list --path=tools -v`, `--path=support -v` y `--path=organizations -v`: confirmó las cinco rutas existentes de Herramientas, las cinco de Soporte, sus middleware actuales por guard/rol, y solo la ruta administrativa de Organizaciones.
- `php artisan route:list --path=calendar -v`: confirmó las cuatro rutas por rol y middleware.
- `php artisan route:list --path=activity -v`: confirmó las cinco rutas por rol y middleware.
- `php artisan route:list` para las cuatro rutas institucionales: confirmó guards/roles de Docente, Auxiliar, Alumno y Apoderado.
- `npm run build` volvió a pasar tras añadir anuncios, calendario y actividades.
- `php -l` en `ActivityController.php`, `CalendarController.php` y `Pagina_InstitucionalController.php`: sin errores de sintaxis.
- No se ejecutaron PHPUnit ni smoke tests que requieran base de datos: `.env` apunta al puerto 3306 y PHPUnit a SQLite en memoria; ninguno es la MariaDB aislada `127.0.0.1:13307` autorizada para pruebas con escritura. La comprobación TCP al puerto 13307 falló (no hay servicio accesible en ese momento).
- No se realizó aceptación visual autenticada en navegador; no se declara comprobación visual en 1920×1080, 768×1024 ni 390×844.

## Pendientes

- Definir rutas y permisos antes de migrar Organizaciones de docente/alumno.
- Verificar el esquema real de organizaciones antes de ampliar la consulta; no se encontró migración ni se consultó una base.
- Smoke test autenticado y capturas en escritorio/tablet/móvil cuando estén disponibles el navegador, sesión de pruebas y entorno aislado configurado.
- Confirmar o reemplazar en una futura decisión la imagen remota repetida de soporte; se preservó la referencia de Blade.
- Siguen pendientes las vistas activas de Cursos/Calificaciones/ETI/ETA, Dashboard de Docente y Alumno, Mensajes, Matrícula, listados y mantenimiento administrativo. No se migraron automáticamente aún.

## Actualización del lote: dashboard de alumno

- `alumno.dashboard` sirve ahora `UtilityModule/StudentDashboard` por defecto y conserva Blade mediante `?legacy=1`.
- La vista React recibe el nombre y los cursos de los mismos datos que ya consultaba `CourseController::alumnoDashboard`; “Ver curso” enlaza a `alumno.courses`.
- Verificaciones: `php -l app/Http/Controllers/CourseController.php`, `php artisan route:list --path=alumno/dashboard -v` y `npm run build` pasaron. El build mantiene el aviso de `next-level-campus.png` sin resolver durante la compilación.
- No hubo prueba autenticada ni consulta/escritura de base de datos. La revisión visual sigue pendiente.

## Actualización del lote: dashboard docente

- `docente.dashboard` sirve `UtilityModule/TeacherDashboard` por defecto y conserva la vista Blade con `?legacy=1`.
- El payload usa métricas, actividades recientes y cursos que el método ya consultaba y presentaba en Blade. Se enlazan rutas existentes de cursos, calificaciones y actividades.
- Verificaciones: PHP lint, `route:list` con `auth` y `role:docente`, y `npm run build` pasaron. No hubo smoke test autenticado ni verificación visual o de base de datos.
