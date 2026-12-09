<?php

namespace App\Business\Inscripciones\UseCases;

use App\Business\Inscripciones\Contracts\InscripcionRepository;
use App\Business\Inscripciones\Contracts\StudentEligibility;
use App\Business\Inscripciones\Exceptions\AlreadyEnrolled;
use App\Business\Inscripciones\Exceptions\AttendanceAlreadyVerified;
use App\Business\Inscripciones\Exceptions\CannotEnrollOwnCourse;
use App\Business\Inscripciones\Exceptions\EnrollmentRuleViolation;
use App\Business\Inscripciones\Exceptions\CourseFull;
use App\Business\Inscripciones\Exceptions\CourseNotAvailable;
use App\Business\Inscripciones\Exceptions\ProfileIncompleteForEnrollment;
use App\Business\Inscripciones\Exceptions\StudentNotEligible;
use App\Business\Shared\Contracts\TransactionManager;

final class EnrollStudent
{
    public function __construct(
        private readonly InscripcionRepository $inscripciones,
        private readonly StudentEligibility $studentEligibility,
        private readonly TransactionManager $transactions,
    ) {}

    public function execute(string $studentId, string $courseId): int
    {
        if (! $this->studentEligibility->isEnabledStudent($studentId)) {
            throw new StudentNotEligible();
        }

        // (+) Perfil completo: facultad y, si la facultad tiene carreras, la carrera.
        $missing = $this->pendingProfileData($studentId);
        if ($missing !== []) {
            throw new ProfileIncompleteForEnrollment($missing);
        }

        return $this->transactions->run(function () use ($studentId, $courseId): int {
            $course = $this->inscripciones->bloquearCurso($courseId);

            if ($course === null || $course['estado'] !== 'PUBLICADO') {
                throw new CourseNotAvailable();
            }

            if ((string) ($course['id_tutor'] ?? '') === $studentId) {
                throw new CannotEnrollOwnCourse();
            }

            // CU15: quien fue retirado por el tutor no puede volver a inscribirse.
            if ($this->inscripciones->fueRetirado($studentId, $courseId)) {
                throw new EnrollmentRuleViolation('El tutor te retiró de esta tutoría; no puedes volver a inscribirte.');
            }

            if ($this->inscripciones->buscarInscripcionActiva($studentId, $courseId) !== null) {
                throw new AlreadyEnrolled();
            }

            if ($this->inscripciones->buscarInscripcionAnterior($studentId, $courseId) !== null) {
                throw new AttendanceAlreadyVerified();
            }

            $capacity = $course['cupos'] === null ? null : (int) $course['cupos'];

            if (
                $capacity !== null
                && $this->inscripciones->contarInscripcionesActivas($courseId) >= $capacity
            ) {
                throw new CourseFull();
            }

            return $this->inscripciones->crear($studentId, $courseId);
        });
    }

    /**
     * (+) Datos del perfil que faltan para poder inscribirse (vacío si está completo).
     *
     * @return list<string>
     */
    public function pendingProfileData(string $studentId): array
    {
        return $this->studentEligibility->missingProfileData($studentId);
    }
}