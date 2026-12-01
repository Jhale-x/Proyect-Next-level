# Decisiones técnicas — Fase 4-B

1. **Contexto por `curso_salon`:** se verificó la relación física `curso_salon(id_curso_salon,id_curso,id_salon)`. Lecturas/escrituras usan esa asignación como contexto y no confían en IDs separados suministrados por el cliente.
2. **Identidad tipada:** alumnos usan guard `alumno` y columnas de emisor/receptor alumno observadas en `messages`; staff usa guard web y columnas usuario. Apoderados no obtienen acceso.
3. **Permisos auxiliares explícitos:** el alias global auxiliar→docente se sustituyó por rutas compartidas acotadas con control de asignación. Se dejó fuera mensajería, ETI y otras capacidades no aprobadas.
4. **Rutas muertas:** se retiraron los endpoints de chat que resolvían a `getMessagesByCurso`, inexistente y sin consumidor activo localizado. Se conservó el endpoint efectivo de escritura luego de eliminar el nombre duplicado.
5. **Grupos:** los mensajes de grupo no implican membresía automática. No se implementaron tablas, notificaciones ni asignaciones de grupo sin definición de negocio.
6. **Matrícula interna:** se conservaron los campos y formulario existentes. Se verificó esquema de catálogos y nulabilidad de salón. La entrada requiere coincidencia completa de nivel y selección curricular, no solo un ID válido de cada tabla. El QR comparte transacción lógica; como el filesystem no es transaccional, se intenta borrar únicamente el QR recién generado si falla.
7. **DNI:** la validación de ocho dígitos sigue el contrato de los formularios y la validación ya existente en el flujo de matrícula; las restricciones únicas se confirman en el esquema.
8. **Sin cambios académicos:** no se tocó fórmula, porcentajes, umbral aprobatorio ni agregación. Solo se ejecutó la suite unitaria existente.
9. **Entorno:** las pruebas con escrituras apuntaron a `next_level_recovery_import` en 13307 y usaron transacciones revertidas. El servicio aislado se apagó al concluir; el listener de XAMPP 3306 permaneció intacto.
10. **Límite de fase:** build frontend, validación visual y smoke integral pertenecen a 4-C; no se realizaron ni se declaran completados.

## Addendum 4-C.1 — validación

11. **Smoke sin credenciales:** para validar middleware y render HTTP se usaron modelos de usuario/alumno transitorios en memoria, sin insertar cuentas. El smoke no valida sesiones reales ni datos asignados a personas concretas.
12. **Dashboard auxiliar:** se conservó la URL y nombre `auxiliar.dashboard`, enlazando con el método institucional auxiliar que ya representa el inicio y cuya vista existe, en lugar de crear una vista nueva.
13. **Dashboard alumno:** se comprobó esquema real en MariaDB aislada antes de agregar consulta. La selección usa las columnas verificadas `alumnos.id_salon`, `curso_salon.id_curso/id_salon`, `cursos.id_curso/materia`, y solo consulta cursos del salón autenticado. No modifica calificaciones ni reglas académicas.
14. **Aliases de catálogos:** se ejercitaron los tres endpoints que existen tras las correcciones: secciones, grados y facultades. El rótulo “Nivel” del encargo corresponde a otro endpoint canónico del formulario; no se creó alias no aprobado.
15. **Evidencia visual:** el GET del PNG acredita disponibilidad HTTP, no render del navegador. Edge headless no generó captura y no se simuló evidencia; queda pendiente aceptación manual en los tres tamaños establecidos.
