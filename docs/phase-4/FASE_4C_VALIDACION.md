# Fase 4-C — Validación

**Estado:** PARCIALMENTE COMPLETADA. La validación visual quedó pendiente por indisponibilidad de automatización del navegador.

## Alcance y entorno

Se validaron los cambios de Fase 4-B y se hicieron correcciones pequeñas en targets de rutas y configuración de pruebas. No se implementaron matrícula pública API, asistencia, calendario institucional, notificaciones persistentes ni membresía automática de grupos. No se ejecutaron migraciones ni se tocaron reglas de autenticación o fórmulas académicas.

La instancia de integración se inició solo tras confirmar puerto libre, ejecutable `C:\xampp\mysql\bin\mysqld.exe`, PID inactivo, `my.ini` y `datadir` bajo `storage/app/phase26_integration/mariadb-data`, bind a `127.0.0.1`, y valores forzados en `phpunit.integration.xml`. La conexión devolvió `next_level_recovery_import`, puerto 13307 y MariaDB 10.11.16. Se apagó el proceso aislado tras cada ejecución. El servicio XAMPP en 3306 permaneció activo e intacto. La configuración normal de Laravel apunta a 3306; nunca se usó en las pruebas.

## Resultado por módulo

| Módulo | Estado | Evidencia / límite |
|---|---|---|
| Mensajería | APROBADO en pruebas automatizadas | Directorio, lecturas, escrituras permitidas/denegadas, administrador, docente, auxiliar, alumno y ausencia de ruta para apoderado. Rechazos no persisten. No hubo inspección visual. |
| Permisos | APROBADO en rutas y escenarios cubiertos | Sin alias auxiliar→docente global; rutas compartidas aprobadas y escenarios de cinco roles en aceptación académica. La cobertura HTTP no equivale a auditoría de toda página. |
| Matrícula administrativa | APROBADO en pruebas focalizadas | Registro, DNI inválido/duplicado, nivel inexistente, salón incompatible, apoderado incompleto y fallo de almacenamiento QR con rollback. |
| Matrícula pública | PENDIENTE por definición | No habilitada ni modificada. |
| Módulo académico | APROBADO en suites existentes | Pruebas de cálculo, asignación, calificaciones, porcentajes y rutas. No se modificaron fórmulas. |
| ETI/ETA | APROBADO en escenarios automatizados | Guardado individual y por lote, ámbito auxiliar/docente y cálculo oficial incluidos. No hubo inspección UI. |
| Importación/exportación Excel | APROBADO en escenarios automatizados | Rechazo de archivo/filas inválidas, atomicidad, celdas vacías/columnas ausentes y promedio exportado. Archivos temporales de prueba usan nombres aleatorios. |
| Frontend React/Vite | APROBADO en compilación | `npm run build` terminó; 13 entradas del manifest apuntan a bundles existentes. Vite dejó aviso de `/images/next-level-campus.png`; el archivo está presente en `public/images`. |
| Blade | PARCIAL | Sintaxis de vistas cambiadas y ruta pública de propuesta probadas. No hay verificación de interacción ni equivalencia visual con React. |
| Asistencia, calendario, notificaciones, grupos automáticos | PENDIENTE | Pausados, sin implementación nueva. |

## Pruebas ejecutadas

- `php artisan test --no-coverage`: 16 pruebas, 43 aserciones, aprobadas.
- `php vendor/bin/pest --configuration=phpunit.integration.xml --testsuite=Integration`: 21 pruebas, 156 aserciones, aprobadas.
- `CourseGradeCalculatorTest`: 11 pruebas, 36 aserciones, aprobadas dentro de la suite estándar.
- Sintaxis PHP de archivos modificados; `node --check` de scripts en `public/js`; `php artisan route:list` y reflexión de acciones de controlador.
- 182 rutas activas, 0 destinos de controlador inexistentes y 0 nombres de ruta duplicados tras las correcciones.
- `git diff --check`: sin errores de whitespace. Git mantiene avisos de CRLF/LF en archivos con cambios existentes.
- Build Vite: exitoso.

Una primera corrida del comando estándar falló en 8 casos porque el perfil SQLite en memoria incluía pruebas que necesitan el esquema MariaDB. Se ajustó `phpunit.xml` para excluir solo las Feature que requieren integración; se repitió el comando estándar y pasó. La suite completa de Feature se ejecutó con el XML de integración aislado.

## Validación visual

**PENDIENTE / BLOQUEADA por herramienta.** Edge y Opera GX están instalados, pero el canal nativo de control de escritorio falló al conectar (pipe nativo no disponible). El servicio Playwright configurado tampoco pudo iniciar: requiere Chrome en una ruta inexistente. No se obtuvieron capturas reales ni se verificaron escritorio, tablet o móvil, consola o red. No se declara aceptación visual.

## Correcciones realizadas

- Se implementó `Web_Principal::propuestaEducativa()` para devolver la vista existente `propuesta`; se conservó URL y nombre de ruta.
- Tres rutas de configuración que apuntaban a métodos inexistentes de `NivelController` se conectaron con los handlers `storeMultiple` existentes de sección, grado y facultad; se conservaron las URI y nombres.
- El GET de login familiar se renombró `login.familia.show`; el POST conserva `login.familia`, el destino usado por los formularios. Las URI no cambian.
- `phpunit.xml` excluye del perfil SQLite en memoria las pruebas Feature que requieren la base aislada; se mantienen en `phpunit.integration.xml`.

## Archivos modificados en Fase 4-C

- `app/Http/Controllers/Web_Principal.php` — método para la vista pública ya existente.
- `routes/web.php` — tres destinos de catálogo rotos y nombre de ruta GET duplicado. El archivo ya contenía cambios anteriores; solo se ajustaron esas líneas para 4-C.
- `phpunit.xml` — exclusiones de las suites de integración; se conservaron las exclusiones que ya existían.
- `tests/Feature/Phase4AdminEnrollmentTest.php` — cobertura adicional de DNI duplicado.
- `tests/Feature/Phase4MessageSecurityTest.php` — cobertura de acceso global administrativo entre contextos.
- `tests/Feature/Phase4RouteIntegrityTest.php` — prueba nueva de destino público, targets de controlador y nombres únicos.
- `docs/phase-4/FASE_4C_VALIDACION.md`, `INFORME_FINAL_FASE_4.md`, `MATRIZ_PRUEBAS.md`, `INCIDENCIAS_Y_CORRECCIONES.md`, `evidence/README.md` — informes y estado real de evidencia.
- `public/build/*` — artefactos ignorados regenerados por `npm run build`; no se modificaron versiones ni archivos de dependencias.

## Limitaciones

No se hizo smoke HTTP autenticado ni revisión visual de módulos protegidos; las pruebas de Feature cubren endpoints con actores sintéticos. No se ejecutaron migraciones, seeding ni pruebas destructivas. La validación de aliases de configuración comprobó existencia de handlers, no realizó altas de catálogo por esas rutas. Fase 4-C no se considera completada hasta resolver o aceptar formalmente el bloqueo visual.

## Addendum — Fase 4-C.1 (smoke y aceptación visual)

**Estado de esta iteración: PARCIALMENTE COMPLETADA.** Se ejecutó smoke HTTP autenticado con actores transitorios no persistidos y pruebas dirigidas de escritura con rollback en la MariaDB aislada. La aceptación visual continúa pendiente: no hubo ventana de navegador controlable ni capturas auténticas.

### Resultados de smoke por rol

| Rol | Rutas de lectura respondieron HTTP 200 | Observación |
|---|---|---|
| Administrador | Dashboard, cursos, calificaciones, mensajes, registro administrativo de alumno y calendario | Formulario de cursos mostró el root React y contratos de endpoints. |
| Docente | Dashboard, cursos, calificaciones, mensajes y calendario | Se corrigió un error de parseo Blade en el dashboard docente. |
| Auxiliar | Dashboard, ETA y mensajes | Dashboard ahora reutiliza el controlador institucional auxiliar existente; se conservó URL y nombre de ruta. |
| Alumno | Dashboard, cursos, calificaciones, mensajes y calendario | Dashboard obtiene su identidad y cursos por el salón autenticado usando `curso_salon`. |

Las aserciones de denegación también confirmaron redirección docente→institucional al solicitar cursos de admin, redirección auxiliar al intentar ETI docente, y 403 para alumno→cursos de admin. Los actores fueron modelos en memoria con ID 0; no se crearon cuentas ni se modificaron credenciales. Esta es prueba HTTP automatizada, no inicio de sesión interactivo ni aceptación visual. Los datos vacíos del actor sintético tampoco verifican que cada usuario real vea sus asignaciones específicas.

### Catálogos e imagen

`Phase4CatalogRoutesTest` cargó `/admin/courses`, verificó sus endpoints canónicos y ejercitó validación, autorización y comportamiento de escritura de los aliases POST `/admin/config/secciones/multiple`, `/admin/config/grados/multiple` y `/admin/config/facultades/multiple`. Las altas y salones derivados se verificaron dentro de `DatabaseTransactions` contra `next_level_recovery_import` en `127.0.0.1:13307`; cada prueba revierte su transacción. 3 pruebas / 34 aserciones.

El encargo enumera “Nivel, Grado, Facultad”, mientras que las tres rutas de configuración corregidas en 4-C son Secciones, Grados y Facultades. El formulario también tiene una ruta canónica separada para Nivel (`admin.niveles.storeMultiple`); el alias `/admin/config/niveles/multiple` no forma parte del trío probado y no se asumió que exista.

`http://127.0.0.1:8000/images/next-level-campus.png` respondió `200`, `image/png`, 2,301,648 bytes. El archivo existe en `public/images` y su SHA-256 observado es `5FBD673D4177F202431FA5D3850786D20C60E617DFD795D51A10CE8DA30D58C6`. El asset ya fue inspeccionado como imagen local; su renderizado en navegador y sus variantes responsive no se pudieron comprobar. El intento headless de Edge tampoco generó captura utilizable. No se guardó evidencia visual inventada.

### Incidencias y cambios de 4-C.1

- `resources/views/Docentes/dashboard.blade.php`: se corrigieron barras invertidas duplicadas en `Carbon::parse`, que causaban error Blade/PHP al renderizar.
- Ruta `auxiliar.dashboard` en `routes/web.php`: cargaba la vista inexistente `auxiliar.dashboard`; ahora apunta al método `auxiliarIndex` ya usado por la ruta institucional auxiliar.
- Ruta `/alumno/dashboard`, método `CourseController::alumnoDashboard` y vista `Alumno/dashboard.blade.php`: el dashboard no recibía `$alumno` ni `$cursos`, y usaba atributo y nombre de ruta de curso inexistentes. Se agregó consulta de lectura por `curso_salon`, verificada contra el esquema real (`alumnos.id_salon`, `curso_salon.id_curso/id_salon`, `cursos.id_curso/materia`), y se alineó la vista con `materia` y el listado HTML `alumno.courses` (el endpoint de detalle es JSON).
- Tests focalizados añadidos: `tests/Feature/Phase4SmokeTest.php` y `tests/Feature/Phase4CatalogRoutesTest.php`; ambos usan la configuración de integración aislada. Se agregaron al perfil estándar solo exclusiones para evitar ejecutar escrituras en SQLite.

Verificación: `php vendor/bin/pest --configuration=phpunit.integration.xml tests/Feature/Phase4SmokeTest.php tests/Feature/Phase4CatalogRoutesTest.php` — **5 pruebas / 58 aserciones aprobadas**. `git diff --check` no encontró errores de whitespace; reportó avisos preexistentes de conversión CRLF/LF.

### Lista manual pendiente (sin credenciales compartidas)

En Edge u Opera GX, el usuario inicia sesión localmente con cuentas de prueba aprobadas y guarda capturas en `docs/phase-4/evidence/` identificadas por rol, módulo y resolución. Para cada pantalla autenticada de la tabla anterior y módulos vinculados, repetir a 1920×1080, 768×1024 y 390×844: verificar desbordamiento horizontal, navegación, sidebar/topbar, tablas/formularios, contraste, legibilidad, alineación, controles y errores visibles. Inspeccionar consola y red (especialmente 404 del PNG) y confirmar que la imagen aparece en las tres resoluciones. Probar navegación permitida y denegada por rol, cursos/salones reales asignados, calificaciones, directorio de mensajería sin enviar mensajes, y carga del formulario de matrícula sin confirmar altas. No persistir cambios. Si se requieren escrituras de catálogos, repetir solo en 13307 con rollback.
