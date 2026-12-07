<?php

namespace App\DataAccess\PostgreSQL\Reportes\Repositories;

use App\Business\Reportes\Contracts\AnalyticsRepository;
use App\Business\Reportes\DTO\ReportPeriod;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** (+) CU33 Consultas de los reportes analíticos. */
final class DbAnalyticsRepository implements AnalyticsRepository
{
    private const EFECTIVAS = ['activa', 'asistio', 'confirmada'];

    public function demandByCareer(ReportPeriod $period): array
    {
        return $this->within($this->enrollments()->whereIn('ci.estado', self::EFECTIVAS), 'i.fecha', $period)
            ->join('usuario as u', 'u.id_usuario', '=', 'i.id_usuario')
            ->leftJoin('carrera as ca', 'ca.id_carrera', '=', 'u.id_carrera')
            ->leftJoin('facultad as f', 'f.id_facultad', '=', 'ca.id_facultad')
            ->groupByRaw("COALESCE(f.nombre, u.facultad, 'Sin registrar'), COALESCE(ca.nombre, 'Sin carrera registrada')")
            ->selectRaw("COALESCE(f.nombre, u.facultad, 'Sin registrar') AS facultad, COALESCE(ca.nombre, 'Sin carrera registrada') AS carrera,
                COUNT(*) AS inscripciones, COUNT(DISTINCT u.id_usuario) AS estudiantes")
            ->orderByDesc('inscripciones')->orderBy('carrera')
            ->get()
            ->map(fn (object $r): array => [
                'facultad' => $r->facultad,
                'carrera' => $r->carrera,
                'inscripciones' => (int) $r->inscripciones,
                'estudiantes' => (int) $r->estudiantes,
            ])
            ->all();
    }

    public function careerSupply(): array
    {
        return DB::table('carrera as ca')
            ->join('facultad as f', 'f.id_facultad', '=', 'ca.id_facultad')
            ->where('ca.activo', true)
            ->selectRaw("f.nombre AS facultad, ca.nombre AS carrera,
                (SELECT COUNT(*) FROM usuario u JOIN estudiante e ON e.id_estudiante = u.id_usuario
                  WHERE u.id_carrera = ca.id_carrera AND u.activo) AS estudiantes,
                (SELECT COUNT(*) FROM usuario u JOIN tutor t ON t.id_tutor = u.id_usuario
                  WHERE u.id_carrera = ca.id_carrera AND u.activo AND t.habilitado) AS tutores")
            ->orderBy('f.nombre')->orderBy('ca.nombre')
            ->get()
            ->map(fn (object $r): array => [
                'facultad' => $r->facultad,
                'carrera' => $r->carrera,
                'estudiantes' => (int) $r->estudiantes,
                'tutores' => (int) $r->tutores,
            ])
            ->all();
    }

    public function monthly(string $fromMonth, string $toMonth): array
    {
        $from = $fromMonth.'-01';
        $to = date('Y-m-t', strtotime($toMonth.'-01'));
        $count = fn (Builder $q, string $col): array => $q
            ->whereBetween(DB::raw("({$col})::date"), [$from, $to])
            ->selectRaw("to_char({$col}, 'YYYY-MM') AS mes, COUNT(*) AS n")
            ->groupBy('mes')
            ->pluck('n', 'mes')->map(fn ($v) => (int) $v)->all();

        $series = [
            'inscripciones' => $count($this->enrollments()->whereIn('ci.estado', self::EFECTIVAS), 'i.fecha'),
            'calificaciones' => $count(DB::table('calificacion_resena'), 'fecha'),
            'tutorias' => $count(DB::table('curso')->whereIn('estado', ['PUBLICADO', 'FINALIZADO', 'CANCELADO']), 'fecha_inicio'),
            'solicitudes' => $count(DB::table('solicitud_habilitacion'), 'fecha'),
        ];

        $result = [];
        for ($m = $fromMonth; $m <= $toMonth; $m = date('Y-m', strtotime($m.'-01 +1 month'))) {
            $result[$m] = array_map(fn (array $s): int => $s[$m] ?? 0, $series);
        }

        return $result;
    }

    public function participationByCourse(ReportPeriod $period, ?string $tutorId = null): array
    {
        $stats = $this->within($this->enrollments(), 'i.fecha', $period)
            ->groupBy('ci.id_curso')
            ->selectRaw("ci.id_curso, COUNT(*) AS total,
                COUNT(*) FILTER (WHERE ci.estado IN ('activa','asistio','confirmada')) AS efectivas,
                COUNT(*) FILTER (WHERE ci.estado IN ('asistio','confirmada')) AS asistieron,
                COUNT(*) FILTER (WHERE ci.estado = 'confirmada') AS confirmados,
                COUNT(*) FILTER (WHERE ci.estado = 'cancelada') AS cancelados,
                COUNT(*) FILTER (WHERE ci.estado = 'eliminada') AS retirados");

        return DB::table('curso as c')
            ->join('usuario as u', 'u.id_usuario', '=', 'c.id_tutor')
            ->leftJoinSub($stats, 's', 's.id_curso', '=', 'c.id_curso')
            ->where('c.estado', '<>', 'BORRADOR')
            ->when($tutorId !== null, fn (Builder $q) => $q->where('c.id_tutor', (int) $tutorId))
            ->orderByRaw('COALESCE(s.total, 0) DESC, c.id_curso DESC')
            ->get(['c.id_curso', 'c.titulo', 'c.estado', 'c.cupos', 'u.nombres', 'u.apellidos',
                's.total', 's.efectivas', 's.asistieron', 's.confirmados', 's.cancelados', 's.retirados'])
            ->map(fn (object $r): array => [
                'id' => (string) $r->id_curso,
                'titulo' => $r->titulo ?? 'Tutoría sin título',
                'tutor' => trim($r->nombres.' '.$r->apellidos),
                'estado' => $r->estado,
                'cupos' => $r->cupos === null ? null : (int) $r->cupos,
                'total' => (int) ($r->total ?? 0),
                'efectivas' => (int) ($r->efectivas ?? 0),
                'asistieron' => (int) ($r->asistieron ?? 0),
                'confirmados' => (int) ($r->confirmados ?? 0),
                'cancelados' => (int) ($r->cancelados ?? 0),
                'retirados' => (int) ($r->retirados ?? 0),
            ])
            ->all();
    }

    public function categorySupply(ReportPeriod $period): array
    {
        $demand = $this->within($this->enrollments()->whereIn('ci.estado', self::EFECTIVAS), 'i.fecha', $period)
            ->join('curso as c', 'c.id_curso', '=', 'ci.id_curso')
            ->groupBy('c.id_categoria')
            ->selectRaw('c.id_categoria, COUNT(*) AS inscripciones');

        // Tutorías vigentes: publicadas y sin terminar; cupos libres = cupos − inscritos efectivos.
        $supply = DB::table('curso as c')
            ->where('c.estado', 'PUBLICADO')
            ->where(fn (Builder $q) => $q->whereNull('c.fecha_finalizacion')->orWhere('c.fecha_finalizacion', '>=', date('Y-m-d')))
            ->groupBy('c.id_categoria')
            ->selectRaw("c.id_categoria, COUNT(*) AS vigentes,
                SUM(GREATEST(COALESCE(c.cupos, 0) - (SELECT COUNT(*) FROM curso_inscripcion ci
                    WHERE ci.id_curso = c.id_curso AND ci.estado IN ('activa','asistio','confirmada')), 0)) AS libres");

        return DB::table('categoria as cat')
            ->leftJoinSub($demand, 'd', 'd.id_categoria', '=', 'cat.id_categoria')
            ->leftJoinSub($supply, 's', 's.id_categoria', '=', 'cat.id_categoria')
            ->orderByRaw('COALESCE(d.inscripciones, 0) DESC, cat.nombre')
            ->get(['cat.nombre', 'd.inscripciones', 's.vigentes', 's.libres'])
            ->map(fn (object $r): array => [
                'nombre' => $r->nombre,
                'inscripciones' => (int) ($r->inscripciones ?? 0),
                'tutorias_vigentes' => (int) ($r->vigentes ?? 0),
                'cupos_libres' => (int) ($r->libres ?? 0),
            ])
            ->all();
    }

    public function scheduleDemand(ReportPeriod $period, ?string $tutorId = null): array
    {
        $enrolled = $this->within($this->enrollments()->whereIn('ci.estado', self::EFECTIVAS), 'i.fecha', $period)
            ->groupBy('ci.id_curso')
            ->selectRaw('ci.id_curso, COUNT(*) AS inscritos');

        return DB::table('horario_curso as h')
            ->join('curso as c', 'c.id_curso', '=', 'h.id_curso')
            ->leftJoinSub($enrolled, 'e', 'e.id_curso', '=', 'h.id_curso')
            ->where('c.estado', '<>', 'BORRADOR')
            ->when($tutorId !== null, fn (Builder $q) => $q->where('c.id_tutor', (int) $tutorId))
            ->groupByRaw('h.dia_semana, EXTRACT(HOUR FROM h.hora_inicio)')
            ->selectRaw('h.dia_semana AS dia, EXTRACT(HOUR FROM h.hora_inicio)::int AS hora,
                COALESCE(SUM(e.inscritos), 0) AS inscritos, COUNT(DISTINCT h.id_curso) AS tutorias')
            ->orderBy('dia')->orderBy('hora')
            ->get()
            ->map(fn (object $r): array => [
                'dia' => (int) $r->dia,
                'hora' => (int) $r->hora,
                'inscritos' => (int) $r->inscritos,
                'tutorias' => (int) $r->tutorias,
            ])
            ->all();
    }

    public function academicScheduleUsage(int $maxUsers): array
    {
        $students = DB::table('estudiante as e')
            ->join('usuario as u', 'u.id_usuario', '=', 'e.id_estudiante')
            ->where('u.activo', true);

        $withSchedule = (clone $students)
            ->whereExists(fn (Builder $q) => $q->select(DB::raw(1))->from('horario_academico as h')->whereColumn('h.id_usuario', 'u.id_usuario'));

        $vigentes = DB::table('curso as c')
            ->where('c.estado', 'PUBLICADO')
            ->where(fn (Builder $q) => $q->whereNull('c.fecha_finalizacion')->orWhere('c.fecha_finalizacion', '>=', date('Y-m-d')));

        return [
            'estudiantes_activos' => (clone $students)->count(),
            'estudiantes_con_horario' => (clone $withSchedule)->count(),
            'tutorias_vigentes' => (clone $vigentes)->count(),
            'tutorias_con_horario' => (clone $vigentes)
                ->whereExists(fn (Builder $q) => $q->select(DB::raw(1))->from('horario_curso as h')->whereColumn('h.id_curso', 'c.id_curso'))
                ->count(),
            'ids_con_horario' => $withSchedule->orderBy('u.id_usuario')->limit($maxUsers)
                ->pluck('u.id_usuario')->map(fn ($id) => (string) $id)->all(),
        ];
    }

    public function surveyAnswers(ReportPeriod $period): array
    {
        return $this->within(
            DB::table('formulario as f')
                ->join('calificacion_resena as cr', 'cr.id_calificacion', '=', 'f.id_calificacion')
                ->join('curso as c', 'c.id_curso', '=', 'cr.id_curso')
                ->join('usuario as u', 'u.id_usuario', '=', 'c.id_tutor')
                ->leftJoin('categoria as cat', 'cat.id_categoria', '=', 'c.id_categoria'),
            'cr.fecha',
            $period,
        )->get(['u.nombres', 'u.apellidos', 'cat.nombre as categoria', 'f.preguntas'])
            ->map(function (object $r): array {
                $answers = [];
                foreach (json_decode((string) $r->preguntas, true) ?: [] as $item) {
                    if (isset($item['clave'])) {
                        $answers[$item['clave']] = $item['respuesta'] ?? null;
                    }
                }

                return [
                    'tutor' => trim($r->nombres.' '.$r->apellidos),
                    'categoria' => $r->categoria ?? 'Sin categoría',
                    'respuestas' => $answers,
                ];
            })
            ->all();
    }

    public function moderationStats(ReportPeriod $period): array
    {
        $r = $this->within(DB::table('reporte_resena as rr'), 'rr.creado_en', $period)
            ->selectRaw("COUNT(*) FILTER (WHERE estado = 'PENDIENTE') AS pendientes,
                COUNT(*) FILTER (WHERE estado = 'ELIMINADO') AS eliminados,
                COUNT(*) FILTER (WHERE estado = 'DESESTIMADO') AS desestimados,
                AVG(EXTRACT(EPOCH FROM (revisado_en - creado_en)) / 3600) FILTER (WHERE revisado_en IS NOT NULL) AS horas")
            ->first();

        return [
            'pendientes' => (int) $r->pendientes,
            'eliminados' => (int) $r->eliminados,
            'desestimados' => (int) $r->desestimados,
            'silenciados' => DB::table('calificacion_resena')->where('comentario_oculto', true)->count(),
            'horas_revision' => $r->horas === null ? null : round((float) $r->horas, 1),
        ];
    }

    public function tutorFunnel(ReportPeriod $period): array
    {
        $r = $this->within(DB::table('solicitud_habilitacion as s'), 's.fecha', $period)
            ->selectRaw("COUNT(*) FILTER (WHERE estado = 'pendiente') AS pendientes,
                COUNT(*) FILTER (WHERE estado = 'aprobada') AS aprobadas,
                COUNT(*) FILTER (WHERE estado = 'rechazada') AS rechazadas,
                AVG(fecha_revision::date - fecha::date) FILTER (WHERE fecha_revision IS NOT NULL) AS dias")
            ->first();

        $tutors = DB::table('tutor as t')
            ->join('usuario as u', 'u.id_usuario', '=', 't.id_tutor')
            ->where('t.habilitado', true)
            ->where('u.activo', true);

        return [
            'pendientes' => (int) $r->pendientes,
            'aprobadas' => (int) $r->aprobadas,
            'rechazadas' => (int) $r->rechazadas,
            'dias_respuesta' => $r->dias === null ? null : round((float) $r->dias, 1),
            'tutores_habilitados' => (clone $tutors)->count(),
            'tutores_con_publicacion' => $tutors
                ->whereExists(fn (Builder $q) => $q->select(DB::raw(1))->from('curso as c')
                    ->whereColumn('c.id_tutor', 't.id_tutor')->whereIn('c.estado', ['PUBLICADO', 'FINALIZADO']))
                ->count(),
        ];
    }

    private function enrollments(): Builder
    {
        return DB::table('curso_inscripcion as ci')->join('inscripcion as i', 'i.id_inscripcion', '=', 'ci.id_inscripcion');
    }

    private function within(Builder $query, string $column, ReportPeriod $period): Builder
    {
        return $query
            ->when($period->from !== null, fn (Builder $q) => $q->whereDate($column, '>=', $period->from))
            ->when($period->to !== null, fn (Builder $q) => $q->whereDate($column, '<=', $period->to));
    }
}
