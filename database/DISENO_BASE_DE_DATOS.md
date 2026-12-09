# Diseño de la base de datos — Sistema de Tutorías UAGRM

Base de datos **PostgreSQL 17** generada por las migraciones de `database/migrations/`.
**Referencia oficial:** script del documento del Taller de Grado, cap. 7.3.2.3
(diagrama lógico 7.3.2.1 y mapeo 7.3.2.2).

## 1. Levantar la base de datos

```bash
php artisan migrate --force --seed
```

Crea las 17 tablas con claves, restricciones e índices, y el administrador inicial
si `ADMIN_EMAIL` y `ADMIN_PASSWORD` están en el `.env` (no se duplica si ya existe).
Más administradores: `php artisan admin:crear`.

## 2. Diagrama entidad–relación

Diseño conceptual (notación de Chen, editable): [DISENO_CONCEPTUAL_BD.excalidraw](DISENO_CONCEPTUAL_BD.excalidraw). Ábrelo en <https://excalidraw.com> (menú → Abrir) o con la extensión *Excalidraw* de VS Code.

```mermaid
erDiagram
    usuario ||--o| estudiante : "es"
    usuario ||--o| tutor : "es"
    usuario ||--o| administrador : "es"
    tutor ||--o| perfil_academico : "tiene"
    tutor ||--o{ curso : "dicta"
    categoria ||--o{ curso : "clasifica"
    curso ||--o{ temario : "contiene"
    temario ||--o{ recurso : "contiene"
    usuario ||--o{ inscripcion : "realiza"
    inscripcion ||--o{ curso_inscripcion : ""
    curso ||--o{ curso_inscripcion : ""
    curso_inscripcion ||--o| calificacion_resena : "se califica"
    calificacion_resena ||--o{ formulario : "contiene"
    estudiante ||--o{ solicitud_habilitacion : "envía"
    administrador ||--o{ solicitud_habilitacion : "revisa"
    solicitud_habilitacion ||--o{ documento_solicitud : "contiene"
    usuario ||--o{ notificacion_usuario : ""
    notificacion ||--o{ notificacion_usuario : ""
```

## 3. Tablas

**(+)** = columna o regla agregada al script porque la exige una funcionalidad implementada.

| Tabla | Columnas |
|---|---|
| usuario | id_usuario PK identity, nombres v100, apellidos v100, correo v150 único, contrasena v255 (hash bcrypt), telefono v20, facultad v100, tipo_registro v30 (`ESTUDIANTE`/`DOCENTE`/`AUXILIAR`, `ADMINISTRADOR` solo admins), **activo (+)**; **(+)** foto_perfil v255, registro_auxiliar v30 único, codigo_docente v30 único, **id_carrera FK→carrera (CU31)**. Teléfono, foto y nombres se editan en Mi perfil; facultad + tipo_registro + registros se registran una sola vez (facultad NOT NULL = completado) |
| estudiante | id_estudiante PK/FK→usuario (cascade), registro v30 único (**(+)** anulable: se completa en Mi perfil; NULL para docentes) |
| tutor | id_tutor PK/FK→usuario (cascade), tipo_academico v30; **(+)** habilitado bool (false = rol retirado por el admin, conserva historial) |
| administrador | id_administrador PK/FK→usuario (cascade), cargo v100 |
| perfil_academico | id_perfil_academico PK, biografia, enlaces, conocimiento (text), id_tutor único FK→tutor |
| categoria | id_categoria PK, nombre v100 único |
| curso | id_curso PK, titulo v150, modalidad v20, cupos, es_gratuito, id_categoria FK, id_tutor FK→tutor; **(+)** descripcion, fecha_inicio, fecha_finalizacion, estado (`BORRADOR`/`PUBLICADO`/`CANCELADO`/`FINALIZADO`), motivo_cancelacion, fecha_cancelacion, portada v255 (imagen opcional en `storage/app/private/cursos/portadas`, se sirve por ruta autenticada). **(+)** titulo/modalidad/cupos/es_gratuito/id_categoria anulables mientras el curso es borrador |
| temario | PK (id_curso, id_temario identity), nombre v150, fecha, estado v20; cascade con curso; **(+)** estado `PENDIENTE`/`COMPLETADO` (CHECK, default PENDIENTE); **(+)** hora_inicio, hora_fin (time), lugar v255 (aula o enlace), recordatorio_enviado bool (CU26) |
| recurso | PK (id_recurso identity, id_temario, id_curso), nombre v150; FK (id_curso,id_temario)→temario cascade; **(+)** enlace v255 (material como enlace http/https) |
| inscripcion | id_inscripcion PK, fecha, estado bool (true activa), motivo_cancelacion v500, id_usuario FK→usuario |
| curso_inscripcion | PK (id_inscripcion, id_curso), estado v20: `activa`, `asistio` (tutor registró asistencia), `confirmada` (estudiante confirmó), `cancelada`, `eliminada` (retirado por tutor) |
| calificacion_resena | id_calificacion PK, puntuacion (1–5 **(+)**), fecha, comentario, único (id_inscripcion,id_curso) FK→curso_inscripcion |
| formulario | id_formulario PK, titulo v150, preguntas text, id_calificacion FK cascade; **(+)** único por id_calificacion; preguntas guarda JSON [{clave, pregunta, tipo, respuesta}] |
| solicitud_habilitacion | id_solicitud PK, estado v20 (`pendiente`/`aprobada`/`rechazada`), fecha, comentario_rechazo, id_administrador FK, id_estudiante FK; **(+)** tipo_academico, codigo; **(+)** fecha_revision timestamp nullable (fecha de aprobación/rechazo, reporte "embudo de tutores"); **(+)** índice único parcial (id_estudiante) WHERE estado = `pendiente` (una sola solicitud pendiente por estudiante) |
| documento_solicitud | id_documento PK, nombre v150 (tipo de documento), ruta v500 (PDF en `storage/app/private`), id_solicitud FK cascade |
| notificacion | id_notificacion PK, mensaje v500, fecha, estado bool (false = no leída); **(+)** titulo v150, enlace v255 (ruta interna). Una notificación por destinatario; estado = leída |
| notificacion_usuario | PK (id_usuario, id_notificacion), ambas FK cascade |
| **restablecimiento_clave (+)** | correo v150 PK, token_hash v64 (SHA-256 del token), creado_en. CU24: un token vigente por correo, 60 min, un solo uso |
| **certificado (+)** | id_certificado PK identity, codigo v20 único (`UAGRM-XXXX-XXXX`), fecha_emision, (id_inscripcion, id_curso) único FK→curso_inscripcion cascade. CU25 |
| **configuracion (+)** | clave v60 PK, valor v500, actualizado_en. Configuración administrable; `logo` = ruta del logo institucional en `storage/app/private/sistema` |
| **horario_academico (+)** | id_horario PK identity, id_usuario FK→usuario cascade, dia_semana smallint CHECK 1–6 (lunes–sábado), hora_inicio/hora_fin time CHECK fin > inicio, tipo v15 CHECK (CLASE, TRABAJO, LABORATORIO, OTRO), descripcion v100, origen v10 CHECK (MANUAL, BOLETA), creado_en; índice (id_usuario, dia_semana). CU29–CU30: horario semanal y recomendaciones. Los bloques de un usuario no se superponen (regla validada en `ManageAcademicSchedule`) |
| **facultad (+)** | id_facultad PK identity, nombre v150 UNIQUE, sigla v15, activo bool (default true), creado_en. CU31: catálogo administrable; la migración siembra las 12 facultades de la UAGRM. `usuario.facultad` guarda el nombre y se actualiza al renombrar |
| **carrera (+)** | id_carrera PK identity, id_facultad FK→facultad restrict, nombre v150, codigo v20, activo bool, creado_en; UNIQUE (id_facultad, nombre). CU31: una carrera siempre pertenece a una facultad |
| **horario_curso (+)** | id_horario_curso PK identity, id_curso FK→curso cascade, dia_semana smallint CHECK 1–7 (lunes–domingo), hora_inicio/hora_fin time CHECK fin > inicio; UNIQUE (id_curso, dia_semana, hora_inicio). Horario semanal de la tutoría (reemplaza el horario por tema). `curso.lugar` v255 (+): aula o enlace de todas las sesiones |
| **sesion_curso (+, vista)** | Cada fecha entre `fecha_inicio` y `fecha_finalizacion` del curso cuyo día de la semana coincide con un bloque de `horario_curso` (`generate_series`). Alimenta el calendario, los recordatorios y las recomendaciones (CU26, CU30) |
| **recordatorio_sesion (+)** | PK (id_curso FK→curso cascade, fecha), enviado_en. Sesiones ya recordadas (CU26). Las columnas antiguas `temario.hora_inicio`, `hora_fin`, `lugar` y `recordatorio_enviado` se conservan sin uso (datos migrados) |
| **reporte_resena (+)** | id_reporte PK identity, id_calificacion FK→calificacion_resena cascade UNIQUE, id_tutor FK→usuario, motivo v300, estado v15 CHECK (PENDIENTE, ELIMINADO, DESESTIMADO), creado_en, revisado_por FK→usuario, revisado_en. CU32. `calificacion_resena.comentario_oculto` bool (+): comentario silenciado por el tutor |

**(+) Búsqueda y recomendación (100033)** — sin tablas nuevas:

- Extensiones `unaccent` y `pg_trgm` (vienen con PostgreSQL; "trusted", no requieren superusuario). Si el servidor no las permite, la migración no falla y el buscador vuelve a `ILIKE`.
- Función `f_unaccent(text)` IMMUTABLE (envoltorio de `unaccent`) y configuración de texto completo `es_unaccent` (español + sin tildes).
- El documento de búsqueda se calcula en la consulta: título (peso A), categoría + temas del temario (B), descripción (C). Con decenas de miles de tutorías convendría una columna `tsvector` con índice GIN.
- Las similitudes del filtrado colaborativo se calculan en el momento sobre `curso_inscripcion` (estado `activa`/`asistio`/`confirmada`); con mucho volumen pasarían a una vista materializada.

**(+) Búsqueda semántica (100034)**:

| Tabla | Columnas |
|---|---|
| **curso_embedding (+)** | id_curso PK FK→curso cascade, modelo v100, huella char(64) (SHA-256 de modelo + texto indexado), dimension smallint, vector jsonb (arreglo de floats), actualizado_en. Dato derivado: lo llena `php artisan tutorias:indexar` con Ollama y se puede regenerar. No requiere pgvector; la similitud coseno se calcula en PHP (suficiente para cientos o pocos miles de tutorías). |

**(+) Avisos push (100035)**:

| Tabla | Columnas |
|---|---|
| **suscripcion_push (+)** | id_suscripcion PK identity, id_usuario FK→usuario cascade (índice), endpoint v1000 UNIQUE (URL del servicio push del navegador; solo FCM, Mozilla, Windows o Apple), p256dh v255 y auth v100 (claves del navegador para cifrar; `auth` también identifica al dispositivo cuando el service worker pide la última notificación), agente v255, creado_en, ultimo_envio. Se borra sola cuando el servicio push la da por vencida. |

## 4. Reglas de negocio reflejadas en datos

- Un usuario puede ser estudiante y tutor; el administrador es independiente.
- Solo se reseña con participación verificada (`curso_inscripcion.estado` en `asistio`/`confirmada`).
- No se procesan pagos: `es_gratuito` es informativo.
- Cancelar no borra registros: se cambia el estado y se guarda el motivo.
