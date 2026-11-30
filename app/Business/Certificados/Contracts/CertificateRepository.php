<?php

namespace App\Business\Certificados\Contracts;

interface CertificateRepository
{
    /**
     * Inscripción del estudiante en el curso con su estado de participación.
     *
     * @return array{enrollmentId: int, participation: string, courseStatus: string}|null
     */
    public function enrollment(string $studentId, string $courseId): ?array;

    public function codeFor(int $enrollmentId, string $courseId): ?string;

    /** Devuelve false si el código ya existe (colisión). */
    public function create(int $enrollmentId, string $courseId, string $code): bool;

    /**
     * @return array{code: string, issuedAt: string, studentName: string, courseTitle: string, category: ?string,
     *   tutorName: string, startDate: ?string, endDate: ?string, modality: ?string, topics: int}|null
     */
    public function findByCode(string $code): ?array;

    /** @return list<string> cursos del estudiante que ya admiten certificado */
    public function eligibleCourseIds(string $studentId): array;
}
