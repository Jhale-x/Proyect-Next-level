# QA de la migración

## Estado: en curso, no final

La migración integral no cumple aún los criterios de cierre del prompt. Esta página reúne resultados efectivamente ejecutados; las pruebas no ejecutadas se indican como pendientes.

| Verificación | Resultado | Evidencia/limitación |
|---|---|---|
| Vite build | Aprobado en las compilaciones realizadas durante los lotes | `npm run build`; warning sobre referencia absoluta `/images/next-level-campus.png` que Vite deja para runtime |
| Sintaxis PHP | Aprobada para los controladores/helpers nuevos o tocados en los lotes | `php -l` de Tool, Suport, Organization, Pagina_Institucional, Calendar, Activity y `VisualMigrationPayload` |
| Integridad de rutas | Revisada estáticamente | `php artisan route:list` y variantes `--path ... -v`; rutas/middleware por rol visibles |
| Pruebas PHPUnit | No ejecutadas | PHPUnit apunta a SQLite `:memory:`, no a MariaDB aislada autorizada |
| Pruebas con escritura | Bloqueadas | TCP a `127.0.0.1:13307` falló; `.env` apunta a puerto 3306, no se consultó ni escribió allí |
| Smoke HTTP autenticado | No ejecutado | No hay sesión de prueba verificada en navegador |
| QA de navegador responsive | Bloqueado | Playwright no encuentra Chromium/Chrome; canal CUA nativo tampoco estaba disponible. No se generaron capturas de evidencia |
| Seguridad de permisos y acceso a datos | Solo revisión estática parcial | Middleware y filtros de consultas se conservan; falta prueba por rol con fixtures aislados |
| Referencias React originales | No se rediseñaron | El build incluye entradas existentes; aceptación visual/regresión navegador pendiente |

## Próximo QA necesario

Tras migrar los módulos restantes, levantar una base de pruebas aislada y verificarla; ejecutar suite backend/contratos con datos sintéticos; obtener navegador disponible; probar Admin/Docente/Auxiliar/Alumno/Apoderado en 1920×1080, 768×1024 y 390×844; capturar cada módulo; repetir regresión de las cuatro referencias React. Solo entonces actualizar este documento a aprobado.

## Actualización del lote

`Alumno / Dashboard` está integrado en `alumno.dashboard` mediante `UtilityModule/StudentDashboard`; conserva Blade con `?legacy=1`. Verificaciones: PHP lint, route list con middleware `auth:alumno` y compilación Vite aprobados. Smoke test autenticado y revisión visual pendientes.

## Actualización

`docente.dashboard` está integrado con `UtilityModule/TeacherDashboard` sobre el payload derivado de las colecciones y métricas ya utilizadas por Blade. Verificados PHP lint, middleware de ruta y build. Smoke test autenticado y captura visual pendientes.
