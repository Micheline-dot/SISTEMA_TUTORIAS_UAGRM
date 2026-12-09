<?php

namespace App\Providers;

use App\Business\Inscripciones\Contracts\InscripcionRepository;
use App\Business\Inscripciones\Contracts\StudentEligibility;

use App\Business\Shared\Contracts\TransactionManager;
use App\Business\Cursos\Contracts\CourseRepository;
use App\Business\Cursos\Contracts\TutorEligibility;
use App\Business\Usuarios\Contracts\AcademicProfileRepository;
use App\Business\Usuarios\Contracts\FacultyRepository;
use App\Business\Usuarios\Contracts\PasswordHasher;
use App\Business\Usuarios\Contracts\RoleAssignmentRepository;
use App\Business\Usuarios\Contracts\SessionAuthenticator;
use App\Business\Usuarios\Contracts\UserRepository;
use App\Business\Usuarios\Contracts\UserProfileRepository;
use App\Business\Usuarios\Contracts\ProfilePhotoStorage;
use App\DataAccess\PostgreSQL\Users\Repositories\EloquentUserProfileRepository;
use App\DataAccess\Storage\LocalProfilePhotoStorage;
use App\DataAccess\PostgreSQL\Courses\Repositories\EloquentCourseRepository;
use App\DataAccess\PostgreSQL\Administracion\Repositories\EloquentAdminCourseRepository;
use App\DataAccess\PostgreSQL\Courses\Repositories\EloquentTutorEligibility;
use App\DataAccess\PostgreSQL\Transactions\LaravelTransactionManager;
use App\DataAccess\PostgreSQL\Users\Repositories\EloquentAcademicProfileRepository;
use App\DataAccess\PostgreSQL\CatalogoAcademico\Repositories\DbFacultyRepository;
use App\DataAccess\PostgreSQL\Users\Repositories\EloquentRoleAssignmentRepository;
use App\DataAccess\PostgreSQL\Users\Repositories\EloquentUserRepository;
use App\DataAccess\PostgreSQL\Users\Security\LaravelPasswordHasher;
use App\DataAccess\PostgreSQL\Users\Security\LaravelSessionAuthenticator;
use App\DataAccess\PostgreSQL\Inscripciones\Repositories\EloquentInscripcionRepository;
use App\DataAccess\PostgreSQL\Inscripciones\Repositories\EloquentStudentEligibility;
use App\Business\Administracion\Contracts\AdminCourseRepository;
use Illuminate\Support\ServiceProvider;
use App\Business\Habilitaciones\Contracts\SolicitudHabilitacionRepository;
use App\DataAccess\PostgreSQL\Habilitaciones\Repositories\EloquentSolicitudHabilitacionRepository;

final class BusinessServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TransactionManager::class, LaravelTransactionManager::class);
        $this->app->bind(CourseRepository::class, EloquentCourseRepository::class);
        $this->app->bind(AdminCourseRepository::class, EloquentAdminCourseRepository::class);
        $this->app->bind(TutorEligibility::class, EloquentTutorEligibility::class);
        $this->app->bind(
            \App\Business\Categorias\Contracts\CategoryRepository::class,
            \App\DataAccess\PostgreSQL\Categorias\Repositories\EloquentCategoryRepository::class
        );
        $this->app->bind(
            \App\Business\Cursos\Contracts\SyllabusRepository::class,
            \App\DataAccess\PostgreSQL\Courses\Repositories\EloquentSyllabusRepository::class
        );
        $this->app->bind(
            \App\Business\Calificaciones\Contracts\RatingRepository::class,
            \App\DataAccess\PostgreSQL\Calificaciones\Repositories\EloquentRatingRepository::class
        );
        $this->app->bind(
            \App\Business\Reportes\Contracts\ReportRepository::class,
            \App\DataAccess\PostgreSQL\Reportes\Repositories\DbReportRepository::class
        );
        $this->app->bind( // (+) CU33 reportes analíticos
            \App\Business\Reportes\Contracts\AnalyticsRepository::class,
            \App\DataAccess\PostgreSQL\Reportes\Repositories\DbAnalyticsRepository::class
        );
        $this->app->bind(
            \App\Business\Cursos\Contracts\TutorRatingRepository::class,
            \App\DataAccess\PostgreSQL\Courses\Repositories\EloquentTutorRatingRepository::class
        );
        $this->app->bind(
            \App\Business\Cursos\Contracts\CourseLifecycleRepository::class,
            \App\DataAccess\PostgreSQL\Courses\Repositories\EloquentCourseLifecycleRepository::class
        );

        $this->app->bind(UserRepository::class, EloquentUserRepository::class);
        $this->app->bind(UserProfileRepository::class, EloquentUserProfileRepository::class);
        $this->app->bind(
            \App\Business\Usuarios\Contracts\UserAdminRepository::class,
            \App\DataAccess\PostgreSQL\Users\Repositories\EloquentUserAdminRepository::class
        );
        $this->app->bind(
            \App\Business\Notificaciones\Contracts\NotificacionRepository::class,
            \App\DataAccess\PostgreSQL\Notificaciones\Repositories\EloquentNotificacionRepository::class
        );
        $this->app->bind(ProfilePhotoStorage::class, LocalProfilePhotoStorage::class);
        $this->app->scoped(\App\Business\Configuracion\Contracts\SystemSettingsRepository::class, \App\DataAccess\PostgreSQL\Configuracion\Repositories\DbSystemSettingsRepository::class);
        $this->app->bind(\App\Business\Configuracion\Contracts\LogoStorage::class, \App\DataAccess\Storage\LocalLogoStorage::class);
        $this->app->bind(\App\Business\Cursos\Contracts\CourseCoverStorage::class, \App\DataAccess\Storage\LocalCourseCoverStorage::class);
        $this->app->bind(\App\Business\Cursos\Contracts\CourseCoverRepository::class, \App\DataAccess\PostgreSQL\Courses\Repositories\DbCourseCoverRepository::class);
        $this->app->bind(AcademicProfileRepository::class, EloquentAcademicProfileRepository::class);
        $this->app->bind(FacultyRepository::class, DbFacultyRepository::class);
        // (+) Horario de la tutoría a nivel de curso
        $this->app->bind(\App\Business\Cursos\Contracts\CourseScheduleRepository::class, \App\DataAccess\PostgreSQL\Courses\Repositories\DbCourseScheduleRepository::class);
        // (+) CU32 Moderar comentarios de reseñas
        $this->app->bind(\App\Business\Calificaciones\Contracts\ReviewModerationRepository::class, \App\DataAccess\PostgreSQL\Calificaciones\Repositories\DbReviewModerationRepository::class);
        // (+) CU31 Facultades y carreras
        $this->app->bind(\App\Business\CatalogoAcademico\Contracts\AcademicCatalogRepository::class, \App\DataAccess\PostgreSQL\CatalogoAcademico\Repositories\DbAcademicCatalogRepository::class);
        $this->app->bind(RoleAssignmentRepository::class, EloquentRoleAssignmentRepository::class);
        $this->app->bind(PasswordHasher::class, LaravelPasswordHasher::class);
        $this->app->bind(\App\Business\Inicio\Contracts\DashboardRepository::class, \App\DataAccess\PostgreSQL\Inicio\Repositories\DbDashboardRepository::class);
        $this->app->bind(\App\Business\Calendario\Contracts\ScheduleRepository::class, \App\DataAccess\PostgreSQL\Calendario\Repositories\DbScheduleRepository::class);
        // (+) CU29–CU30 Horario académico y recomendaciones
        $this->app->bind(\App\Business\Horarios\Contracts\AcademicScheduleRepository::class, \App\DataAccess\PostgreSQL\Horarios\Repositories\DbAcademicScheduleRepository::class);
        $this->app->bind(\App\Business\Horarios\Contracts\TutoringSessionRepository::class, \App\DataAccess\PostgreSQL\Horarios\Repositories\DbTutoringSessionRepository::class);
        $this->app->bind(\App\Business\Horarios\Contracts\EnrollmentSlipReader::class, \App\DataAccess\Pdf\SmalotEnrollmentSlipReader::class);
        // (+) CU34–CU35 Recomendaciones (filtrado colaborativo + híbrido)
        $this->app->bind(\App\Business\Shared\Contracts\DeferredTasks::class, \App\DataAccess\Laravel\LaravelDeferredTasks::class);
        $this->app->bind(\App\Business\Notificaciones\Contracts\SuscripcionPushRepository::class, \App\DataAccess\PostgreSQL\Notificaciones\Repositories\DbSuscripcionPushRepository::class);
        $this->app->bind(\App\Business\Notificaciones\Contracts\EmisorPush::class, \App\DataAccess\WebPush\MinishlinkEmisorPush::class);
        $this->app->bind(\App\Business\Busqueda\Contracts\TextEmbedder::class, \App\DataAccess\Ollama\OllamaEmbedder::class);
        $this->app->bind(\App\Business\Busqueda\Contracts\CourseEmbeddingRepository::class, \App\DataAccess\PostgreSQL\Busqueda\Repositories\DbCourseEmbeddingRepository::class);
        $this->app->bind(\App\Business\Recomendaciones\Contracts\RecommendationSignals::class, \App\DataAccess\PostgreSQL\Recomendaciones\Repositories\DbRecommendationSignals::class);
        $this->app->bind(\App\Business\Certificados\Contracts\CertificateRepository::class, \App\DataAccess\PostgreSQL\Certificados\Repositories\DbCertificateRepository::class);
        $this->app->bind(\App\Business\Usuarios\Contracts\PasswordResetRepository::class, \App\DataAccess\PostgreSQL\Users\Repositories\DbPasswordResetRepository::class);
        $this->app->bind(\App\Business\Usuarios\Contracts\PasswordResetMailer::class, \App\DataAccess\Mail\LaravelPasswordResetMailer::class);
        $this->app->bind(SessionAuthenticator::class, LaravelSessionAuthenticator::class);
        $this->app->bind(
    SolicitudHabilitacionRepository::class,
    EloquentSolicitudHabilitacionRepository::class
);
        $this->app->bind(InscripcionRepository::class, EloquentInscripcionRepository::class);
        $this->app->bind(StudentEligibility::class, EloquentStudentEligibility::class);
    }
}