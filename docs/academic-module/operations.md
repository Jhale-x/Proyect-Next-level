# Operación, pruebas y aceptación

## Pruebas locales

Las pruebas de integración solo deben ejecutarse con la instancia aislada MariaDB 10.11.16 en `127.0.0.1:13307`, base `next_level_recovery_import`, directorio `storage/app/phase26_integration/mariadb-data`. `phpunit.integration.xml` fuerza esos valores y usa sesión/caché en memoria. No ejecutar migraciones o pruebas contra el puerto 3306.

Comandos usados:

```powershell
php artisan test
php -d extension=zip vendor/bin/pest --configuration=phpunit.integration.xml --testsuite=Integration
npm run build
php artisan route:list --path=admin/courses --no-ansi
git diff --check
```

La extensión `zip` está habilitada dinámicamente en el comando de integración porque PhpSpreadsheet la necesita en esta instalación de CLI; no se cambió `php.ini`. El script de concurrencia `storage/app/phase26_integration/concurrency_check.php` requiere variables de proceso `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=13307`, `DB_DATABASE=next_level_recovery_import`, `DB_USERNAME=root`, `DB_PASSWORD=`. Restaurar las variables de proceso al terminar.

Las pruebas usan transacciones y datos con identificadores aleatorios. El verificador de concurrencia y la cuenta temporal de smoke test limpian únicamente los registros que crean. No usar `RefreshDatabase`, `migrate:fresh`, `db:wipe` ni limpieza global sobre una base recuperada.

## Resultados y límites de esta aceptación

- `php artisan test`: 13 pruebas pasaron, 39 aserciones (11 casos académicos unitarios y las pruebas de ejemplo unitario/feature).
- Suite con `phpunit.integration.xml`: 9 pruebas pasaron, 73 aserciones, cubriendo asignaciones, calificaciones, cinco roles/guards, ETI/ETA individual y por lotes, porcentajes y Excel.
- Concurrencia: REPLACE de salones y guardados ETI/ETA verificados en procesos separados; el resultado final fue una solicitud completa en cada caso.
- Sintaxis PHP/JavaScript, listado de rutas y `git diff --check`: completados sin errores.
- Build Vite: completado. El build avisa que una ruta absoluta de imagen no se resuelve durante build; se conserva para runtime y se debe confirmar en el servidor final.
- Smoke HTTP autenticado: login, dashboard React, Cursos React y Cursos Blade (`?legacy=1`) respondieron 200 y entregaron los puntos de montaje/HTML esperados.
- No fue posible completar inspección visual/browser automation en esta estación: Playwright no encontró Chrome y Edge headless no pudo iniciar de forma estable por restricciones locales de GPU/perfil. Esto no se registra como prueba visual aprobada.
- La prueba antigua de `/` fue alineada con el comportamiento real de la ruta: redirige al portal institucional.

Consulta el informe de ejecución de esta fase para los conteos completos y resultados observados. Los resultados deben volver a generarse en cada candidato de despliegue.

## Despliegue

1. Preparar una versión identificable de fuentes y conservar cambios no publicados.
2. En staging, validar `.env` por canal seguro, conexión y esquema antes de cualquier operación; nunca copiar datos de producción en una instancia local sin autorización.
3. Construir dependencias reproducibles (`composer install`/`npm ci`) y ejecutar `npm run build`.
4. Ejecutar unitarias e integración contra una base de staging aislada y restaurable.
5. Comparar `php artisan migrate:status` con las migraciones revisadas. Ejecutar solo migraciones justificadas y aprobadas en el destino correcto.
6. Verificar rutas, permisos, React y la vista Blade compatible; conservar una vía de reversión de la release.

No se validó infraestructura de producción, despliegue real, dominio, TLS, colas ni credenciales. Este procedimiento no constituye aprobación para producción.

## Respaldo y recuperación

- Crear respaldo lógico con la herramienta compatible con la versión origen, guardarlo en una ruta nueva y verificar SHA-256 antes de conservarlo.
- Restaurar primero en una base y directorio de pruebas nuevos. Confirmar tablas, claves, conteos y lecturas antes de promover una recuperación.
- No copiar directorios InnoDB entre versiones ni abrir `dataold`, `data_recovery_20261117` o `data` como directorio activo de trabajo.
- Nunca restaurar encima de una base existente. Registrar versión, origen, fecha, nombre de destino y hash del archivo.
- Una recuperación sobre datos operativos requiere respaldo adicional, ventana aprobada y procedimiento de reversión específico del servidor; no se ejecutó durante estas fases.

## Checklist de aceptación

- [ ] Instancia y base de pruebas confirmadas antes de escribir.
- [ ] Reglas y estados de promedio cubiertos y consistentes.
- [ ] Asignaciones REPLACE limitadas al usuario+curso seleccionado.
- [ ] Notas y lotes rechazan contextos inválidos sin escrituras parciales.
- [ ] Excel valida el libro completo y exporta el promedio oficial.
- [ ] Roles y guards comprobados por rutas.
- [ ] Compilación, sintaxis, rutas y diffs verificados.
- [ ] Smoke HTTP/UI documentado; los bloqueos visuales no se etiquetan como aprobados.
- [ ] Sin cambios al login, bases originales ni archivos de recuperación.
- [ ] Producción solo aceptada tras validación específica del destino y despliegue real.
