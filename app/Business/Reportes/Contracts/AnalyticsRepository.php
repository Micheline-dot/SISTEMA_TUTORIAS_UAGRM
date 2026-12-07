<?php

namespace App\Business\Reportes\Contracts;

use App\Business\Reportes\DTO\ReportPeriod;

/**
 * (+) CU33 Reportes analíticos. Consultas agregadas; los porcentajes, índices
 * y conclusiones se calculan en la capa de negocio (GetAdminAnalytics).
 * "Inscripción efectiva" = curso_inscripcion en activa, asistio o confirmada.
 */
interface AnalyticsRepository
{
    /** @return list<array{facultad: string, carrera: string, inscripciones: int, estudiantes: int}> */
    public function demandByCareer(ReportPeriod $period): array;

    /**
     * Estudiantes y tutores habilitados registrados en cada carrera.
     *
     * @return list<array{facultad: string, carrera: string, estudiantes: int, tutores: int}>
     */
    public function careerSupply(): array;

    /**
     * Totales por mes (YYYY-MM) entre $fromMonth y $toMonth inclusive.
     *
     * @return array<string, array{inscripciones: int, calificaciones: int, tutorias: int, solicitudes: int}>
     */
    public function monthly(string $fromMonth, string $toMonth): array;

    /**
     * Participación por tutoría (sin borradores), opcionalmente de un tutor.
     *
     * @return list<array{id: string, titulo: string, tutor: string, estado: string, cupos: ?int,
     *   total: int, efectivas: int, asistieron: int, confirmados: int, cancelados: int, retirados: int}>
     */
    public function participationByCourse(ReportPeriod $period, ?string $tutorId = null): array;

    /**
     * Oferta vigente frente a demanda por categoría.
     *
     * @return list<array{nombre: string, inscripciones: int, tutorias_vigentes: int, cupos_libres: int}>
     */
    public function categorySupply(ReportPeriod $period): array;

    /**
     * Inscripciones efectivas por día de la semana (1–7) y hora de inicio del
     * horario de la tutoría.
     *
     * @return list<array{dia: int, hora: int, inscritos: int, tutorias: int}>
     */
    public function scheduleDemand(ReportPeriod $period, ?string $tutorId = null): array;

    /**
     * @return array{estudiantes_activos: int, estudiantes_con_horario: int,
     *   tutorias_vigentes: int, tutorias_con_horario: int, ids_con_horario: list<string>}
     */
    public function academicScheduleUsage(int $maxUsers): array;

    /**
     * Respuestas de la encuesta con su tutor y categoría.
     *
     * @return list<array{tutor: string, categoria: string, respuestas: array<string, mixed>}>
     */
    public function surveyAnswers(ReportPeriod $period): array;

    /** @return array{pendientes: int, eliminados: int, desestimados: int, silenciados: int, horas_revision: ?float} */
    public function moderationStats(ReportPeriod $period): array;

    /**
     * @return array{pendientes: int, aprobadas: int, rechazadas: int, dias_respuesta: ?float,
     *   tutores_habilitados: int, tutores_con_publicacion: int}
     */
    public function tutorFunnel(ReportPeriod $period): array;
}
