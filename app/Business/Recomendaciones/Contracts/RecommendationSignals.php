<?php

namespace App\Business\Recomendaciones\Contracts;

/**
 * (+) CU34–CU35 Señales para recomendar tutorías.
 *
 * "Inscripción efectiva" = curso_inscripcion.estado en activa, asistio o confirmada.
 * Solo se devuelven tutorías publicadas.
 */
interface RecommendationSignals
{
    /**
     * Filtrado colaborativo ítem-ítem: tutorías que comparten estudiantes con $courseId.
     *   puntaje = comunes / √(inscritos A · inscritos B)   (similitud coseno)
     *
     * @return list<array{courseId: string, shared: int, score: float}>
     */
    public function coEnrolled(string $courseId, int $limit): array;

    /**
     * Filtrado colaborativo para un estudiante: suma de las similitudes ítem-ítem entre
     * las tutorías de su historial y cada candidata. becauseOf = título de la tutoría de
     * su historial que más aporta (para explicar la recomendación).
     *
     * @return list<array{courseId: string, score: float, becauseOf: string}>
     */
    public function collaborativeFor(string $userId, int $limit): array;

    /**
     * Tutorías con más inscripciones efectivas; opcionalmente solo de estudiantes de
     * una carrera o de una facultad.
     *
     * @return list<array{courseId: string, enrollments: int}>
     */
    public function popular(int $limit, ?string $careerId = null, ?string $faculty = null): array;

    /** @return array{careerId: ?string, careerName: ?string, faculty: ?string} */
    public function profileOf(string $userId): array;

    /**
     * Tutorías que no se le recomiendan: en las que está inscrito, ya participó
     * o fue retirado, y las que dicta.
     *
     * @return list<string>
     */
    public function excludedFor(string $userId): array;

    /**
     * Basado en contenido: misma categoría y/o título parecido (trigramas).
     *
     * @return list<array{courseId: string, score: float, sameCategory: bool}>
     */
    public function similarContent(string $courseId, int $limit): array;
}
