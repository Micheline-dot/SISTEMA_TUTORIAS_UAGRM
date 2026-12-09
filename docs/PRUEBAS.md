# Pruebas — Sistema de Tutorías UAGRM

## Suites

| Suite | Comando | Base de datos | Qué cubre |
|---|---|---|---|
| Unitarias + Feature | `composer test` (o `php vendor/bin/phpunit`) | SQLite en memoria | Reglas de negocio con dobles de prueba, codificación de archivos (sin BOM), redirección de invitados |
| Integración (funcionales) | `composer test:integration` | PostgreSQL `sistema_tutorias_uagrm_test` | Flujos completos de los CU01–CU23 a través de las 3 capas, pantallas Livewire y control de acceso |

Las pruebas de integración **nunca** usan la base operativa: `tests/Integration/TestCase.php`
verifica el nombre de la base antes de que `RefreshDatabase` ejecute `migrate:fresh`.

Preparación única (la contraseña de PostgreSQL se toma del `.env` local):

```sql
CREATE DATABASE sistema_tutorias_uagrm_test;
```

## Pruebas de integración por caso de uso

| Archivo | Casos de uso | Escenarios |
|---|---|---|
| `Flows/RegistroYPerfilFlowTest` | CU01, CU02 | Solo @gmail.com, contraseña mínima, correo duplicado, inicio de sesión, datos académicos una sola vez, código docente único, datos personales editables y correo fijo, pantalla Mi perfil |
| `Flows/HabilitacionTutorFlowTest` | CU03, CU04, CU05, CU20 | Datos académicos obligatorios, una solicitud pendiente a la vez, aviso al admin, rechazo con observación y nueva solicitud, aprobación → rol tutor, retiro del rol |
| `Flows/TutoriasFlowTest` | CU06–CU10, CU19, CU21 | Perfil académico obligatorio, requisitos para publicar, catálogo, cupos ≥ inscritos, cancelar con aviso, finalizar solo iniciadas, tutorías ajenas (404), cancelación del admin con motivo, categorías sin duplicados ni borrado en uso, notificaciones leídas, crear borrador desde la pantalla |
| `Flows/InscripcionesFlowTest` | CU11–CU15 | Búsqueda por texto/tutor/categoría, cupo lleno, inscripción duplicada, tutor en su propia tutoría, cancelar con motivo y liberar cupo, asistencia + confirmación, retiro sin reinscripción, pantallas |
| `Flows/CalificacionesFlowTest` | CU16–CU18 | Solo con participación confirmada, una calificación, validaciones, encuesta, promedio/distribución/% recomienda, pantalla Calificar |
| `Flows/ReportesFlowTest` | CU22, CU23, CU33 | Totales, mejor tutor, categoría y facultad más solicitadas, mejor tutoría, promedio de inscritos, ocupación, periodo, exportación CSV; **(+) CU33**: asistencia/abandono/ocupación (admin y tutor), demanda por carrera y demanda sin oferta, evolución mensual, mapa de calor día × hora, encuesta por pregunta/tutor, moderación, embudo de tutores, compatibilidad con el horario académico, pestañas |
| `Flows/PortadaPerfilContactoFlowTest` | CU07, CU13, CU14 (+) | Subir/cambiar/quitar portada, formatos y dueño, visibilidad por estado, crear con portada, perfil público del tutor, teléfono solo para inscritos, enlace de WhatsApp |
| `Flows/LogoSistemaFlowTest` | (+) | Texto por defecto, subir/reemplazar/quitar logo, solo admin, sin SVG, login/registro/menú |
| `Flows/RecuperarClaveFlowTest` | CU24 (+) | Enlace por correo, token con hash y de un solo uso, vencimiento de 60 min, correo inexistente sin envío, 1 solicitud por minuto, validaciones |
| `Flows/CertificadoFlowTest` | CU25 (+) | Requisitos (confirmada + finalizada), emisión única, código, verificación pública, botón en Mis inscripciones |
| `Flows/CalendarioFlowTest` | CU26 (+) | Horario y lugar con validaciones, calendario del estudiante y del tutor, recordatorio único y reiniciado al cambiar la fecha, comando |
| `Flows/PanelInicioFlowTest` | CU27 (+) | Indicadores por rol (estudiante, tutor, administrador) y pantalla de inicio |
| `Flows/BusquedaRecomendacionFlowTest` | CU11, CU34, CU35 (+) | Búsqueda sin tildes, por raíz y en el temario, con errores de escritura, por tutor, orden por relevancia, caracteres especiales; "¿Quisiste decir…?"; colaborativo ítem-ítem (detalle y estudiante, con motivo); arranque en frío carrera → facultad → nuevas; excluye llenas, inscritas y propias; catálogo, detalle e inicio |
| `Flows/BusquedaSemanticaFlowTest` | CU11, CU34 (+) | Etapa 2 con un embedder de prueba: indexa solo lo nuevo o modificado (`tutorias:indexar`, `--todo`); encuentra por significado ("aprender a programar" → Python); fusión RRF con la búsqueda por texto; filtros y otros órdenes aplicados a lo hallado por significado; etiqueta en el catálogo; tutorías relacionadas "Tema parecido"; sin Ollama (desactivado o caído) sigue la búsqueda por texto; fórmulas coseno y RRF |
| `Flows/AvisosPushFlowTest` | CU19 (+) | Activar avisos en varios dispositivos, aviso push a todos los del usuario sin datos personales en el mensaje, borrar dispositivos vencidos, no quitar dispositivos ajenos; solo servicios push conocidos (evita SSRF) y claves válidas; sin VAPID no se ofrece; el service worker obtiene la última notificación con endpoint + auth (sin sesión) y el clic la marca leída; campana con datos de la última y panel «Avisos en este dispositivo»; `tutorias:vapid` escribe las claves sin mostrar la privada |
| `Flows/HorarioRecomendacionFlowTest` | CU29, CU30 (+) | Bloques manuales y validaciones (cruces, domingo, horas), importación de una boleta PDF sintética (agrupa periodos, vista previa, conserva bloques manuales, reimportar), PDF inválido, compatibilidad y recomendaciones, catálogo y detalle, aviso de choque al tutor, pantalla Mi horario y acceso por rol |
| `Flows/FacultadesCarrerasFlowTest` | CU31 (+) | Siembra de facultades, registro facultad → carrera, nombres únicos, facultad inactiva, carrera obligatoria y de la misma facultad, elección única de carrera para usuarios antiguos, renombrar facultad actualiza usuarios, pantalla del administrador y acceso por rol |
| `Flows/ModeracionResenasFlowTest` | CU32 (+) | Silenciar oculta el comentario en público sin afectar el promedio, solo el tutor dueño modera, reporte con motivo (silencia y avisa a los administradores), un solo reporte por comentario, retiro por el administrador (avisa al estudiante, no se puede volver a mostrar), desestimar, pantallas y acceso por rol |
| `Flows/AccesoPorRolTest` | Todos | Matriz de rutas por rol (invitado, estudiante, tutor, administrador), cuenta desactivada, menú por rol |

## Resultado de la última ejecución (19/11/2026)

- Unitarias + Feature: **25/25** ✅ (los 118 de integración aparecen como *skipped* en esta suite, es lo esperado).
- Integración: **117/117** ✅ + 1 omitida en Windows (680 aserciones). La omitida (`tutorias:vapid`) necesita `OPENSSL_CONF` apuntando a `openssl.cnf` en Windows; con esa variable pasa, y en Linux no hace falta.

## Pruebas manuales recomendadas antes de la defensa

1. Navegador real: registrar cuenta, completar perfil, subir foto.
2. Solicitud de tutor con los 4 PDF de estudiante; abrir los documentos como admin.
3. Publicar tutoría con temario y recursos; inscribirse desde otra cuenta.
4. Asistencia → confirmación → calificación y encuesta → ver reseñas como tutor.
5. Reportes: filtrar por periodo, exportar CSV (abrir en Excel) e imprimir.
6. Vista móvil (ancho < 600 px) del menú y de las tablas.
7. Mi horario académico: importar la boleta real en PDF, revisar la vista previa y confirmar; en Buscar tutorías verificar "Recomendadas para tu horario".
