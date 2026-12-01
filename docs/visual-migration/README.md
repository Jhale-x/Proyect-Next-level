# Migración visual de vistas antiguas a React

## Estado

Documento vivo de análisis, implementación y QA. **La migración integral de vistas está autorizada y en curso.** El primer lote (Herramientas, Soporte y Organizaciones con rutas activas) y las páginas institucionales de lectura por rol están implementados en React, con sus vistas Blade conservadas. El inventario refleja rutas y archivos observados; los resultados de navegador y base de datos se registran solo si se ejecutan.

## Archivos

- [REFERENCIAS_REACT.md](REFERENCIAS_REACT.md): patrón visual/técnico y análisis de capturas de las cuatro páginas React de administración.
- [INVENTARIO_VISTAS.md](INVENTARIO_VISTAS.md): vistas por rol, ruta, controlador, actividad y estado detectado.
- [FUNCIONALIDADES.md](FUNCIONALIDADES.md): capacidades, formularios, validación, permisos y dependencias que deben conservarse.
- [PLAN_MIGRACION.md](PLAN_MIGRACION.md): secuencia propuesta, criterios de aceptación y alcance.
- [RIESGOS.md](RIESGOS.md): inconsistencias, huérfanas y asuntos que requieren decisión.
- [ESTADO_IMPLEMENTACION.md](ESTADO_IMPLEMENTACION.md): resultado y verificaciones del primer lote React.
- [MATRIZ_MIGRACION.md](MATRIZ_MIGRACION.md): estado por rol, módulo, ruta y verificación.
- [ARQUITECTURA_REACT.md](ARQUITECTURA_REACT.md): arquitectura e integración Laravel/React.
- [QA_FINAL.md](QA_FINAL.md): estado acumulado de pruebas y QA; pendiente de completar hasta el cierre.

## Criterio

“Migrar” significa reemplazar la presentación Blade por una interfaz React sin alterar reglas de negocio, autenticación, persistencia ni contratos de rutas, salvo aprobación específica. Los wrappers Blade pueden mantenerse para inyectar datos/CSRF y montar React. Las rutas de escritura, autorizaciones y validadores existentes son la fuente de verdad.

La cantidad de archivos Blade no es igual a la cantidad de páginas: varias vistas son destinos compartidos por roles y otras solo son layouts, parciales o páginas sin ruta activa encontrada.
