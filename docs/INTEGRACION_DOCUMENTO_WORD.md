# Guía para actualizar el documento del proyecto (Word)

Documento base: `PROYECTO_TUTORIAS_UAGRM.docx` (Taller de Grado). Esta guía indica **en qué
capítulo y sección** agregar cada funcionalidad implementada después del documento original, con
el texto listo para copiar en el mismo formato de tus tablas.

**Cómo usarla**
1. Recorre la [tabla de ubicación rápida](#0-tabla-de-ubicación-rápida) y ve sección por sección.
2. Copia el texto de cada bloque en el Word y aplica el estilo de tablas que ya usas.
3. Los diagramas están en **PlantUML**: pega el código en <https://www.plantuml.com/plantuml> (o en
   la extensión PlantUML de VS Code), exporta a PNG e insértalo como Figura.
4. Al final, actualiza la **Tabla de contenido**, el **Índice de tablas** y el **Índice de figuras**
   (clic derecho → *Actualizar campos → Actualizar toda la tabla*).

> La numeración de Tablas y Figuras que aparece aquí es orientativa. Usa *Referencias → Insertar
> título* para que Word renumere todo automáticamente.

---

## 0. Tabla de ubicación rápida

| Funcionalidad | Nuevo RF / CU | Capítulos del Word que se modifican |
|---|---|---|
| Recuperar contraseña por correo | **RF24 / CU24** | 1.6.1, 1.6.3, 1.7.1, 4.2.2, 4.3.1, 4.3.2, 4.3.4, 5.4.24, 5.5, 6.1.3, 6.2.24, 7.2, 7.3, 7.4.24, 7.5 |
| Certificado de participación (PDF) | **RF25 / CU25** | 1.6.1, 4.2.2, 4.2.6, 4.3.1, 4.3.4, 5.4.25, 5.5, 6.2.25, 7.2, 7.3, 7.4.25, 7.5 |
| Calendario de sesiones y recordatorios | **RF26 / CU26** | 1.6.1, 1.6.3, 4.2.2, 4.2.6, 4.3.1, 4.3.4, 5.4.26, 5.5, 6.2.26, 7.2, 7.3, 7.4.26, 7.5 |
| Panel de inicio por rol | **RF27 / CU27** | 1.6.1, 4.2.2, 4.3.1, 5.4.27, 5.5, 6.2.27, 7.4.27, 7.5 |
| Logo y fondo del login configurables | **RF28 / CU28** | 1.6.1, 4.2.2, 4.3.1, 4.3.4, 5.4.28, 5.5, 6.2.28, 7.3, 7.4.28, 7.5 |
| Horario académico (manual o importando la boleta PDF) | **RF29 / CU29** | 1.6.1, 1.6.3, 1.7.1, 4.2.2, 4.2.6, 4.3.1, 4.3.2, 4.3.4, 5.4.29, 5.5, 6.1.3, 6.2.29, 7.2, 7.3, 7.4.29, 7.5 |
| Recomendación de tutorías según el horario | **RF30 / CU30** | 1.6.1, 4.2.2, 4.3.1, 5.4.30, 5.5, 6.1.3, 6.2.30, 7.2, 7.4.30, 7.5; amplía CU11, CU13 y CU26 |
| Portada de la tutoría | Amplía **RF09 / CU07** | 4.3.1 (RF09), 5.4.7, 7.3 (curso), 7.5 |
| Perfil público del tutor y contacto por WhatsApp | Amplía **RF15 / CU13** y **CU14** | 4.3.1 (RF15), 5.4.13, 5.4.14, 7.5 |
| Horario y lugar de cada tema | Amplía **RF08 / CU08** | 4.3.1 (RF08), 5.4.8, 7.3 (temario) |
| Reportes con periodo, CSV e impresión | Amplía **RF22–RF23 / CU22–CU23** | 5.4.22, 5.4.23, 7.5 |
| Pruebas automatizadas y despliegue | — | **Capítulo nuevo** "Implementación, pruebas y despliegue" (antes de Bibliografía) |

---

## 1. Capítulo 1: Perfil de Proyecto

### 1.6.1 Funciones Principales — agregar al final de la lista

- **Recuperación de contraseña:** el usuario que olvida su contraseña recibe en su correo un enlace
  temporal (60 minutos, de un solo uso) para crear una nueva.
- **Certificado de participación:** el estudiante que confirmó su participación en una tutoría
  finalizada descarga un certificado en PDF con código de verificación público.
- **Calendario de sesiones:** estudiantes y tutores visualizan en un calendario semanal las sesiones
  de sus tutorías (fecha, hora y lugar o enlace) y reciben recordatorios automáticos 24 horas antes.
- **Panel de inicio por rol:** cada usuario ve al ingresar un resumen de sus pendientes (sesiones
  próximas, participaciones por confirmar, tutores por calificar, solicitudes por revisar, etc.).
- **Identidad visual configurable:** el administrador sube el logo institucional y la foto de fondo
  de la pantalla de inicio de sesión.
- **Perfil público del tutor, portada de tutorías y contacto directo** con el tutor por WhatsApp
  una vez realizada la inscripción.
- **Horario académico:** estudiantes y tutores registran sus clases y actividades semanales (lunes a
  sábado) a mano o importando la boleta de inscripción en PDF del sistema de la UAGRM.
- **Recomendaciones según el horario:** al buscar tutorías, el estudiante ve primero las que no
  chocan con sus clases; cada tutoría indica cuántas de sus sesiones encajan en sus horas libres, y
  el tutor recibe un aviso si programa una sesión sobre su propio horario de clases.

### 1.6.3 Limitaciones y Restricciones — agregar

- El envío de correos (recuperación de contraseña) depende de un servicio SMTP externo (por ejemplo,
  Gmail con contraseña de aplicación); sin él, los correos solo se registran en el log del servidor.
- El certificado se genera como documento imprimible y se descarga en PDF mediante la función
  "Guardar como PDF" del navegador.
- Los recordatorios de sesiones son notificaciones internas del sistema y requieren que el
  programador de tareas (cron) esté activo en el servidor.
- La importación del horario reconoce el formato actual de la boleta de inscripción web de la UAGRM
  (tabla HORARIO × Lun–Sab). Si la universidad cambia ese formato, el horario puede cargarse a mano.
  Solo se leen día, hora y sigla de la materia; el PDF no se almacena.
- Solo se recomiendan tutorías cuyo tutor definió la hora de inicio y de fin de sus sesiones; las
  tutorías con horario flexible aparecen en el catálogo sin indicador de compatibilidad.

### 1.7.1 Software y Herramientas (Tabla 1) — agregar filas

| Software / Herramienta | Uso en el proyecto |
|---|---|
| Servicio SMTP (Gmail / Brevo) | Envío de correos de recuperación de contraseña |
| Cron (Linux) + Laravel Scheduler | Ejecución horaria de los recordatorios de sesiones |
| PHPUnit | Pruebas unitarias y de integración automatizadas |
| smalot/pdfparser (librería PHP) | Lectura del texto y su posición en la boleta de inscripción PDF |

---

## 2. Capítulo 4: Especificación de Requisitos (IEEE 830)

### 4.2.2 Funciones del Producto — agregar

Agrega estas funciones en el grupo de cada actor:
- **Todos los usuarios:** recuperar contraseña; ver el panel de inicio.
- **Estudiante:** descargar certificado de participación; ver calendario de sesiones; ver el perfil
  público del tutor; contactar al tutor después de inscribirse; registrar o importar su horario
  académico; ver tutorías recomendadas según su horario.
- **Tutor:** asignar horario y lugar a las sesiones; subir portada a sus tutorías; ver su calendario;
  registrar su horario académico y recibir avisos de choque al programar sesiones.
- **Administrador:** configurar logo y fondo del inicio de sesión.
- **Visitante (sin cuenta):** verificar la autenticidad de un certificado mediante su código.

> Si en 4.2.3 (Características de los usuarios) listas actores, agrega **Visitante**: cualquier
> persona sin cuenta que verifica un certificado.

### 4.2.6 Modelo de Dominio — agregar al diagrama (Figura 7)

- **Certificado** (código, fecha de emisión) asociado 1 a 1 con una **Inscripción-Curso** confirmada.
- **RestablecimientoClave** (correo, token cifrado, fecha) asociado a **Usuario**.
- **Configuración** (clave, valor): logo y fondo del login.
- En **Temario**: hora de inicio, hora de fin, lugar y si ya se envió el recordatorio.
- En **Curso**: portada.
- **HorarioAcademico** (día de la semana, hora de inicio, hora de fin, tipo, descripción, origen)
  asociado a **Usuario** (0..* bloques por usuario).

```plantuml
@startuml
hide methods
class Usuario
class HorarioAcademico { dia_semana\nhora_inicio\nhora_fin\ntipo\ndescripcion\norigen }
Usuario "1" -- "0..*" HorarioAcademico
class Curso { portada }
class Temario { fecha\nhora_inicio\nhora_fin\nlugar\nrecordatorio_enviado }
class CursoInscripcion { estado }
class Certificado { codigo\nfecha_emision }
class RestablecimientoClave { correo\ntoken_hash\ncreado_en }
class Configuracion { clave\nvalor }
Curso "1" -- "1..*" Temario
CursoInscripcion "1" -- "0..1" Certificado
Usuario "1" -- "0..1" RestablecimientoClave
@enduml
```

### 4.3.1 Requisitos Funcionales

#### a) Tabla 6 "Requisitos funcionales" — agregar filas

| ID | Descripción | Prioridad |
|---|---|---|
| RF24 | El sistema deberá permitir a los usuarios recuperar su contraseña mediante un enlace temporal enviado a su correo electrónico. | Esencial |
| RF25 | El sistema deberá emitir un certificado de participación a los estudiantes que confirmaron su participación en una tutoría finalizada y permitir verificar su autenticidad mediante un código. | Importante |
| RF26 | El sistema deberá mostrar a estudiantes y tutores un calendario con las sesiones de sus tutorías y enviar recordatorios automáticos antes de cada sesión. | Importante |
| RF27 | El sistema deberá mostrar a cada usuario un panel de inicio con el resumen de sus actividades y pendientes según su rol. | Importante |
| RF28 | El sistema deberá permitir al administrador configurar el logo institucional y la imagen de fondo de la pantalla de inicio de sesión. | Deseable |
| RF29 | El sistema deberá permitir a estudiantes y tutores registrar su horario académico semanal, de forma manual o importando la boleta de inscripción en PDF. | Importante |
| RF30 | El sistema deberá recomendar al estudiante las tutorías cuyas sesiones no se cruzan con su horario académico e indicar la compatibilidad de cada tutoría. | Importante |

#### b) Ampliar la descripción de requisitos existentes

- **RF08 (temarios):** agregar al final: "…incluyendo, para cada tema, la fecha, la hora de inicio y
  de fin y el lugar de la sesión (aula o enlace de videoconferencia)."
- **RF09 (publicar curso):** agregar: "…y una imagen de portada opcional que se muestra en el catálogo."
- **RF15 (detalles del curso):** agregar: "…incluido el perfil público del tutor (biografía,
  conocimientos, valoración, reseñas y tutorías disponibles). Una vez inscrito, el estudiante
  visualiza el teléfono del tutor y un acceso directo a WhatsApp para contactarlo."
- **RF22 y RF23 (reportes):** agregar: "…con filtro por periodo, exportación a CSV e impresión."

#### c) Tablas de especificación (mismo formato que la Tabla 7, "Especificación del requisito funcional RF-01")

Ubícalas después de la Tabla 29 (RF-23), cada una seguida de su diagrama de actividades.

**Tabla 30 — Especificación del requisito funcional RF-24**

| Campo | Contenido |
|---|---|
| Identificador | RF24 |
| Prioridad | Esencial |
| Nombre | Recuperación de contraseña |
| Descripción | El sistema deberá permitir a los usuarios recuperar su contraseña mediante un enlace temporal enviado a su correo electrónico. |
| Usuarios | Estudiante, tutor, administrador |
| Usuario iniciador | Usuario registrado sin sesión iniciada |
| Precondición | El usuario tiene una cuenta activa registrada con su correo electrónico. |
| Proceso | 1. El usuario selecciona "¿Olvidaste tu contraseña?" en el inicio de sesión. 2. Ingresa su correo electrónico. 3. El sistema verifica la cuenta y genera un token aleatorio de un solo uso, válido por 60 minutos, del que almacena solo su hash. 4. El sistema envía un correo con el enlace de restablecimiento. 5. El usuario abre el enlace e ingresa la nueva contraseña dos veces. 6. El sistema valida el token y la contraseña (mínimo 8 caracteres) y la guarda cifrada con bcrypt. 7. El sistema elimina el token y redirige al inicio de sesión. |
| Postcondición | La contraseña del usuario queda actualizada y el enlace utilizado deja de ser válido. |
| Excepciones | 1. El correo no está registrado: se muestra el mismo mensaje de confirmación, sin revelar si la cuenta existe. 2. Se solicita más de un enlace por minuto: no se reenvía. 3. El enlace venció o ya fue usado. 4. Las contraseñas no coinciden o son muy cortas. 5. Falla el servicio de correo. |

**Tabla 31 — Especificación del requisito funcional RF-25**

| Campo | Contenido |
|---|---|
| Identificador | RF25 |
| Prioridad | Importante |
| Nombre | Certificado de participación |
| Descripción | El sistema deberá emitir un certificado de participación a los estudiantes que confirmaron su participación en una tutoría finalizada y permitir verificar su autenticidad mediante un código. |
| Usuarios | Estudiante, visitante |
| Usuario iniciador | Estudiante |
| Precondición | El estudiante confirmó su participación (asistencia registrada por el tutor y confirmada por el estudiante) y el tutor finalizó la tutoría. |
| Proceso | 1. El estudiante ingresa a "Mis inscripciones". 2. Selecciona "Descargar certificado" en la tutoría finalizada. 3. El sistema verifica los requisitos. 4. El sistema genera el certificado con un código único (UAGRM-XXXX-XXXX), o reutiliza el ya emitido. 5. El sistema muestra el certificado imprimible. 6. El estudiante lo descarga en PDF. 7. Cualquier persona puede verificarlo ingresando el código en la página pública de verificación. |
| Postcondición | El certificado queda registrado y es verificable públicamente. |
| Excepciones | 1. El estudiante no confirmó su participación. 2. La tutoría aún no está finalizada. 3. El estudiante no está inscrito en la tutoría. 4. El código ingresado para verificar no existe. |

**Tabla 32 — Especificación del requisito funcional RF-26**

| Campo | Contenido |
|---|---|
| Identificador | RF26 |
| Prioridad | Importante |
| Nombre | Calendario de sesiones y recordatorios |
| Descripción | El sistema deberá mostrar a estudiantes y tutores un calendario con las sesiones de sus tutorías y enviar recordatorios automáticos antes de cada sesión. |
| Usuarios | Estudiante, tutor |
| Usuario iniciador | Tutor (programa la sesión); sistema (envía los recordatorios) |
| Precondición | La tutoría está publicada y el tema tiene fecha asignada. |
| Proceso | 1. El tutor asigna a cada tema la hora de inicio, la hora de fin y el lugar (aula o enlace). 2. El sistema valida el horario. 3. Estudiantes inscritos y tutor visualizan las sesiones en "Mi calendario" (vista semanal) y en el panel de inicio. 4. Cada hora, el programador de tareas busca las sesiones de las próximas 24 horas. 5. El sistema notifica a los inscritos y al tutor y marca la sesión como recordada. |
| Postcondición | Las sesiones quedan visibles en el calendario y cada sesión se recuerda una sola vez (se vuelve a recordar si cambia la fecha). |
| Excepciones | 1. Hora con formato inválido o hora de fin anterior a la de inicio. 2. Enlace con un protocolo distinto de http/https. 3. La tutoría está cancelada o finalizada (solo lectura). 4. El tema no tiene fecha, por lo que no aparece en el calendario. |

**Tabla 33 — Especificación del requisito funcional RF-27**

| Campo | Contenido |
|---|---|
| Identificador | RF27 |
| Prioridad | Importante |
| Nombre | Panel de inicio por rol |
| Descripción | El sistema deberá mostrar a cada usuario un panel de inicio con el resumen de sus actividades y pendientes según su rol. |
| Usuarios | Estudiante, tutor, administrador |
| Usuario iniciador | Usuario autenticado |
| Precondición | El usuario inició sesión. |
| Proceso | 1. El usuario ingresa al sistema. 2. El sistema identifica sus roles. 3. Calcula los indicadores: **estudiante** (inscripciones vigentes, participaciones por confirmar, tutores por calificar, certificados disponibles); **tutor** (tutorías publicadas, inscritos, asistencias por registrar, valoración); **administrador** (solicitudes pendientes, usuarios activos, tutorías publicadas, inscripciones del mes). 4. Muestra las próximas sesiones de los 14 días siguientes. 5. Cada indicador enlaza al módulo correspondiente. |
| Postcondición | El usuario visualiza sus pendientes, sin modificar información. |
| Excepciones | 1. No hay información registrada: se muestran los indicadores en cero y un mensaje informativo. |

**Tabla 34 — Especificación del requisito funcional RF-28**

| Campo | Contenido |
|---|---|
| Identificador | RF28 |
| Prioridad | Deseable |
| Nombre | Configuración de identidad visual |
| Descripción | El sistema deberá permitir al administrador configurar el logo institucional y la imagen de fondo de la pantalla de inicio de sesión. |
| Usuarios | Administrador |
| Usuario iniciador | Administrador |
| Precondición | El administrador inició sesión. |
| Proceso | 1. El administrador ingresa a "Logo y fondo". 2. Selecciona la imagen (PNG, JPG o WEBP). 3. El sistema muestra una vista previa. 4. El administrador guarda. 5. El sistema valida el contenido real del archivo, la almacena en el disco privado y reemplaza la anterior. 6. El logo se muestra en el inicio de sesión, el registro y el menú lateral; el fondo, detrás del formulario de inicio de sesión. |
| Postcondición | La identidad visual queda actualizada para todos los usuarios. |
| Excepciones | 1. Formato no permitido (incluido SVG, por seguridad). 2. La imagen supera el tamaño máximo (2 MB el logo, 5 MB el fondo). 3. El usuario no es administrador. |

**Tabla 35 — Especificación del requisito funcional RF-29**

| Campo | Contenido |
|---|---|
| Identificador | RF29 |
| Prioridad | Importante |
| Nombre | Gestión del horario académico |
| Descripción | El sistema deberá permitir a estudiantes y tutores registrar su horario académico semanal, de forma manual o importando la boleta de inscripción en PDF. |
| Usuarios | Estudiante, tutor |
| Usuario iniciador | Estudiante o tutor |
| Precondición | El usuario inició sesión con rol de estudiante o tutor. |
| Proceso | **Manual:** 1. El usuario ingresa a "Mi horario académico". 2. Selecciona "Agregar bloque" o el "+" de un día. 3. Ingresa día (lunes a sábado), hora de inicio, hora de fin, tipo (clase, laboratorio, trabajo u otro) y descripción. 4. El sistema valida las horas (entre 06:00 y 23:59, fin posterior al inicio) y que no se cruce con otro bloque. 5. El bloque se muestra en la cuadrícula semanal; puede editarse o eliminarse. **Importación:** 1. El usuario sube la boleta de inscripción en PDF. 2. El sistema lee la tabla de horario según la posición de cada texto, identifica día, hora y sigla de cada materia y agrupa los periodos consecutivos de la misma materia. 3. Muestra una vista previa. 4. El usuario quita los bloques que no desea y confirma. 5. El sistema reemplaza la importación anterior, conserva los bloques manuales y omite (e informa) los bloques importados que se cruzan con ellos. |
| Postcondición | El horario académico del usuario queda registrado y se refleja en "Mi calendario". |
| Excepciones | 1. Bloque superpuesto con otro. 2. Día fuera de lunes a sábado u horas inválidas. 3. El archivo no es PDF, supera 2 MB o no contiene la tabla de horario. 4. El usuario es administrador (no tiene horario académico). 5. Se supera el máximo de 60 bloques. |

**Tabla 36 — Especificación del requisito funcional RF-30**

| Campo | Contenido |
|---|---|
| Identificador | RF30 |
| Prioridad | Importante |
| Nombre | Recomendación de tutorías según el horario |
| Descripción | El sistema deberá recomendar al estudiante las tutorías cuyas sesiones no se cruzan con su horario académico e indicar la compatibilidad de cada tutoría. |
| Usuarios | Estudiante, tutor |
| Usuario iniciador | Estudiante (al buscar tutorías); tutor (al programar una sesión) |
| Precondición | El usuario tiene horario académico registrado (RF29) y existen tutorías publicadas con sesiones que tienen fecha, hora de inicio y hora de fin (RF26). |
| Proceso | 1. El estudiante ingresa a "Buscar tutorías". 2. El sistema obtiene las sesiones futuras de las tutorías publicadas, excepto aquellas en las que ya está inscrito o que dicta. 3. Para cada sesión determina si se cruza con algún bloque del mismo día de la semana (inicio de la sesión < fin del bloque y inicio del bloque < fin de la sesión). 4. Calcula la compatibilidad (sesiones sin choque / sesiones con horario). 5. Muestra primero la sección "Recomendadas para tu horario" con las tutorías 100 % compatibles, ordenadas por la sesión más próxima. 6. En cada tarjeta indica "Encaja en tu horario" o "N de M sesiones encajan", y permite filtrar "Solo compatibles con mi horario". 7. En el detalle de la tutoría lista las sesiones que chocan y con qué clase. 8. En "Mi horario académico" dibuja en amarillo las sesiones compatibles de los próximos 7 días. 9. Al tutor que programa una sesión sobre su horario de clases se le muestra un aviso (sin bloquear el guardado). |
| Postcondición | El estudiante visualiza las tutorías ordenadas por compatibilidad, sin modificar información. |
| Excepciones | 1. El usuario no tiene horario: se muestra una invitación a registrarlo. 2. Ninguna tutoría encaja por completo: se informa y se muestra el catálogo con su compatibilidad. 3. Tutorías sin horario definido: no se evalúan ni se recomiendan. |

#### d) Diagramas de actividades (Figuras 31 a 37)

**Figura 31 — Diagrama de Actividades RF24**
```plantuml
@startuml
|Usuario|
start
:Selecciona "¿Olvidaste tu contraseña?";
:Ingresa su correo;
|Sistema|
if (¿Cuenta activa y sin solicitud en el último minuto?) then (sí)
  :Genera token y guarda su hash;
  :Envía correo con el enlace (60 min);
endif
:Muestra mensaje genérico de envío;
|Usuario|
:Abre el enlace del correo;
:Ingresa la contraseña nueva dos veces;
|Sistema|
if (¿Token válido, vigente y contraseña correcta?) then (sí)
  :Guarda la contraseña con hash bcrypt;
  :Elimina el token;
  :Redirige al inicio de sesión;
else (no)
  :Muestra el error;
endif
stop
@enduml
```

**Figura 32 — Diagrama de Actividades RF25**
```plantuml
@startuml
|Estudiante|
start
:Abre "Mis inscripciones";
:Selecciona "Descargar certificado";
|Sistema|
if (¿Participación confirmada y tutoría finalizada?) then (sí)
  if (¿Ya existe certificado?) then (no)
    :Genera código único UAGRM-XXXX-XXXX;
    :Registra el certificado;
  endif
  :Muestra el certificado imprimible;
  |Estudiante|
  :Descarga el PDF;
else (no)
  |Sistema|
  :Informa el requisito faltante;
endif
stop
@enduml
```

**Figura 33 — Diagrama de Actividades RF26**
```plantuml
@startuml
|Tutor|
start
:Asigna fecha, horario y lugar al tema;
|Sistema|
if (¿Horario válido?) then (sí)
  :Guarda el horario y reinicia el recordatorio;
else (no)
  :Muestra el error;
  stop
endif
|Sistema (cada hora)|
:Busca las sesiones de las próximas 24 h no recordadas;
:Notifica a los inscritos y al tutor;
:Marca la sesión como recordada;
|Estudiante|
:Ve la sesión en "Mi calendario" y en el panel de inicio;
stop
@enduml
```

**Figura 34 — Diagrama de Actividades RF27**
```plantuml
@startuml
|Usuario|
start
:Inicia sesión;
|Sistema|
:Identifica sus roles;
fork
  :Indicadores de estudiante;
fork again
  :Indicadores de tutor;
fork again
  :Indicadores de administrador;
end fork
:Obtiene las próximas sesiones (14 días);
:Muestra el panel de inicio;
|Usuario|
:Accede a un pendiente desde su indicador;
stop
@enduml
```

**Figura 35 — Diagrama de Actividades RF28**
```plantuml
@startuml
|Administrador|
start
:Abre "Logo y fondo";
:Selecciona la imagen;
|Sistema|
:Muestra la vista previa;
|Administrador|
:Guarda;
|Sistema|
if (¿PNG/JPG/WEBP dentro del tamaño máximo?) then (sí)
  :Almacena la nueva imagen y elimina la anterior;
  :Actualiza el login, el registro y el menú;
else (no)
  :Muestra el error;
endif
stop
@enduml
```

**Figura 36 — Diagrama de Actividades RF29**
```plantuml
@startuml
|Usuario|
start
:Abre "Mi horario académico";
if (¿Cómo carga el horario?) then (manual)
  :Ingresa día, horas, tipo y descripción;
  |Sistema|
  if (¿Horas válidas y sin cruce?) then (sí)
    :Guarda el bloque;
  else (no)
    :Muestra el error;
  endif
else (boleta PDF)
  |Usuario|
  :Sube la boleta de inscripción;
  |Sistema|
  if (¿PDF con tabla de horario?) then (sí)
    :Lee día, hora y sigla por posición;
    :Agrupa periodos consecutivos;
    :Muestra la vista previa;
    |Usuario|
    :Quita bloques no deseados y confirma;
    |Sistema|
    :Reemplaza la importación anterior;
    :Omite los bloques que chocan con los manuales;
  else (no)
    :Muestra el error;
  endif
endif
:Actualiza la cuadrícula semanal;
stop
@enduml
```

**Figura 37 — Diagrama de Actividades RF30**
```plantuml
@startuml
|Estudiante|
start
:Abre "Buscar tutorías";
|Sistema|
if (¿Tiene horario académico?) then (sí)
  :Obtiene las sesiones futuras con hora\n(excluye inscritas y propias);
  :Compara cada sesión con los bloques\ndel mismo día de la semana;
  :Calcula la compatibilidad por tutoría;
  :Muestra "Recomendadas para tu horario"\n(100 % compatibles);
  :Marca cada tarjeta con su compatibilidad;
else (no)
  :Invita a registrar el horario;
endif
|Estudiante|
:Abre el detalle de una tutoría;
|Sistema|
:Lista las sesiones que chocan y con qué clase;
stop
@enduml
```

### 4.3.2 Requisitos No Funcionales — agregar a RNF de Seguridad

- Las contraseñas se almacenan con hash **bcrypt** y nunca en texto plano. Los tokens de recuperación
  se guardan como hash SHA-256, vencen a los 60 minutos y son de un solo uso.
- El formulario de recuperación no revela si un correo está registrado y limita las solicitudes
  a una por minuto por cuenta.
- Las imágenes subidas se validan por su contenido real y se almacenan en un disco privado; no se
  aceptan SVG.
- Los enlaces de sesión solo admiten los protocolos http/https.
- La boleta de inscripción se procesa en memoria: solo se extraen día, hora y sigla de cada materia,
  el archivo temporal se elimina de inmediato y no se guardan el nombre ni el registro universitario.

### 4.3.4 Requisitos de Base de Datos — agregar

- Tabla `restablecimiento_clave`: un token vigente por correo.
- Tabla `certificado`: un certificado por inscripción, con código único.
- Tabla `configuracion`: parámetros administrables del sistema (logo y fondo).
- Tabla `horario_academico`: bloques semanales de cada usuario, con restricciones CHECK de día
  (1 a 6), horas (fin > inicio), tipo y origen (MANUAL o BOLETA).
- Columnas nuevas: `curso.portada`; `temario.hora_inicio`, `hora_fin`, `lugar`, `recordatorio_enviado`.

---

## 3. Capítulo 5: Captura de requisitos

### 5.4 Detalles de Casos de Uso — agregar después de 5.4.23 (formato de la Tabla 53)

**5.4.24 CU24 Recuperar contraseña** · *Tabla — Detalle CU24 Recuperar contraseña*

| Campo | Contenido |
|---|---|
| Caso de Uso | CU24 Recuperar contraseña |
| Propósito | Permitir que el usuario recupere el acceso a su cuenta cuando olvida su contraseña. |
| Descripción | El usuario solicita un enlace a su correo y, desde él, crea una nueva contraseña. |
| Actores | Estudiante, tutor, administrador |
| Actor Iniciador | Usuario sin sesión |
| Precondición | Contar con una cuenta activa registrada con su correo. |
| Proceso | 1. Seleccionar "¿Olvidaste tu contraseña?". 2. Ingresar el correo. 3. Recibir el correo con el enlace. 4. Abrir el enlace. 5. Ingresar y confirmar la nueva contraseña. 6. Iniciar sesión con la nueva contraseña. |
| Postcondición | Contraseña actualizada y enlace invalidado. |
| Excepciones | Enlace vencido o ya usado; contraseñas que no coinciden; correo no registrado (mensaje genérico). |

**5.4.25 CU25 Obtener certificado de participación** · *Tabla — Detalle CU25*

| Campo | Contenido |
|---|---|
| Caso de Uso | CU25 Obtener certificado de participación |
| Propósito | Acreditar la participación del estudiante en una tutoría finalizada. |
| Descripción | El estudiante descarga un certificado en PDF con código de verificación; cualquier persona puede verificarlo. |
| Actores | Estudiante, visitante |
| Actor Iniciador | Estudiante |
| Precondición | Participación confirmada (CU14) y tutoría finalizada por el tutor (CU10). |
| Proceso | 1. Ingresar a "Mis inscripciones". 2. Seleccionar "Descargar certificado". 3. Visualizar el certificado. 4. Descargarlo en PDF. 5. (Visitante) Ingresar el código en la página de verificación. |
| Postcondición | Certificado emitido una sola vez y verificable públicamente. |
| Excepciones | Participación sin confirmar; tutoría no finalizada; código inexistente. |

**5.4.26 CU26 Gestionar calendario de sesiones** · *Tabla — Detalle CU26*

| Campo | Contenido |
|---|---|
| Caso de Uso | CU26 Gestionar calendario de sesiones |
| Propósito | Organizar las sesiones de las tutorías y recordarlas oportunamente. |
| Descripción | El tutor programa el horario y lugar de cada tema; estudiantes y tutor ven el calendario semanal y reciben recordatorios 24 horas antes. |
| Actores | Tutor, estudiante, sistema (programador de tareas) |
| Actor Iniciador | Tutor |
| Precondición | Tutoría publicada con temas que tienen fecha. |
| Proceso | 1. El tutor abre la tutoría y selecciona "Horario" en un tema. 2. Ingresa la hora de inicio y de fin y el lugar o enlace. 3. Guarda. 4. El estudiante y el tutor abren "Mi calendario". 5. El sistema envía los recordatorios automáticos. |
| Postcondición | Sesiones visibles en el calendario; recordatorio enviado una vez por sesión. |
| Excepciones | Horario inválido; enlace no http/https; tutoría cancelada o finalizada. |

**5.4.27 CU27 Visualizar panel de inicio** · *Tabla — Detalle CU27*

| Campo | Contenido |
|---|---|
| Caso de Uso | CU27 Visualizar panel de inicio |
| Propósito | Mostrar al usuario sus pendientes y accesos rápidos al ingresar. |
| Descripción | Indicadores según el rol y próximas sesiones. |
| Actores | Estudiante, tutor, administrador |
| Actor Iniciador | Usuario autenticado |
| Precondición | Sesión iniciada. |
| Proceso | 1. Iniciar sesión. 2. Visualizar los indicadores. 3. Seleccionar un indicador para ir al módulo correspondiente. |
| Postcondición | Ninguna (solo consulta). |
| Excepciones | Ninguna. |

**5.4.28 CU28 Configurar identidad visual** · *Tabla — Detalle CU28*

| Campo | Contenido |
|---|---|
| Caso de Uso | CU28 Configurar identidad visual |
| Propósito | Personalizar la imagen institucional del sistema. |
| Descripción | El administrador sube o quita el logo y la foto de fondo del inicio de sesión. |
| Actores | Administrador |
| Actor Iniciador | Administrador |
| Precondición | Sesión de administrador. |
| Proceso | 1. Ingresar a "Logo y fondo". 2. Seleccionar la imagen. 3. Revisar la vista previa. 4. Guardar o quitar. |
| Postcondición | Logo y fondo actualizados para todos los usuarios. |
| Excepciones | Formato o tamaño no permitido. |

**5.4.29 CU29 Gestionar horario académico** · *Tabla — Detalle CU29*

| Campo | Contenido |
|---|---|
| Caso de Uso | CU29 Gestionar horario académico |
| Propósito | Registrar las clases y actividades semanales fijas del usuario. |
| Descripción | El estudiante o tutor agrega, edita o elimina bloques de su horario (lunes a sábado) o los importa desde su boleta de inscripción en PDF. |
| Actores | Estudiante, tutor |
| Actor Iniciador | Estudiante o tutor |
| Precondición | Sesión iniciada con rol de estudiante o tutor. |
| Proceso | 1. Ingresar a "Mi horario académico". 2. Agregar un bloque (día, horas, tipo, descripción) o subir la boleta PDF. 3. (Boleta) Revisar la vista previa y quitar lo que no corresponda. 4. Guardar. 5. Editar o eliminar bloques desde la cuadrícula. |
| Postcondición | Horario registrado, visible en la cuadrícula y en "Mi calendario". |
| Excepciones | Bloques superpuestos; horas inválidas; PDF que no es una boleta; usuario administrador. |

**5.4.30 CU30 Recomendar tutorías según el horario** · *Tabla — Detalle CU30*

| Campo | Contenido |
|---|---|
| Caso de Uso | CU30 Recomendar tutorías según el horario |
| Propósito | Ayudar al estudiante a elegir tutorías a las que realmente puede asistir. |
| Descripción | El sistema compara las sesiones de las tutorías publicadas con el horario académico y muestra primero las que encajan en las horas libres. |
| Actores | Estudiante, tutor |
| Actor Iniciador | Estudiante |
| Precondición | Horario académico registrado (CU29) y tutorías con sesiones programadas (CU26). |
| Proceso | 1. Ingresar a "Buscar tutorías". 2. Visualizar "Recomendadas para tu horario". 3. Revisar la compatibilidad de cada tarjeta o filtrar "Solo compatibles con mi horario". 4. Abrir el detalle para ver qué sesiones chocan. 5. (Tutor) Al programar una sesión, recibir un aviso si choca con su horario. |
| Postcondición | Ninguna (consulta y recomendación). |
| Excepciones | Sin horario registrado (se invita a registrarlo); ninguna tutoría compatible. |

### Ampliaciones de casos de uso existentes (editar sus tablas)

- **5.4.7 CU07 Gestionar cursos:** en *Proceso*, agregar "Subir una imagen de portada (opcional)".
- **5.4.8 CU08 Gestionar temarios:** en *Proceso*, agregar "Asignar horario y lugar a cada tema" (ver CU26).
- **5.4.13 CU13 Visualizar detalles del curso:** en *Descripción*, agregar "portada, perfil público
  del tutor (biografía, valoración, reseñas y tutorías disponibles)".
- **5.4.14 CU14 Gestionar inscripción:** en *Postcondición*, agregar "El estudiante visualiza el
  teléfono del tutor y un acceso a WhatsApp para contactarlo".
- **5.4.22 y 5.4.23 (reportes):** en *Proceso*, agregar "Filtrar por periodo, exportar a CSV e imprimir".
- **5.4.11 CU11 Realizar búsqueda:** en *Proceso*, agregar "Visualizar primero las tutorías
  recomendadas según el horario académico (CU30)".
- **5.4.13 CU13 Visualizar detalles del curso:** agregar "indicación de las sesiones que chocan con
  el horario académico del estudiante".
- **5.4.26 CU26 Gestionar calendario:** agregar "El calendario muestra también los bloques del
  horario académico, y el tutor recibe un aviso si programa una sesión sobre sus clases".

### 5.5 Diagrama General de Casos de Uso — agregar los CU nuevos

```plantuml
@startuml
left to right direction
actor Estudiante
actor Tutor
actor Administrador
actor Visitante
actor "Sistema\n(programador)" as Cron
Estudiante --|> Usuario
Tutor --|> Estudiante
Administrador --|> Usuario
rectangle "Sistema de Tutorías UAGRM (nuevos CU)" {
  usecase "CU24 Recuperar contraseña" as CU24
  usecase "CU25 Obtener certificado\nde participación" as CU25
  usecase "Verificar certificado" as VER
  usecase "CU26 Gestionar calendario\nde sesiones" as CU26
  usecase "Enviar recordatorios" as REC
  usecase "CU27 Visualizar panel de inicio" as CU27
  usecase "CU28 Configurar identidad visual" as CU28
  usecase "CU14 Gestionar inscripción" as CU14
  usecase "CU29 Gestionar horario\nacadémico" as CU29
  usecase "Importar boleta PDF" as IMP
  usecase "CU30 Recomendar tutorías\nsegún el horario" as CU30
  usecase "CU11 Realizar búsqueda" as CU11
}
Estudiante --> CU29
IMP .> CU29 : <<extend>>
CU11 .> CU30 : <<extend>>
CU30 .> CU29 : <<include>>
Estudiante --> CU11
Usuario --> CU24
Usuario --> CU27
Estudiante --> CU25
Visitante --> VER
VER .> CU25 : <<extend>>
Tutor --> CU26
Estudiante --> CU26
Cron --> REC
REC .> CU26 : <<extend>>
CU25 .> CU14 : <<include>>
Administrador --> CU28
@enduml
```

> En el diagrama general completo (Figura 32 actual), agrega los casos CU24–CU30, el actor
> **Visitante** y el actor **Sistema (programador)**.

---

## 4. Capítulo 6: Análisis

### 6.1.3 Encapsulamiento de casos de uso por paquetes

| Caso de uso | Paquete sugerido (usa el nombre equivalente de tu documento) |
|---|---|
| CU24 Recuperar contraseña | Gestión de usuarios / Seguridad |
| CU25 Obtener certificado | Inscripciones y calificaciones |
| CU26 Gestionar calendario de sesiones | Gestión de cursos |
| CU27 Visualizar panel de inicio | Reportes |
| CU28 Configurar identidad visual | Administración |
| CU29 Gestionar horario académico | Gestión de usuarios |
| CU30 Recomendar tutorías según el horario | Búsqueda de cursos |

### 6.2.24 a 6.2.30 Analizar CU24–CU30 (clases de análisis: interfaz / control / entidad)

| CU | Interfaz (boundary) | Control | Entidad |
|---|---|---|---|
| CU24 | OlvideClave, RestablecerClave, CorreoRestablecerClave | RecoverPassword | Usuario, RestablecimientoClave |
| CU25 | MisInscripciones, VistaCertificado, VerificarCertificado | ManageCertificates | Certificado, CursoInscripcion, Curso, Usuario |
| CU26 | GestionarTutoria (horario), MiCalendario | ManageSyllabus, GetCalendar, SendSessionReminders | Temario, Curso, Inscripcion, Notificacion |
| CU27 | Inicio (panel) | GetDashboard | CursoInscripcion, Curso, CalificacionResena, SolicitudHabilitacion |
| CU28 | ConfigurarLogo, LayoutAuth, Menú | ManageSystemLogo, ManageLoginBackground | Configuracion |
| CU29 | MiHorario (cuadrícula, formulario, importación) | ManageAcademicSchedule, LectorBoleta | HorarioAcademico, Usuario |
| CU30 | CatalogoTutorias, DetalleTutoria, MiHorario, GestionarTutoria (aviso) | RecommendCourses | HorarioAcademico, Temario, Curso, CursoInscripcion |

Ejemplo de diagrama de colaboración (CU24):
```plantuml
@startuml
boundary OlvideClave
boundary RestablecerClave
control RecoverPassword
entity Usuario
entity RestablecimientoClave
boundary Correo
OlvideClave --> RecoverPassword : 1: request(correo)
RecoverPassword --> Usuario : 2: buscar cuenta activa
RecoverPassword --> RestablecimientoClave : 3: guardar hash del token
RecoverPassword --> Correo : 4: enviar enlace
RestablecerClave --> RecoverPassword : 5: reset(correo, token, clave)
RecoverPassword --> Usuario : 6: actualizar contraseña
RecoverPassword --> RestablecimientoClave : 7: eliminar token
@enduml
```

---

## 5. Capítulo 7: Diseño

### 7.2 Diagrama de Clase — agregar clases

```plantuml
@startuml
package "Lógica de negocio" {
  class RecoverPassword { +request(correo) +isValidToken(correo, token) +reset(correo, token, clave, confirmacion) }
  class ManageCertificates { +issue(estudiante, curso) : string +verify(codigo) +eligibleCourseIds(estudiante) }
  class GetCalendar { +week(usuario, fecha) +upcoming(usuario, limite) }
  class SendSessionReminders { +execute(ahora) : int }
  class GetDashboard { +execute(usuario) }
  abstract class ManageSystemImage { +update(admin, ruta, ext) +remove(admin) +currentPath() }
  class ManageSystemLogo
  class ManageLoginBackground
  ManageSystemImage <|-- ManageSystemLogo
  ManageSystemImage <|-- ManageLoginBackground
  class ManageAcademicSchedule { +blocks(usuario) +add(usuario, bloque) +update(usuario, bloque) +remove(usuario, id) +previewImport(usuario, pdf) +applyImport(usuario, bloques) +conflictFor(usuario, fecha, inicio, fin) }
  class RecommendCourses { +hasSchedule(usuario) +fits(usuario) +recommended(usuario, limite) +suggestedThisWeek(usuario) }
  class AcademicBlock { dia; horaInicio; horaFin; tipo; descripcion; origen +overlaps(dia, inicio, fin) }
  class CourseFit { totalSesiones; sesionesLibres; choques +fitsCompletely() +percent() }
  RecommendCourses ..> CourseFit
  ManageAcademicSchedule ..> AcademicBlock
}
package "Acceso a datos" {
  interface PasswordResetRepository
  interface CertificateRepository
  interface ScheduleRepository
  interface DashboardRepository
  interface SystemSettingsRepository
  interface AcademicScheduleRepository
  interface TutoringSessionRepository
  interface EnrollmentSlipReader
  class SmalotEnrollmentSlipReader
  EnrollmentSlipReader <|.. SmalotEnrollmentSlipReader
}
ManageAcademicSchedule --> AcademicScheduleRepository
ManageAcademicSchedule --> EnrollmentSlipReader
RecommendCourses --> AcademicScheduleRepository
RecommendCourses --> TutoringSessionRepository
RecoverPassword --> PasswordResetRepository
ManageCertificates --> CertificateRepository
GetCalendar --> ScheduleRepository
SendSessionReminders --> ScheduleRepository
GetDashboard --> DashboardRepository
GetDashboard --> GetCalendar
ManageSystemImage --> SystemSettingsRepository
@enduml
```

### 7.3 Diseño de Datos

#### 7.3.1 Normalización
Las tablas nuevas están en **3FN**: cada atributo depende solo de su clave (`certificado` depende de la
inscripción-curso; `restablecimiento_clave` del correo; `configuracion` de la clave;
`horario_academico` de su identificador, con el usuario como clave foránea).

#### 7.3.2.1 Diseño lógico (Figura 78) — agregar al diagrama
`certificado` → FK compuesta a `curso_inscripcion`; `horario_academico` → FK a `usuario` (1 a muchos);
`restablecimiento_clave` y `configuracion` sin FK.

#### 7.3.2.2 Mapeo — agregar tablas (mismo formato que la Tabla 55)

*Tabla — Mapeo Certificado*

| id_certificado (PK) | codigo | fecha_emision | id_inscripcion (FK) | id_curso (FK) |
|---|---|---|---|---|
| Int (identity) | Varchar(20) único | Timestamp | Int | Int |

*Tabla — Mapeo Restablecimiento de clave*

| correo (PK) | token_hash | creado_en |
|---|---|---|
| Varchar(150) | Varchar(64) | Timestamp |

*Tabla — Mapeo Configuración*

| clave (PK) | valor | actualizado_en |
|---|---|---|
| Varchar(60) | Varchar(500) | Timestamp |

*Tabla — Mapeo Horario académico*

| id_horario (PK) | id_usuario (FK) | dia_semana | hora_inicio | hora_fin | tipo | descripcion | origen | creado_en |
|---|---|---|---|---|---|---|---|---|
| Int (identity) | Int | SmallInt (1–6) | Time | Time | Varchar(15) | Varchar(100) | Varchar(10) | Timestamp |

*Actualizar Mapeo Temario (Tabla 66):* agregar `hora_inicio` Time, `hora_fin` Time, `lugar` Varchar(255),
`recordatorio_enviado` Boolean.
*Actualizar Mapeo Curso (Tabla 65):* agregar `portada` Varchar(255).

#### 7.3.2.3 Script de la base de datos — agregar al final

```sql
-- Mejoras posteriores (+)
ALTER TABLE curso   ADD COLUMN portada VARCHAR(255);
ALTER TABLE temario ADD COLUMN hora_inicio TIME,
                    ADD COLUMN hora_fin TIME,
                    ADD COLUMN lugar VARCHAR(255),
                    ADD COLUMN recordatorio_enviado BOOLEAN NOT NULL DEFAULT FALSE;

CREATE TABLE configuracion (
    clave          VARCHAR(60) PRIMARY KEY,
    valor          VARCHAR(500),
    actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE restablecimiento_clave (
    correo     VARCHAR(150) PRIMARY KEY,
    token_hash VARCHAR(64)  NOT NULL,
    creado_en  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE certificado (
    id_certificado INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    codigo         VARCHAR(20) NOT NULL UNIQUE,
    fecha_emision  TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_inscripcion INT NOT NULL,
    id_curso       INT NOT NULL,
    CONSTRAINT certificado_inscripcion_unique UNIQUE (id_inscripcion, id_curso),
    CONSTRAINT certificado_curso_inscripcion_foreign FOREIGN KEY (id_inscripcion, id_curso)
        REFERENCES curso_inscripcion (id_inscripcion, id_curso) ON DELETE CASCADE
);

CREATE TABLE horario_academico (
    id_horario  INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_usuario  INT          NOT NULL REFERENCES usuario (id_usuario) ON DELETE CASCADE,
    dia_semana  SMALLINT     NOT NULL CHECK (dia_semana BETWEEN 1 AND 6),
    hora_inicio TIME         NOT NULL,
    hora_fin    TIME         NOT NULL,
    tipo        VARCHAR(15)  NOT NULL DEFAULT 'CLASE'
                CHECK (tipo IN ('CLASE', 'TRABAJO', 'LABORATORIO', 'OTRO')),
    descripcion VARCHAR(100),
    origen      VARCHAR(10)  NOT NULL DEFAULT 'MANUAL' CHECK (origen IN ('MANUAL', 'BOLETA')),
    creado_en   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT horario_academico_horas_check CHECK (hora_fin > hora_inicio)
);
CREATE INDEX horario_academico_id_usuario_dia_semana_index ON horario_academico (id_usuario, dia_semana);
```

### 7.4 Diseñar Caso de Uso — agregar 7.4.24 a 7.4.30 (diagramas de secuencia)

Todos siguen la arquitectura de 3 capas del proyecto: **Presentación** (Livewire) → **Lógica de
negocio** (caso de uso) → **Acceso a datos** (repositorio) → PostgreSQL.

**7.4.24 Diseñar CU24 Recuperar contraseña**
```plantuml
@startuml
actor Usuario
participant "OlvideClave\n(Livewire)" as UI
participant "RecoverPassword" as UC
participant "DbPasswordResetRepository" as R
participant "LaravelPasswordResetMailer" as M
database PostgreSQL
Usuario -> UI : enviar(correo)
UI -> UC : request(correo)
UC -> R : findActiveAccount(correo)
R -> PostgreSQL : SELECT usuario
UC -> R : saveToken(correo, sha256(token))
R -> PostgreSQL : UPSERT restablecimiento_clave
UC -> M : send(correo, nombre, token, 60)
UI --> Usuario : "Te enviamos un correo…"
== Desde el enlace ==
Usuario -> UI : guardar(clave, confirmacion)
UI -> UC : reset(correo, token, clave, confirmacion)
UC -> R : findToken(correo)
UC -> R : updatePassword(id, bcrypt(clave))
UC -> R : deleteToken(correo)
UI --> Usuario : redirige al login
@enduml
```

**7.4.25 Diseñar CU25 Obtener certificado**
```plantuml
@startuml
actor Estudiante
participant "CertificadoController" as C
participant "ManageCertificates" as UC
participant "DbCertificateRepository" as R
database PostgreSQL
Estudiante -> C : GET /estudiante/tutorias/{id}/certificado
C -> UC : issue(estudiante, curso)
UC -> R : enrollment(estudiante, curso)
R -> PostgreSQL : SELECT curso_inscripcion + curso
alt confirmada y FINALIZADO
  UC -> R : codeFor(inscripcion, curso)
  opt no existe
    UC -> R : create(inscripcion, curso, código)
    R -> PostgreSQL : INSERT certificado
  end
  C --> Estudiante : redirige a /certificados/{código}
else requisito faltante
  C --> Estudiante : mensaje en Mis inscripciones
end
@enduml
```

**7.4.26 Diseñar CU26 Gestionar calendario de sesiones**
```plantuml
@startuml
actor Tutor
participant "GestionarTutoria" as UI
participant "ManageSyllabus" as UC
participant "EloquentSyllabusRepository" as R
participant "Scheduler (cron)" as Cron
participant "SendSessionReminders" as REM
participant "DbScheduleRepository" as SR
participant "EnviarNotificacion" as N
database PostgreSQL
Tutor -> UI : guardarHorario(inicio, fin, lugar)
UI -> UC : setSchedule(tutor, curso, tema, ...)
UC -> R : updateSchedule(...)
R -> PostgreSQL : UPDATE temario (recordatorio_enviado = false)
== Cada hora ==
Cron -> REM : execute(ahora)
REM -> SR : pendingReminders(hoy, mañana)
loop por sesión en las próximas 24 h
  REM -> SR : enrolledStudentIds(curso)
  REM -> N : aUsuarios(inscritos, "Recordatorio de sesión")
  REM -> N : aUsuario(tutor, ...)
  REM -> SR : markReminded(curso, tema)
end
@enduml
```

**7.4.27 Diseñar CU27 Visualizar panel de inicio**
```plantuml
@startuml
actor Usuario
participant "Inicio (vista)" as UI
participant "GetDashboard" as UC
participant "DbDashboardRepository" as R
participant "GetCalendar" as CAL
database PostgreSQL
Usuario -> UI : GET /inicio
UI -> UC : execute(usuario)
UC -> R : studentStats / tutorStats / adminStats (según rol)
R -> PostgreSQL : consultas agregadas
UC -> CAL : upcoming(usuario, 5, 14)
UI --> Usuario : indicadores y próximas sesiones
@enduml
```

**7.4.28 Diseñar CU28 Configurar identidad visual**
```plantuml
@startuml
actor Administrador
participant "ConfigurarLogo" as UI
participant "ManageSystemLogo /\nManageLoginBackground" as UC
participant "LocalLogoStorage" as S
participant "DbSystemSettingsRepository" as R
database PostgreSQL
Administrador -> UI : guardar(imagen)
UI -> UC : update(admin, rutaTemporal, extension)
UC -> S : store(...)
UC -> R : set("logo" | "fondo_login", ruta)
R -> PostgreSQL : UPSERT configuracion
UC -> S : delete(rutaAnterior)
UI --> Administrador : "Logo actualizado"
@enduml
```

**7.4.29 Diseñar CU29 Gestionar horario académico (importación de la boleta)**
```plantuml
@startuml
actor Estudiante
participant "MiHorario\n(Livewire)" as UI
participant "ManageAcademicSchedule" as UC
participant "SmalotEnrollmentSlipReader" as PDF
participant "DbAcademicScheduleRepository" as R
database PostgreSQL
Estudiante -> UI : leerBoleta(pdf)
UI -> UC : previewImport(usuario, rutaTemporal)
UC -> PDF : read(ruta)
PDF --> UC : periodos (día, inicio, fin, sigla)
UC -> UC : agrupar periodos consecutivos y validar
UC --> UI : bloques
UI -> UI : eliminar el PDF temporal
UI --> Estudiante : vista previa
Estudiante -> UI : confirmarImportacion()
UI -> UC : applyImport(usuario, bloques)
UC -> R : forUser(usuario)
UC -> UC : omitir los que chocan con bloques MANUAL
UC -> R : replaceImported(usuario, aceptados)
R -> PostgreSQL : DELETE origen = 'BOLETA'; INSERT bloques (transacción)
UI --> Estudiante : "Se importaron N bloque(s)"
@enduml
```

**7.4.30 Diseñar CU30 Recomendar tutorías según el horario**
```plantuml
@startuml
actor Estudiante
participant "CatalogoTutorias\n(Livewire)" as UI
participant "SearchPublishedCourses" as S
participant "RecommendCourses" as UC
participant "DbAcademicScheduleRepository" as AR
participant "DbTutoringSessionRepository" as TR
database PostgreSQL
Estudiante -> UI : GET /estudiante/buscar-tutorias
UI -> S : execute(filtros)
UI -> UC : fits(usuario)
UC -> AR : forUser(usuario)
AR -> PostgreSQL : SELECT horario_academico
UC -> TR : coursesToExclude(usuario)
UC -> TR : upcomingScheduled(hoy)
TR -> PostgreSQL : SELECT temario JOIN curso (PUBLICADO, con hora)
loop por sesión
  UC -> UC : ¿mismo día y se cruza con algún bloque?
end
UC --> UI : compatibilidad por tutoría
UI -> UC : recommended(usuario)
UI --> Estudiante : "Recomendadas para tu horario" + compatibilidad en cada tarjeta
@enduml
```

### 7.5 Diseño de Interfaces — capturas de pantalla para agregar

| Figura sugerida | Pantalla | Ruta |
|---|---|---|
| Inicio de sesión con logo, fondo y enlace "¿Olvidaste tu contraseña?" | Login | `/login` |
| Recuperar contraseña | Solicitud del enlace | `/olvide-mi-clave` |
| Correo de restablecimiento | Correo recibido | (bandeja de entrada) |
| Crear contraseña nueva | Restablecer | `/restablecer-clave/{token}` |
| Panel de inicio (estudiante, tutor y administrador) | Inicio | `/inicio` |
| Mi calendario (vista semanal) | Calendario | `/calendario` |
| Horario de un tema | Gestionar tutoría | `/tutor/tutorias/{id}` |
| Certificado de participación | Certificado | `/certificados/{código}` |
| Verificar certificado | Verificación pública | `/certificados` |
| Catálogo con portadas | Buscar tutorías | `/estudiante/buscar-tutorias` |
| Perfil público del tutor | Perfil del tutor | `/estudiante/tutores/{id}` |
| Detalle con contacto del tutor | Detalle de tutoría | `/estudiante/tutorias/{id}` |
| Logo y fondo | Administración | `/administracion/logo` |
| Reportes con periodo y exportación | Reportes | `/administracion/reportes`, `/tutor/reportes` |
| Mi horario académico (cuadrícula con clases y tutorías sugeridas en amarillo) | Horario | `/mi-horario` |
| Vista previa de la boleta importada | Horario | `/mi-horario` |
| "Recomendadas para tu horario" y compatibilidad en las tarjetas | Buscar tutorías | `/estudiante/buscar-tutorias` |
| Sesiones que chocan con el horario | Detalle de tutoría | `/estudiante/tutorias/{id}` |
| Aviso de choque al tutor | Gestionar tutoría | `/tutor/tutorias/{id}` |

---

## 6. Capítulo nuevo: "Implementación, pruebas y despliegue"

Insértalo **antes de "Capítulo 8: Bibliografía"** (Bibliografía pasa a ser el Capítulo 9 y Anexos el 10).
Estructura sugerida, con el contenido que ya tienes en el repositorio:

**8.1 Arquitectura implementada** — 3 capas: `app/Presentation` (Livewire, controladores, middleware),
`app/Business` (casos de uso, contratos, DTO) y `app/DataAccess` (repositorios PostgreSQL). Los
contratos se enlazan en `BusinessServiceProvider`. Incluye un diagrama de paquetes.

**8.2 Herramientas de implementación** — Laravel 13, Livewire 4, PHP 8.4, PostgreSQL 17, Git/GitHub.

**8.3 Migraciones de la base de datos** — 28 migraciones aditivas (`database/migrations`): de la
100001 a la 100017 corresponden al script del documento y de la 100018 a la 100028 a las mejoras
marcadas con **(+)**.

**8.4 Pruebas** (copiar la tabla de `docs/PRUEBAS.md`):
- Pruebas unitarias: 25 (reglas de negocio y codificación de archivos).
- Pruebas de integración: 85 casos con 454 verificaciones, contra una base PostgreSQL aislada, que
  cubren CU01–CU30 y el control de acceso por rol. La lectura de la boleta se prueba con un PDF
  sintético con la misma disposición que la boleta real (sin datos personales).

**Algoritmo de lectura de la boleta (para explicar en la defensa)** — el texto extraído de un PDF
pierde las columnas de la tabla, por eso se usa la posición (X, Y) de cada fragmento: las filas se
agrupan por su Y; la fila que contiene "HORARIO, Lun, Mar, Mie, Jue…" da la X de cada día; cada celda
se asigna al primer día cuya cabecera está a su derecha (en una tabla HTML la celda empieza en el
borde izquierdo de su columna y la cabecera está centrada); y de cada celda se extrae la sigla con
una expresión regular (`MAT103 - M2`). Finalmente se unen los periodos consecutivos de la misma
materia (09:15–10:00 + 10:00–10:45 → 09:15–10:45).
- Comandos: `composer test` y `composer test:integration`.

**8.5 Despliegue** (resumen de `docs/DESPLIEGUE.md`): VPS Ubuntu 24.04, Nginx + PHP-FPM 8.4,
PostgreSQL 17, HTTPS con Certbot, cron para `schedule:run`, correo SMTP y respaldos diarios con
`deploy/backup-db.sh`.

**8.6 Seguridad implementada** — bcrypt, tokens de un solo uso, control de acceso por rol
(middleware `rol:`), archivos en disco privado, validación del contenido de las imágenes,
protección CSRF de Laravel y prevención de inyección de fórmulas en los CSV.

---

## 7. Bibliografía — agregar

- Laravel. (2026). *Mail*. https://laravel.com/docs/mail
- Laravel. (2026). *Task Scheduling*. https://laravel.com/docs/scheduling
- Laravel. (2026). *Hashing*. https://laravel.com/docs/hashing
- OWASP Foundation. (2024). *Password Storage Cheat Sheet*. https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html
- OWASP Foundation. (2024). *Forgot Password Cheat Sheet*. https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html
- PHPUnit. (2026). *PHPUnit Manual*. https://docs.phpunit.de
- Smalot. (2026). *PdfParser: standalone PHP library to extract content from PDF files*. https://github.com/smalot/pdfparser

---

## 8. Lista de verificación final

- [ ] Capítulo 1: funciones principales, limitaciones y Tabla 1 actualizadas.
- [ ] Capítulo 4: RF24–RF30 en la Tabla 6, sus tablas de especificación y Figuras 31–37; RF08, RF09, RF15, RF22 y RF23 ampliados; RNF de seguridad.
- [ ] Capítulo 5: tablas de CU24–CU30, ampliaciones de CU07, CU08, CU11, CU13, CU14, CU22, CU23 y CU26, y diagrama general actualizado.
- [ ] Capítulo 6: paquetes y análisis de CU24–CU30.
- [ ] Capítulo 7: diagrama de clases, mapeos, script SQL, secuencias 7.4.24–7.4.30 y capturas en 7.5.
- [ ] Capítulo nuevo de implementación, pruebas y despliegue.
- [ ] Bibliografía ampliada.
- [ ] Tabla de contenido e índices de tablas y figuras actualizados.
