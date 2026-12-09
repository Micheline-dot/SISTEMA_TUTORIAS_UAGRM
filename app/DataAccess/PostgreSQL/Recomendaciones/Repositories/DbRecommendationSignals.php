<?php

namespace App\DataAccess\PostgreSQL\Recomendaciones\Repositories;

use App\Business\Cursos\DTO\CourseStatus;
use App\Business\Recomendaciones\Contracts\RecommendationSignals;
use App\DataAccess\PostgreSQL\Courses\TextSearch;
use Illuminate\Support\Facades\DB;

/**
 * (+) CU34–CU35 Señales de recomendación calculadas en el momento sobre
 * curso_inscripcion (sin tablas extra: con cientos de tutorías es instantáneo;
 * con decenas de miles se pasaría a una vista materializada refrescada de noche).
 */
final class DbRecommendationSignals implements RecommendationSignals
{
    /** Pares (estudiante, tutoría) con inscripción efectiva. */
    private const EFECTIVAS = "SELECT DISTINCT i.id_usuario, ci.id_curso
        FROM curso_inscripcion ci JOIN inscripcion i ON i.id_inscripcion = ci.id_inscripcion
        WHERE ci.estado IN ('activa', 'asistio', 'confirmada')";

    private const INSCRITOS = 'SELECT id_curso, COUNT(*) AS n FROM ef GROUP BY id_curso';

    public function coEnrolled(string $courseId, int $limit): array
    {
        $rows = DB::select(
            'WITH ef AS ('.self::EFECTIVAS.'), n AS ('.self::INSCRITOS.")
            SELECT b.id_curso, COUNT(*) AS comunes, COUNT(*) / sqrt(MAX(na.n) * MAX(nb.n)) AS puntaje
            FROM ef a
            JOIN ef b ON b.id_usuario = a.id_usuario AND b.id_curso <> a.id_curso
            JOIN n na ON na.id_curso = a.id_curso
            JOIN n nb ON nb.id_curso = b.id_curso
            JOIN curso c ON c.id_curso = b.id_curso AND c.estado = ?
            WHERE a.id_curso = ?
            GROUP BY b.id_curso
            ORDER BY puntaje DESC, comunes DESC, b.id_curso DESC
            LIMIT ?",
            [CourseStatus::PUBLICADO->value, (int) $courseId, $limit],
        );

        return array_map(static fn (object $r): array => [
            'courseId' => (string) $r->id_curso, 'shared' => (int) $r->comunes, 'score' => (float) $r->puntaje,
        ], $rows);
    }

    public function collaborativeFor(string $userId, int $limit): array
    {
        $rows = DB::select(
            'WITH ef AS ('.self::EFECTIVAS.'), n AS ('.self::INSCRITOS.'),
            mine AS (SELECT id_curso FROM ef WHERE id_usuario = ?),
            pares AS (
                SELECT m.id_curso AS origen, b.id_curso AS destino, COUNT(*) / sqrt(MAX(nm.n) * MAX(nb.n)) AS sim
                FROM mine m
                JOIN ef a ON a.id_curso = m.id_curso AND a.id_usuario <> ?
                JOIN ef b ON b.id_usuario = a.id_usuario AND b.id_curso NOT IN (SELECT id_curso FROM mine)
                JOIN n nm ON nm.id_curso = m.id_curso
                JOIN n nb ON nb.id_curso = b.id_curso
                GROUP BY m.id_curso, b.id_curso
            )
            SELECT p.destino AS id_curso, SUM(p.sim) AS puntaje, (array_agg(o.titulo ORDER BY p.sim DESC, o.id_curso))[1] AS origen
            FROM pares p
            JOIN curso o ON o.id_curso = p.origen
            JOIN curso d ON d.id_curso = p.destino AND d.estado = ?
            GROUP BY p.destino
            ORDER BY puntaje DESC, p.destino DESC
            LIMIT ?',
            [(int) $userId, (int) $userId, CourseStatus::PUBLICADO->value, $limit],
        );

        return array_map(static fn (object $r): array => [
            'courseId' => (string) $r->id_curso, 'score' => (float) $r->puntaje, 'becauseOf' => (string) ($r->origen ?? 'otra tutoría'),
        ], $rows);
    }

    public function popular(int $limit, ?string $careerId = null, ?string $faculty = null): array
    {
        $rows = DB::table(DB::raw('('.self::EFECTIVAS.') AS ef'))
            ->join('usuario as u', 'u.id_usuario', '=', 'ef.id_usuario')
            ->join('curso as c', 'c.id_curso', '=', 'ef.id_curso')
            ->where('c.estado', CourseStatus::PUBLICADO->value)
            ->when($careerId !== null, fn ($q) => $q->where('u.id_carrera', (int) $careerId))
            ->when($faculty !== null, fn ($q) => $q->where('u.facultad', $faculty))
            ->groupBy('ef.id_curso')
            ->orderByDesc('n')->orderByDesc('ef.id_curso')
            ->limit($limit)
            ->get(['ef.id_curso', DB::raw('COUNT(*) AS n')]);

        return $rows->map(static fn (object $r): array => ['courseId' => (string) $r->id_curso, 'enrollments' => (int) $r->n])->all();
    }

    public function profileOf(string $userId): array
    {
        $r = DB::table('usuario as u')
            ->leftJoin('carrera as ca', 'ca.id_carrera', '=', 'u.id_carrera')
            ->where('u.id_usuario', (int) $userId)
            ->first(['u.id_carrera', 'ca.nombre', 'u.facultad']);

        return [
            'careerId' => $r?->id_carrera === null ? null : (string) $r->id_carrera,
            'careerName' => $r?->nombre,
            'faculty' => $r?->facultad,
        ];
    }

    public function excludedFor(string $userId): array
    {
        $taken = DB::table('curso_inscripcion as ci')
            ->join('inscripcion as i', 'i.id_inscripcion', '=', 'ci.id_inscripcion')
            ->where('i.id_usuario', (int) $userId)
            ->where('ci.estado', '<>', 'cancelada')
            ->pluck('ci.id_curso');
        $own = DB::table('curso')->where('id_tutor', (int) $userId)->pluck('id_curso');

        return $taken->merge($own)->map(static fn ($id): string => (string) $id)->unique()->values()->all();
    }

    public function similarContent(string $courseId, int $limit): array
    {
        $sim = TextSearch::available()
            ? 'similarity('.TextSearch::norm('c.titulo').', '.TextSearch::norm('o.titulo').')'
            : '0';

        $rows = DB::select(
            "SELECT c.id_curso, (o.id_categoria IS NOT NULL AND c.id_categoria = o.id_categoria) AS misma, {$sim} AS sim
            FROM curso c JOIN curso o ON o.id_curso = ?
            WHERE c.id_curso <> o.id_curso AND c.estado = ?
              AND ((o.id_categoria IS NOT NULL AND c.id_categoria = o.id_categoria) OR {$sim} >= ?)
            ORDER BY (CASE WHEN o.id_categoria IS NOT NULL AND c.id_categoria = o.id_categoria THEN 1 ELSE 0 END) + {$sim} DESC, c.id_curso DESC
            LIMIT ?",
            [(int) $courseId, CourseStatus::PUBLICADO->value, TextSearch::UMBRAL_SUGERENCIA, $limit],
        );

        return array_map(static fn (object $r): array => [
            'courseId' => (string) $r->id_curso, 'score' => ((bool) $r->misma ? 1.0 : 0.0) + (float) $r->sim, 'sameCategory' => (bool) $r->misma,
        ], $rows);
    }
}
