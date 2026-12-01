# Plan propuesto de migración visual a React

## Orden sugerido

No se inicia hasta aprobación explícita de la migración y de cada lote. Los cuatro módulos que ya tienen React se usan como referencias, no se vuelven a construir salvo defectos concretos autorizados.

| Orden | Grupo | Motivo y condición |
|---|---|---|
| 0 | Preparación por página | Confirmar estado Git/consumidores, esquema y relaciones reales, rutas/middleware/validadores, estados vacíos/errores y recursos. Fijar captura de referencia actual antes del cambio |
| 1 | Páginas informativas de menor riesgo: soporte, herramientas y organizaciones | Interacción aparentemente acotada; primero mapear cada enlace y comportamiento real. No convertir links en funciones nuevas |
| 2 | Anuncios de lectura por rol | Comparte fuente institucional; establecer estados de lectura/permisos sin tocar CRUD admin ya React |
| 3 | Actividades/calendario de lectura | Dependencias de fechas y curso; preservar datos fuente y semántica existente |
| 4 | Cursos y calificaciones de docente/alumno/apoderado | Alto acoplamiento con salón, rol, actividades/notas y reglas académicas; abordar una audiencia a la vez |
| 5 | Mensajería por rol | Requiere conservar autorización contextual, conversación y endpoints; revisar seguridad actual antes de UI |
| 6 | ETI/ETA y pantallas de captura/consulta de notas | Riesgo académico alto; solo después de especificar cada flujo y validar con datos aislados |
| 7 | Registro y administración de alumnos/personal, CRUD restantes | Formularios sensibles, archivos/QR, relaciones y validación. Separar registro React existente de vistas de listado/detalle/edición |
| 8 | Páginas públicas e inscripción | Requiere acuerdo explícito de alcance y reglas de matrícula. Excluir API pública de matrícula hasta definición de negocio |

El orden es una recomendación por riesgo y acoplamiento, no autorización automática. Antes de cada módulo debe completarse la inspección exigida por el usuario.

## Arquitectura de destino

1. Mantener Laravel como dueño de rutas, guards, middleware, autorización, reglas y persistencia.
2. Migrar la interfaz de un destino a la vez; reutilizar `MainLayout` solo donde navegación y audiencia correspondan. No aplicar el marco admin indiscriminadamente a familia/alumno/público.
3. Mantener wrapper Blade por página para metadatos, CSRF, raíz de montaje y payload inicial; consumir endpoints actuales. Añadir endpoint solo cuando una necesidad existente no tenga contrato y haya aprobación.
4. Componentes compartidos para presentación (botones, campos, alertas, tablas, diálogo, estado vacío), con accesibilidad y estilo coherentes. Los componentes no deben ocultar diferencias de permisos.
5. CSS por sistema compartido y por módulo, responsive y sin dependencias nuevas salvo necesidad documentada y autorizada.
6. Estados completos: carga, vacío, validación, error servidor, éxito, confirmación de acciones destructivas y operación móvil/teclado.

## Criterios de aceptación por página

- Matriz de rutas HTTP, middleware, consumidores y formas de navegación documentada.
- Esquema/relaciones comprobadas contra el entorno indicado, sin asumir columnas.
- Paridad comprobable de contenido, formulario, filtros, paginación, acciones, validaciones y mensajes.
- Permisos probados para rol autorizado y no autorizado; no se confía en ocultar controles en frontend.
- Diseño comprobado en anchuras 1440 px, 1024 px, 768 px y 390 px, además de teclado/foco y lector de pantalla básico.
- Cero desbordamiento horizontal de página; tablas amplias tienen manejo definido; imágenes y formularios adaptan su tamaño.
- Pruebas automatizadas existentes/pertinentes y build de frontend ejecutados solo en entorno aprobado. Las pruebas que escriban deben usar únicamente MariaDB aislada `127.0.0.1:13307`, verificada antes de uso.
- Revisión visual antes/después y lista explícita de diferencias intencionales.

## Salvaguardas

Antes de cada lote: capturar `git status`, revisar cambios del área y conservarlos; localizar usos con búsquedas de ruta/vista/controlador/componentes; comprobar migraciones y esquema real; definir rollback solo de los archivos del lote sin revertir trabajo ajeno. No alterar bases originales, respaldos, autenticación, reglas aprobadas ni dependencias innecesariamente. Ejecutar solamente verificaciones pertinentes; registrar el comando, resultado y limitaciones.

## Fases de trabajo propuestas

- **A. Inventario y diseño:** este documento, revisión de huecos y acuerdos visuales.
- **B. Implementación incremental:** una audiencia/módulo por PR o lote pequeño, con contrato y rollback claros.
- **C. Aceptación:** pruebas de rol, flujos y responsive; corregir solo defectos del alcance aprobado.

No se comienza la siguiente fase automáticamente. Asistencia, calendario institucional, notificaciones persistentes, matrícula pública por API y membresía automática permanecen en pausa hasta definición de reglas de negocio.
