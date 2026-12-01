# Diagnóstico de ZipArchive en Next Level

**Fecha:** 2026-12-01  
**Resultado:** causa identificada; la configuración persistente ya está correcta, pero el servidor PHP de desarrollo activo conserva el estado anterior al cambio de `php.ini`.

## Resumen

El error `Class "ZipArchive" not found` se reproduce en el servidor de desarrollo que escucha en `127.0.0.1:8000`. Ese proceso usa PHP 8.5.12 y reporta `C:\xampp\php\php.ini`, pero `extension_loaded('zip')` y `class_exists('ZipArchive')` son `false` en su proceso.

La CLI y Apache sí cargan ZIP. El archivo `php.ini` fue modificado a las 12:52:48 y los procesos PHP del servidor de desarrollo arrancaron a las 12:43:26 y 12:44:00. Por eso el servidor activo no ha vuelto a leer el `php.ini` actualizado. Apache arrancó después, a las 12:53:15, y su comprobación HTTP confirma ZIP disponible.

## Evidencia

| Entorno | PHP / SAPI | `php.ini` | `zip` | `ZipArchive` |
|---|---|---|---:|---:|
| CLI | PHP 8.5.12 / cli | `C:\xampp\php\php.ini` | Sí | Sí |
| Servidor de desarrollo, puerto 8000 | PHP 8.5.12 / cli-server | `C:\xampp\php\php.ini` | No | No |
| Apache, puerto 80 | PHP 8.5.12 / apache2handler | `C:\xampp\php\php.ini` | Sí | Sí |

Configuración inspeccionada:

- Único `php.ini` encontrado bajo `C:\xampp\php`: `C:\xampp\php\php.ini`.
- `extension_dir="C:\xampp\php\ext"` (línea 758).
- `extension=zip` activa (línea 949, sin comentario).
- `C:\xampp\php\ext\php_zip.dll` existe (919,552 bytes).
- La versión de CLI y ambas respuestas web fue PHP 8.5.12 x64. Apache carga correctamente esa DLL, lo que confirma compatibilidad en esta instalación.
- `PhpOffice\PhpSpreadsheet\Reader\Xlsx` está disponible vía Composer en CLI.
- Apache sirve este proyecto bajo `/laravel/Proyect_Next_Level/public`; la prueba del endpoint ahí informó `apache2handler`, ZIP `true` y `ZipArchive` `true`.

## Causa y resolución necesaria

La causa inmediata es el proceso activo del servidor de desarrollo en el puerto 8000, iniciado antes de la última modificación de `php.ini`. En PHP, las extensiones se cargan al iniciar cada proceso; editar `php.ini` no activa ZIP retroactivamente en un proceso ya iniciado.

Detén el proceso que ejecuta `php artisan serve` y vuelve a iniciarlo desde la raíz del proyecto. No hace falta editar `php.ini`, reinstalar paquetes ni cambiar archivos de la aplicación. Si el error ocurre al abrir la app con Apache en vez de `127.0.0.1:8000`, la comprobación actual muestra que Apache sí tiene ZIP; habría que verificar que la solicitud llegue a esta misma instalación/proyecto.

No reinicié el servidor activo porque la solicitud fue de inspección y diagnóstico. La corrección queda pendiente de reiniciar el servidor de desarrollo.

## Comprobaciones realizadas

- `Get-Command php`; `php -v`; `php --ini`.
- `php -r` para `PHP_VERSION`, `php_ini_loaded_file()`, `ini_get('extension_dir')`, `extension_loaded('zip')` y `class_exists('ZipArchive')`.
- `php --ri zip` y carga de `vendor/autoload.php` para comprobar el lector XLSX de PhpSpreadsheet.
- Inspección de `php.ini`, existencia de `php_zip.dll` y búsqueda de otros `php.ini` dentro de `C:\xampp\php`.
- Inspección de procesos y puertos: Apache en 80/443, PHP en 8000; comparación de horas de inicio con la fecha de modificación de `php.ini`.
- Endpoint PHP temporal y de solo lectura servido por Apache y por el servidor del puerto 8000 para leer versión, SAPI, INI y estado de ZIP. El archivo temporal fue eliminado y se verificó que ya no existía.
- `Get-CimInstance Win32_Process` devolvió acceso denegado; se usaron `Get-Process`, `netstat` y la respuesta HTTP para completar el diagnóstico.
- No se ejecutó una importación real ni se modificaron código, dependencias, autenticación o base de datos.

## Cambios

Solo se creó este informe. No se modificó `php.ini` ni ningún archivo de lógica de la aplicación. Se observaron cambios preexistentes en el árbol Git y fueron preservados.
