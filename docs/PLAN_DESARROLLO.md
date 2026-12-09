# Plan de desarrollo — Sistema de Tutorías UAGRM

Basado en el documento del Taller de Grado (cap. 4 RF01–RF23, cap. 5 CU01–CU23,
cap. 7 diagramas de secuencia y script de BD). Arquitectura: Laravel + Livewire en
3 capas (Presentación → Lógica de negocio → Acceso a datos), PostgreSQL 17.

Leyenda: ✅ hecho · 🟡 parcial · ⬜ pendiente

## 1. Roles y lo que puede hacer cada uno

| Rol | Casos de uso |
|---|---|
| **Estudiante** (todo usuario registrado) | CU01, CU02, CU03, CU11, CU12, CU13, CU14, CU16, CU17, CU19 |
| **Tutor** (estudiante con solicitud aprobada) | CU06, CU07, CU08, CU09, CU10, CU15, CU18, CU19, CU23 |
| **Administrador** (independiente) | CU02, CU04, CU05, CU19, CU20, CU21, CU22 |

Un usuario puede ser estudiante y tutor a la vez. El sistema **no procesa pagos**
(4.2.4): solo registra si el curso es gratuito o de pago.

## 2. Estado actual por caso de uso

| CU | RF | Nombre | Prioridad | Estado | Falta |
|---|---|---|---|---|---|
| CU01 | RF01 | Registrar y autenticar usuario | Alta | ✅ | — (registro mínimo: nombres, apellidos, correo @gmail.com, contraseña + confirmación) |
| CU02 | RF02 | Gestionar perfil de usuario | Media | ✅ | — (foto, nombres, apellidos y teléfono editables; correo fijo; facultad + tipo de registro una sola vez: Estudiante → registro · Auxiliar → registro + registro auxiliar · Docente → código docente) |
| CU03 | RF03 | Solicitar habilitación como tutor | Alta | ✅ | — (exige datos académicos de Mi perfil; una sola solicitud pendiente, con índice único parcial; bloqueada si ya fue aprobada; el estudiante ve el estado, el motivo del rechazo y el historial) |
| CU04 | RF04 | Revisar solicitud | Alta | ✅ | — |
| CU05 | RF05 | Validar solicitud | Alta | ✅ | — (notifica aprobación/rechazo con motivo; admins reciben aviso de solicitud nueva) |
| CU06 | RF06 | Gestionar perfil académico | Alta | ✅ | — (biografía, enlaces http/https, conocimientos como etiquetas) |
| CU07 | RF07 | Gestionar cursos | Alta | ✅ | — (borrador con categoría y fechas, eliminar borrador, exige perfil académico completo) |
| CU08 | RF08 | Gestionar temarios | Alta | ✅ | — (temas con fecha dentro del periodo y estado PENDIENTE/COMPLETADO; recursos como enlaces http/https) |
| CU09 | RF09 | Publicar curso | Alta | ✅ | — (valida datos completos, inicio no pasado y al menos un tema; confirmación previa) |
| CU10 | RF10 | Gestionar curso publicado | Alta | ✅ | — (cupos ≥ inscritos, fechas con aviso a inscritos, cancelar con motivo, finalizar) |
| CU11 | RF11 | Realizar búsqueda | Alta | ✅ | — (título, descripción, nombre del tutor y categoría; búsqueda en la URL) **(+)** sin tildes, por raíces en español (también en el temario), tolerante a errores de escritura, ordenada por relevancia y con "¿Quisiste decir…?" (100033) |
| CU12 | RF12 | Filtrar resultados | Alta | ✅ | — (categoría, modalidad, costo, valoración mínima del tutor, solo con cupos; ordenar por recientes/próximas/valoración) |
| CU13 | RF13 | Visualizar detalles del curso | Alta | ✅ | — (datos, cupos libres, temario, perfil y valoración del tutor; enlaces de recursos solo para inscritos) |
| CU14 | RF14 | Gestionar inscripción | Alta | ✅ | — (cancelar con motivo y aviso al tutor; confirmar participación tras la asistencia; activas/historial) |
| CU15 | RF15 | Gestionar estudiantes inscritos | Alta | ✅ | — (registrar asistencia, retirar con motivo a quien no tiene asistencia, historial; el retirado no puede reinscribirse) |
| CU16 | RF16 | Calificar tutor y reseña | Media | ✅ | — (1–5 estrellas + reseña, solo con participación confirmada, una vez; aviso al tutor; visible en búsqueda y detalle) |
| CU17 | RF17 | Responder formulario | Media | ✅ | — (encuesta de 5 preguntas tras calificar; JSON en formulario.preguntas; una por calificación) |
| CU18 | RF18 | Ver reseñas y formularios | Media | ✅ | — (promedio, distribución, reseñas, resultados de encuesta y sugerencias; filtro por tutoría) |
| CU19 | RF19 | Recibir notificaciones | Media | ✅ | — (campana con contador en todos los roles, bandeja, marcar una/todas) |
| CU20 | RF20 | Gestionar usuarios | Alta | ✅ | — (buscar/filtrar, crear estudiante/admin, editar, activar/desactivar, quitar rol tutor cancelando sus tutorías publicadas) |
| CU21 | RF21 | Gestionar categorías | Media | ✅ | — (crear, renombrar, eliminar solo si no la usa ningún curso; 14 iniciales por seeder) |
| CU22 | RF22 | Reportes del administrador | Media | ✅ | Totales, mejores tutores, categoría/facultad más solicitada; filtro por periodo, exportar CSV, imprimir |
| CU23 | RF23 | Reportes del tutor | Media | ✅ | Mejor tutoría, promedio de inscritos, publicadas/concluidas, detalle por tutoría; periodo y CSV |

Extra ya implementado: administración general de tutorías (listar, detalle, cancelar).

## 3. Fases (en orden de dependencias)

**Fase 0 — Base**
- 0.1 ✅ Alinear las migraciones con el script del cap. 7.3.2.3 del documento.
- 0.2 ✅ Middleware de rol por ruta + menú de navegación según rol.

**Fase 1 — Usuarios y notificaciones**
- 1.1 ✅ CU01 ajustes de registro.
- 1.2 ✅ CU02 Mi perfil (migración 100018: usuario.foto_perfil, registro_auxiliar,
  codigo_docente; estudiante.registro opcional — extensión al script del PDF).
- 1.3 ✅ CU19 infraestructura de notificaciones (servicio EnviarNotificacion).
- 1.4 ✅ CU20 Gestión de usuarios (admin) (migración 100020: tutor.habilitado).

**Fase 2 — Habilitación y perfil académico**
- 2.1 ✅ CU03 control de solicitud pendiente + estado visible + exige datos académicos
  (migración 100019: índice único parcial de solicitud pendiente).
- 2.2 ✅ CU05 notificar resultado.
- 2.3 ✅ CU06 Perfil académico del tutor.

**Fase 3 — Cursos**
- 3.1 ✅ CU21 Categorías (requisito de CU07) — CategorySeeder.
- 3.2 ✅ CU07 completar gestión de cursos.
- 3.3 ✅ CU08 Temarios y recursos (migración 100021: recurso.enlace, temario.estado).
- 3.4 ✅ CU09 / CU10 publicar y gestionar curso publicado.

**Fase 4 — Búsqueda**: 4.1 ✅ CU11 · 4.2 ✅ CU12 · 4.3 ✅ CU13 (+ regla: el tutor no se inscribe en su propia tutoría).

**Fase 5 — Inscripciones**: 5.1 ✅ CU14 ajustes · 5.2 ✅ CU15 retirar estudiante.

**Fase 6 — Calificaciones**: 6.1 ✅ CU16 · 6.2 ✅ CU17 · 6.3 ✅ CU18 (migración 100022: un formulario por calificación).

**Fase 7 — Reportes**: 7.1 ✅ CU22 · 7.2 ✅ CU23 (sin cambios de esquema; el periodo filtra inscripciones y calificaciones).

**Mejoras posteriores (+)**: portada de la tutoría (migración 100023), perfil público del tutor desde el catálogo y el detalle, teléfono/WhatsApp del tutor visible solo para estudiantes inscritos; logo institucional configurable por el administrador (migración 100024, tabla `configuracion`).

**Fase 9 — Funcionalidades adicionales (+)**: 9.1 ✅ CU24 Recuperar contraseña por correo (migración 100025) · 9.2 ✅ CU25 Certificado de participación con verificación pública (100026) · 9.3 ✅ CU26 Calendario de sesiones y recordatorios automáticos (100027, cron `schedule:run`) · 9.4 ✅ CU27 Panel de inicio por rol · 9.5 ✅ CU28 Logo y fondo del login (100024) · 9.6 ✅ CU29 Horario académico manual o importado de la boleta PDF (100028, `smalot/pdfparser`) · 9.7 ✅ CU30 Recomendación de tutorías según el horario y aviso de choque al tutor · 9.8 ✅ CU31 Gestionar facultades y carreras (administrador) y elección de carrera en Mi perfil (100029) · 9.9 ✅ Horario a nivel de tutoría (días + horas + lugar) y temario sin horario; sesiones generadas por la vista ``sesion_curso`` (100030) · 9.10 ✅ CU32 Silenciar y reportar comentarios ofensivos, revisión del administrador (100031) · 9.11 ✅ Menú reorganizado: Menú principal, Área estudiantil, Área tutor, Administración, Reportes. · 9.13 ✅ Etapa 1 de búsqueda y recomendación (100033): CU11 búsqueda por texto mejorada (unaccent + pg_trgm + texto completo `es_unaccent` con pesos título A > categoría/temario B > descripción C), orden "Más relevantes", "¿Quisiste decir…?"; CU34 Ver tutorías relacionadas (filtrado colaborativo ítem-ítem por coseno sobre `curso_inscripcion`, respaldo por contenido); CU35 Recomendaciones personalizadas (híbrido por cambio de estrategia: colaborativo → popular en la carrera → en la facultad → global → compatibles con el horario → nuevas; excluye inscritas, llenas, propias y las que chocan con el horario; cada una muestra su motivo) en el catálogo, el detalle y el inicio. Correcciones: una tutoría sin sesiones futuras pero con horario semanal se evalúa por sus bloques semanales al filtrar "Solo compatibles con mi horario"; si los filtros ocultan resultados de la búsqueda, el catálogo lo indica en lugar de sugerir; para inscribirse hay que tener en Mi perfil la facultad y, si la facultad tiene carreras, la carrera. · 9.14 ✅ Etapa 2, búsqueda semántica (100034): tabla `curso_embedding`; embeddings con un modelo local de Ollama (`bge-m3` por defecto, solo en 127.0.0.1, nada sale del servidor); comando `tutorias:indexar` cada 10 minutos (solo recalcula lo que cambió); el catálogo une la búsqueda por texto y la semántica con Reciprocal Rank Fusion y marca "Relacionada por tema con tu búsqueda"; las tutorías relacionadas usan también la similitud semántica. Si Ollama está desactivado (`OLLAMA_ENABLED=false`) o no responde, todo sigue con la búsqueda por texto (pausa de 60 s tras un fallo). · 9.15 ✅ CU19 Avisos de notificaciones (100035): con el sistema abierto suena `public/sonidos/notificacion.mp3` y, si la pestaña está en segundo plano, aparece el aviso del sistema operativo (campana cada 30 s); con la pestaña cerrada llegan por Web Push (service worker `public/sw.js`, claves VAPID con `php artisan tutorias:vapid`, librería `minishlink/web-push`). El mensaje push no lleva datos personales: el service worker pide la última notificación al servidor identificándose con su dispositivo. Panel «Avisos en este dispositivo» en Mis notificaciones (sonido, activar/desactivar); al cerrar sesión el navegador deja de recibir los avisos de esa cuenta. · 9.12 ✅ CU33 Reportes analíticos (100032): pestañas del administrador (Demanda y oferta: por carrera, evolución mensual, demanda sin oferta · Asistencia y cupos: asistencia, abandono, ocupación, mapa de calor día × hora · Calidad y moderación: encuesta por pregunta/tutor/categoría, moderación, embudo de tutores · Horario académico: compatibilidad) y asistencia/abandono/mapa de calor en el reporte del tutor; CSV ampliado.

**Fase 8 — Cierre**: 8.1 ✅ pruebas funcionales/integración (46 pruebas en PostgreSQL aislado, ver `docs/PRUEBAS.md`) · 8.2 ✅ despliegue preparado para VPS Nginx + PHP-FPM (`deploy/`, guía en `docs/DESPLIEGUE.md`); falta ejecutarlo en el servidor definitivo.

## 4. Forma de trabajo

Cada paso: explicar qué se modifica → implementar en las 3 capas → pruebas
(automáticas + flujo contra PostgreSQL) → marcar ✅ aquí → commit.
