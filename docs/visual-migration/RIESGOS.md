# Riesgos, inconsistencias y preguntas de migración

## Hallazgos que requieren comprobación

| Hallazgo | Riesgo | Acción previa a migración |
|---|---|---|
| `/admin/salones` apunta a `SalonController::index`, pero el árbol revisado no contiene `Admin/salones.blade.php` | Error de resolución o vista dinámica no localizada | Confirmar método completo, casing y referencias; no crear una vista para tapar el error sin autorización |
| `/auxiliar/activity` seleccionaba `Auxiliar.activity`, sin plantilla correspondiente | El destino legacy probablemente fallaba | El destino predeterminado ahora entrega React con el mismo conjunto filtrado por `docente_salon`; `?legacy=1` usa React porque no existía Blade que recuperar |
| `Alumno/course_detail.blade.php` existe pero detalle alumno actualmente responde JSON | Plantilla huérfana/obsoleta o usada indirectamente | Buscar referencias antes de eliminar o reemplazar |
| `Apoderado/eti.blade.php` y `Apoderado/qualifications.blade.php` no tienen ruta GET vista | Código sin consumidor evidente o consumidores indirectos | Buscar nombres de vista y no inventar rutas nuevas |
| Archivos como `usuario.blade.php`, `auxiliar/web.php` y vistas varias sin ruta directa | Huérfanos posibles | Búsqueda de `view()`, includes, extends, componentes y enlaces antes de clasificarlos |
| `/docente/organizations` y `/alumno/organizations` no existen en `routes/web.php`, aunque hay vistas Blade con esos nombres | No hay destino activo que migrar; las vistas no prueban autorización | Migrar solo la ruta admin activa y mantener las otras vistas sin cambios hasta definir rutas y permisos |
| `Organization` no declara `$table` y no se encontraron migraciones de organizaciones en el árbol revisado | Nombre/esquema real de la tabla no confirmado | No modificar la consulta ni asumir esquema; verificar en la base aislada antes de ampliar el módulo |
| `admin/users` y `admin/alumnos/registro` muestran formulaciones cercanas mediante vistas/controladores diferentes | Divergencia de validación/flujo y riesgo de duplicar matrícula | Documentar diferencias campo por campo; unificar solo con decisión de negocio |
| Aliases `/admin/activity` y `/admin/activities`; `/auxiliar/dashboard` y su página institucional usan destino común | Enlaces duplicados y semántica ambigua | Conservar alias inicialmente; acordar URL canónica en trabajo separado |
| React de cursos mezcla POST tradicional con `fetch` JSON y operaciones Excel | Manejo inconsistente de errores/estado, riesgo de romper import/export | Matriz endpoint/payload/respuesta y pruebas de contrato antes de refactor |
| Dashboard mezcla fecha del servidor con `new Date()` en cliente | Posible desajuste de mes por zona horaria | Definir una fuente de fecha y probar fin/inicio de mes antes de migrar calendario |
| El marco React tiene búsqueda decorativa y accesos de mensaje/notificación | Expectativa visual sin comportamiento equivalente | Mantener la función real observada o definir requisito; no crear backend de notificaciones |
| Estado Git contiene modificaciones y archivos no rastreados en rutas/controladores/vistas/React/docs y artefactos de storage | Atribución incorrecta, sobrescritura o documentación basada en estado no confirmado | Aislar cambios del trabajo; comparar diffs y preservar todo archivo existente |
| Documentación previa o código menciona componentes en `resources/js/react/components/`, carpeta ausente | Plan de importación incorrecto | Confirmar árbol real; el código observado concentra marco en `layouts` y piezas locales |

## Riesgos técnicos

- Nombres de tablas/columnas y relaciones pueden diferir de intuición o migraciones; el árbol de controladores/modelos está modificado localmente. Consultar esquema real antes de diseñar payloads nuevos.
- Los distintos guards y middleware no son intercambiables. Una página común puede exponer datos de otro alumno/apoderado si el backend no restringe registros.
- Vistas académicas pueden presentar promedios oficiales; una equivalencia visual no autoriza cambios al cálculo ni redondeo.
- Formularios con archivos, QR, descargas Excel y operaciones transaccionales no deben reemplazarse con solo estado local React.
- El registro de imagen de anuncios y la eliminación de imagen durante actualización son comportamiento actual del controlador; conservarlo conscientemente.
- Vistas actuales cargan CSS/Bootstrap legacy; colisiones globales pueden alterar componentes React. Revisar cargas por layout antes de compartir estilos.
- No se hizo verificación visual de navegador, prueba HTTP, build ni escritura a base en esta fase documental.

En la implementación del primer lote, `.env` indica `127.0.0.1:3306` y PHPUnit `sqlite :memory:`. No se consultó esa base. El chequeo TCP a `127.0.0.1:13307` falló, así que no se ejecutaron pruebas que escriban; falta levantar/verificar la MariaDB aislada para pruebas de integración que lo requieran.

## Fuera de alcance mantenido

No implementar asistencia; calendario institucional; notificaciones persistentes; matrícula pública mediante API; membresía automática de grupos; cambios de autenticación/reglas académicas, ni modificaciones a datos o respaldos. Estas áreas requieren reglas y aprobación futuras.
