<?php

use App\Presentation\Http\Controllers\AvisosNotificacionController;
use App\Presentation\Http\Controllers\DocumentoSolicitudHabilitacionController;
use App\Presentation\Http\Controllers\FotoPerfilController;
use App\Presentation\Http\Controllers\LogoutController;
use App\Presentation\Http\Controllers\CertificadoController;
use App\Presentation\Http\Controllers\LogoSistemaController;
use App\Presentation\Livewire\Administracion\ConfigurarLogo;
use App\Presentation\Http\Controllers\PortadaTutoriaController;
use App\Presentation\Livewire\Cursos\PerfilTutor;
use App\Presentation\Livewire\Notificaciones\MisNotificaciones;
use App\Presentation\Livewire\Calendario\MiCalendario;
use App\Presentation\Livewire\Horario\MiHorario;
use App\Presentation\Livewire\Tutor\PerfilAcademico;
use App\Presentation\Livewire\Usuarios\MiPerfil;
use App\Presentation\Livewire\Administracion\GestionarTutorias;
use App\Presentation\Livewire\Administracion\GestionarUsuarios;
use App\Presentation\Livewire\Administracion\GestionarCategorias;
use App\Presentation\Livewire\Administracion\GestionarFacultades;
use App\Presentation\Livewire\Administracion\ComentariosReportados;
use App\Presentation\Livewire\Cursos\GestionarTutoria;
use App\Presentation\Livewire\Cursos\DetalleTutoria;
use App\Presentation\Livewire\Calificaciones\CalificarTutoria;
use App\Presentation\Livewire\Calificaciones\ResenasTutor;
use App\Presentation\Livewire\Auth\Login;
use App\Presentation\Livewire\Auth\Register;
use App\Presentation\Livewire\Auth\OlvideClave;
use App\Presentation\Livewire\Auth\RestablecerClave;
use App\Presentation\Livewire\Cursos\CatalogoTutorias;
use App\Presentation\Livewire\Cursos\MisTutorias;
use App\Presentation\Livewire\Habilitaciones\GestionarSolicitudesHabilitacion;
use App\Presentation\Livewire\Habilitaciones\SolicitarHabilitacion;
use App\Presentation\Livewire\Inscripciones\GestionarAsistencia;
use App\Presentation\Livewire\Inscripciones\MisInscripciones;
use App\Presentation\Livewire\Reportes\ReportesAdmin;
use App\Presentation\Livewire\Reportes\ReportesTutor;
use Illuminate\Support\Facades\Route;

// Página principal
Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('home')
        : redirect()->route('login');
});

// Imágenes institucionales (públicas: se muestran en el login)
Route::get('/sistema/logo', [LogoSistemaController::class, 'logo'])->name('sistema.logo');
Route::get('/sistema/fondo-login', [LogoSistemaController::class, 'fondoLogin'])->name('sistema.fondo-login');

// (+) CU25 Verificación pública de certificados
Route::get('/certificados', [CertificadoController::class, 'verificar'])->name('certificados.verificar');
Route::get('/certificados/{codigo}', [CertificadoController::class, 'ver'])
    ->where('codigo', '[A-Za-z0-9-]{1,20}')
    ->name('certificados.ver');

// Invitados (sin sesión) — CU01
Route::middleware('guest')->group(function () {
    Route::get('/registro', Register::class)->name('register');
    Route::get('/login', Login::class)->name('login');
    // (+) CU24 Recuperar contraseña
    Route::get('/olvide-mi-clave', OlvideClave::class)->name('password.request');
    Route::get('/restablecer-clave/{token}', RestablecerClave::class)
        ->where('token', '[a-f0-9]{64}')
        ->name('password.reset');
});

// (+) Avisos push: el service worker pide la última notificación (se identifica con su dispositivo).
Route::post('/avisos-push/ultima', [AvisosNotificacionController::class, 'ultima'])->middleware('throttle:60,1')->name('avisos-push.ultima');

// Usuarios autenticados
Route::middleware('auth')->group(function () {

    Route::get('/inicio', fn () => view('auth.home'))->name('home');
    Route::post('/logout', LogoutController::class)->name('logout');

    // Notificaciones — CU19 (todos los roles)
    Route::get('/notificaciones', MisNotificaciones::class)->name('notificaciones');
    // (+) Avisos del sistema con sonido y avisos push (Web Push)
    Route::get('/notificaciones/{id}/abrir', [AvisosNotificacionController::class, 'abrir'])->whereNumber('id')->name('notificaciones.abrir');
    Route::post('/notificaciones/push', [AvisosNotificacionController::class, 'suscribir'])->middleware('throttle:20,1')->name('notificaciones.push.suscribir');
    Route::delete('/notificaciones/push', [AvisosNotificacionController::class, 'desuscribir'])->middleware('throttle:20,1')->name('notificaciones.push.desuscribir');

    // (+) CU26 Calendario de sesiones (estudiantes y tutores)
    Route::get('/calendario', MiCalendario::class)->middleware('rol:ESTUDIANTE,TUTOR')->name('calendario');

    // (+) CU29 Horario académico (estudiantes y tutores)
    Route::get('/mi-horario', MiHorario::class)->middleware('rol:ESTUDIANTE,TUTOR')->name('horario');

    // Mi perfil — CU02 (todos los roles)
    Route::get('/mi-perfil', MiPerfil::class)->name('perfil');
    Route::get('/usuarios/{userId}/foto', FotoPerfilController::class)
        ->whereNumber('userId')
        ->name('perfil.foto');
    Route::get('/tutorias/{courseId}/portada', PortadaTutoriaController::class)
        ->whereNumber('courseId')
        ->name('tutoria.portada');

    // Área de estudiante — CU03, CU11–CU14
    Route::middleware('rol:ESTUDIANTE')->group(function () {
        Route::get('/solicitar-habilitacion', SolicitarHabilitacion::class)
            ->name('habilitacion.solicitar');
        Route::get('/estudiante/buscar-tutorias', CatalogoTutorias::class)
            ->name('estudiante.catalogo');
        Route::get('/estudiante/tutorias/{courseId}', DetalleTutoria::class)
            ->whereNumber('courseId')
            ->name('estudiante.tutoria');
        Route::get('/estudiante/tutorias/{courseId}/calificar', CalificarTutoria::class)
            ->whereNumber('courseId')
            ->name('estudiante.calificar');
        Route::get('/estudiante/tutores/{tutorId}', PerfilTutor::class)
            ->whereNumber('tutorId')
            ->name('estudiante.tutor');
        Route::get('/estudiante/tutorias/{courseId}/certificado', [CertificadoController::class, 'emitir'])
            ->whereNumber('courseId')
            ->name('estudiante.certificado');
        Route::get('/estudiante/mis-inscripciones', MisInscripciones::class)
            ->name('estudiante.inscripciones');
    });

    // Área de tutor — CU07–CU10, CU15, CU18, CU23
    Route::middleware('rol:TUTOR')->group(function () {
        Route::get('/tutor/mis-tutorias', MisTutorias::class)
            ->name('tutor.tutorias');
        Route::get('/tutor/perfil-academico', PerfilAcademico::class)
            ->name('tutor.perfil-academico');
        Route::get('/tutor/resenas', ResenasTutor::class)
            ->name('tutor.resenas');
        Route::get('/tutor/reportes', ReportesTutor::class)
            ->name('tutor.reportes');
        Route::get('/tutor/tutorias/{courseId}', GestionarTutoria::class)
            ->whereNumber('courseId')
            ->name('tutor.tutoria');
        Route::get('/tutor/tutorias/{courseId}/asistencia', GestionarAsistencia::class)
            ->whereNumber('courseId')
            ->name('tutor.asistencia');
    });

    // Administración — CU04, CU05, CU10 (cancelación), CU20–CU22
    Route::middleware('rol:ADMINISTRADOR')->prefix('administracion')->group(function () {
        Route::get('/solicitudes-tutor', GestionarSolicitudesHabilitacion::class)
            ->name('admin.solicitudes-tutor');
        Route::get('/solicitudes-tutor/{idSolicitud}/documentos/{tipoDocumento}', DocumentoSolicitudHabilitacionController::class)
            ->whereNumber('idSolicitud')
            ->name('admin.solicitudes-tutor.documento');
        Route::get('/tutorias', GestionarTutorias::class)
            ->name('admin.tutorias');
        Route::get('/usuarios', GestionarUsuarios::class)
            ->name('admin.usuarios');
        Route::get('/categorias', GestionarCategorias::class)
            ->name('admin.categorias');
        // (+) CU31 Facultades y carreras
        Route::get('/facultades', GestionarFacultades::class)
            ->name('admin.facultades');
        // (+) CU32 Comentarios reportados
        Route::get('/comentarios-reportados', ComentariosReportados::class)
            ->name('admin.comentarios');
        Route::get('/logo', ConfigurarLogo::class)
            ->name('admin.logo');
        Route::get('/reportes', ReportesAdmin::class)
            ->name('admin.reportes');
    });
});
