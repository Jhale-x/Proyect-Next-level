# Matriz de pruebas — Fase 4-C

| ID | Módulo | Escenario | Resultado esperado | Resultado real | Estado |
|---|---|---|---|---|---|
| T-01 | PHPUnit estándar | Suite configurada para SQLite en memoria | Ejecuta unitarias y features sin MariaDB | 16 pruebas, 43 aserciones; aprobadas tras excluir suites de integración | APROBADO |
| T-02 | Cálculo académico | NULL/cero, pesos, estados, redondeo, Largest Remainder y empate por ID | Reglas documentadas sin regresión | 11 pruebas, 36 aserciones aprobadas | APROBADO |
| T-03 | Mensajería | Directorio/lectura/escritura en contexto asignado | Solo participantes permitidos | Tests de administrador, docente, auxiliar y alumno aprobados | APROBADO |
| T-04 | Mensajería | IDs de contexto/destinatario ajenos y conversación aislada | 403/404 sin persistencia | Rechazos y conteos sin escritura aprobados | APROBADO |
| T-05 | Mensajería | Acceso de apoderado | Sin rutas ni escritura | Ruta inexistente y prueba aprobada | APROBADO |
| T-06 | Permisos académicos | Admin, docente, auxiliar, alumno y apoderado | Respuestas coherentes con la matriz | Feature de autorización aprobada | APROBADO |
| T-07 | Matrícula admin | Alta alumno y apoderado; referencia QR | Persistencia vinculada y respuesta válida | Prueba aprobada | APROBADO |
| T-08 | Matrícula admin | DNI mal formado/duplicado y catálogo inexistente | Error de validación, sin nuevo registro | Prueba aprobada en base aislada | APROBADO |
| T-09 | Matrícula admin | Grado de otro nivel o apoderado incompleto | Rechazo sin filas parciales | Pruebas aprobadas | APROBADO |
| T-10 | Matrícula admin | Fallo al guardar QR | Rollback de alumno/apoderado y limpieza del QR nuevo | Prueba aprobada | APROBADO |
| T-11 | Asignaciones | Reemplazo limitado a docente/curso y preservación de enlaces | No altera otras asignaciones | Feature aprobada | APROBADO |
| T-12 | Calificaciones/ETI/ETA | Nota y lote válidos; contexto inválido no persiste | Cálculo oficial y escritura atómica | Feature aprobadas | APROBADO |
| T-13 | Excel | Columnas ausentes/celdas vacías; filas/libros inválidos | Conserva notas omitidas, borra blanks previstos y rechaza lote atómicamente | Features aprobadas | APROBADO |
| T-14 | Rutas | Targets de controlador y nombres únicos | Sin método ausente ni nombre duplicado | 182 rutas; 0 targets ausentes; 0 nombres duplicados | APROBADO |
| T-15 | Ruta pública | Propuesta educativa | Respuesta 200 y vista existente | Prueba HTTP Feature aprobada | APROBADO |
| T-16 | PHP/JS | Sintaxis de archivos modificados | Sin errores sintácticos | `php -l` y `node --check` aprobados | APROBADO |
| T-17 | Git | `git diff --check` | Sin errores de whitespace | Sin errores; avisos CRLF/LF listados en el informe | APROBADO con avisos |
| T-18 | Vite | Build y manifest | Bundles generados y referencias presentes | Build exitoso; 13 entradas, 0 bundles faltantes; aviso de imagen runtime | APROBADO con aviso |
| T-19 | UI visual | Escritorio/tablet/móvil, consola y red | Evidencia real de navegador | CUA no conecta; Playwright no encuentra Chrome; Edge headless no produjo captura; no hay inspección visual | PENDIENTE / BLOQUEADO |
| T-20 | Smoke autenticado HTTP | Pantallas principales de admin, docente, auxiliar y alumno; accesos cruzados | Respuestas correctas y rechazo por rol | 2 pruebas / 24 aserciones aprobadas con actores transitorios no persistidos en MariaDB aislada; no equivale a sesión real ni revisión visual | APROBADO con alcance limitado |
| T-21 | Funciones en pausa | Matrícula pública, asistencia, calendario institucional, notificaciones, membresía automática | Sin cambio | No modificadas | NO APLICA en esta fase |
| T-22 | Catálogos | GET formulario admin y endpoints canónicos; validación y altas por tres aliases corregidos | Contrato y comportamiento esperados, autorización admin y rollback | 3 pruebas / 34 aserciones aprobadas para Secciones, Grados y Facultades en 13307; las altas derivadas se revirtieron | APROBADO con observación de nomenclatura |
| T-23 | Imagen Vite | GET de `/images/next-level-campus.png` desde Laravel | 200, image/png y contenido disponible | HTTP 200, 2,301,648 bytes; SHA-256 registrado en `FASE_4C_VALIDACION.md`; render responsive no comprobado | PARCIAL |
| T-24 | Dashboards | Render HTTP para cada rol | 200 sin error de vista/controlador | Se corrigió sintaxis docente, dashboard auxiliar con vista inexistente y dashboard alumno con datos/rutas no provistos; smoke focalizado aprobado | APROBADO HTTP |
