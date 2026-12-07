<?php

namespace App\Business\Reportes\UseCases;

use App\Business\Horarios\DTO\CourseFit;
use App\Business\Horarios\UseCases\RecommendCourses;
use App\Business\Reportes\Contracts\AnalyticsRepository;
use App\Business\Reportes\DTO\ReportPeriod;
use App\Business\Calificaciones\SatisfactionSurvey;

/**
 * (+) CU33 Reportes analíticos del administrador.
 *
 *   asistencia  = participaciones (asistió o confirmada) / inscripciones totales
 *   abandono    = (canceladas + retiradas) / inscripciones totales
 *   ocupación   = inscripciones efectivas / cupos
 *   presión     = inscripciones del periodo / tutorías vigentes de la categoría
 *   brecha      = estudiantes de la carrera / tutores habilitados de la carrera
 */
final class GetAdminAnalytics
{
    /** Estudiantes evaluados como máximo para la compatibilidad de horario. */
    public const MAX_ESTUDIANTES_HORARIO = 150;

    /** Meses que muestra la evolución cuando no se elige periodo. */
    public const MESES_POR_DEFECTO = 12;

    /** Una categoría o carrera es "demanda sin oferta" desde este índice. */
    public const UMBRAL_PRESION = 5;

    public function __construct(
        private readonly AnalyticsRepository $analytics,
        private readonly RecommendCourses $recommend,
    ) {
    }

    public function demanda(?ReportPeriod $period = null): array
    {
        $period ??= ReportPeriod::all();

        $categorias = array_map(function (array $c): array {
            $c['presion'] = $c['tutorias_vigentes'] > 0 ? round($c['inscripciones'] / $c['tutorias_vigentes'], 1) : null;
            $c['sin_oferta'] = $c['inscripciones'] > 0
                && ($c['tutorias_vigentes'] === 0 || $c['cupos_libres'] === 0 || $c['presion'] >= self::UMBRAL_PRESION);

            return $c;
        }, $this->analytics->categorySupply($period));

        $carreras = array_map(function (array $c): array {
            $c['por_tutor'] = $c['tutores'] > 0 ? round($c['estudiantes'] / $c['tutores'], 1) : null;
            $c['sin_oferta'] = $c['estudiantes'] > 0 && ($c['tutores'] === 0 || $c['por_tutor'] >= self::UMBRAL_PRESION * 4);

            return $c;
        }, $this->analytics->careerSupply());
        usort($carreras, fn ($a, $b) => [$b['sin_oferta'], $b['estudiantes']] <=> [$a['sin_oferta'], $a['estudiantes']]);

        return [
            'periodo' => $period,
            'por_carrera' => $this->analytics->demandByCareer($period),
            'categorias' => $categorias,
            'carreras' => $carreras,
            'brechas' => [
                'categorias' => array_values(array_filter($categorias, fn ($c) => $c['sin_oferta'])),
                'carreras' => array_values(array_filter($carreras, fn ($c) => $c['sin_oferta'])),
            ],
        ];
    }

    /**
     * Serie mensual: el periodo elegido o los últimos 12 meses (máximo 36).
     *
     * @return array{meses: array<string, array<string, int>>, maximo: int}
     */
    public function evolucion(?ReportPeriod $period = null, ?string $today = null): array
    {
        $today ??= date('Y-m-d');
        $to = substr($period?->to ?? $today, 0, 7);
        $from = $period?->from !== null
            ? substr($period->from, 0, 7)
            : date('Y-m', strtotime($to.'-01 -'.(self::MESES_POR_DEFECTO - 1).' months'));
        if ($from > $to) {
            $from = $to;
        }
        $minimo = date('Y-m', strtotime($to.'-01 -35 months'));
        if ($from < $minimo) {
            $from = $minimo;
        }

        $meses = $this->analytics->monthly($from, $to);
        $maximo = 0;
        foreach ($meses as $m) {
            $maximo = max($maximo, ...array_values($m));
        }

        return ['meses' => $meses, 'maximo' => $maximo];
    }

    public function participacion(?ReportPeriod $period = null): array
    {
        $tutorias = self::conTasas($this->analytics->participationByCourse($period ?? ReportPeriod::all()));

        return [
            'resumen' => self::resumenTasas($tutorias),
            'tutorias' => $tutorias,
            'horarios' => self::mapaCalor($this->analytics->scheduleDemand($period ?? ReportPeriod::all())),
        ];
    }

    public function calidad(?ReportPeriod $period = null): array
    {
        $period ??= ReportPeriod::all();
        $respuestas = $this->analytics->surveyAnswers($period);

        $funnel = $this->analytics->tutorFunnel($period);
        $revisadas = $funnel['aprobadas'] + $funnel['rechazadas'];
        $funnel['enviadas'] = $revisadas + $funnel['pendientes'];
        $funnel['tasa_aprobacion'] = $revisadas > 0 ? (int) round($funnel['aprobadas'] * 100 / $revisadas) : null;
        $funnel['tasa_publicacion'] = $funnel['tutores_habilitados'] > 0
            ? (int) round($funnel['tutores_con_publicacion'] * 100 / $funnel['tutores_habilitados'])
            : null;

        return [
            'encuesta' => [
                'respuestas' => count($respuestas),
                'preguntas' => self::porPregunta($respuestas),
                'por_tutor' => self::agrupar($respuestas, 'tutor'),
                'por_categoria' => self::agrupar($respuestas, 'categoria'),
            ],
            'moderacion' => $this->analytics->moderationStats($period),
            'embudo' => $funnel,
        ];
    }

    /**
     * Uso del horario académico y qué tanto encajan las tutorías vigentes en él.
     */
    public function horarioAcademico(?string $today = null): array
    {
        $uso = $this->analytics->academicScheduleUsage(self::MAX_ESTUDIANTES_HORARIO);

        $evaluados = 0;
        $conAlguna = 0;
        $porcentajes = [];
        foreach ($uso['ids_con_horario'] as $id) {
            $fits = $this->recommend->fits($id, $today);
            if ($fits === []) {
                continue;
            }
            $evaluados++;
            $compatibles = count(array_filter($fits, fn (CourseFit $f) => $f->fitsCompletely()));
            $conAlguna += $compatibles > 0 ? 1 : 0;
            $porcentajes[] = $compatibles * 100 / count($fits);
        }
        unset($uso['ids_con_horario']);

        return $uso + [
            'pct_con_horario' => $uso['estudiantes_activos'] > 0 ? (int) round($uso['estudiantes_con_horario'] * 100 / $uso['estudiantes_activos']) : null,
            'pct_tutorias_con_horario' => $uso['tutorias_vigentes'] > 0 ? (int) round($uso['tutorias_con_horario'] * 100 / $uso['tutorias_vigentes']) : null,
            'evaluados' => $evaluados,
            'muestra_limitada' => $uso['estudiantes_con_horario'] > self::MAX_ESTUDIANTES_HORARIO,
            'compatibilidad_promedio' => $porcentajes === [] ? null : (int) round(array_sum($porcentajes) / count($porcentajes)),
            'pct_con_alguna_compatible' => $evaluados > 0 ? (int) round($conAlguna * 100 / $evaluados) : null,
        ];
    }

    // ---- cálculos compartidos con el reporte del tutor ----

    /**
     * @param  list<array<string, mixed>>  $tutorias  filas de participationByCourse
     * @return list<array<string, mixed>>
     */
    public static function conTasas(array $tutorias): array
    {
        return array_map(function (array $c): array {
            $c['asistencia'] = $c['total'] > 0 ? (int) round($c['asistieron'] * 100 / $c['total']) : null;
            $c['abandono'] = $c['total'] > 0 ? (int) round(($c['cancelados'] + $c['retirados']) * 100 / $c['total']) : null;
            $c['ocupacion'] = $c['cupos'] !== null && $c['cupos'] > 0 ? (int) round(min(100, $c['efectivas'] * 100 / $c['cupos'])) : null;

            return $c;
        }, $tutorias);
    }

    /** @param list<array<string, mixed>> $tutorias con tasas */
    public static function resumenTasas(array $tutorias): array
    {
        $total = array_sum(array_column($tutorias, 'total'));
        $cupos = array_sum(array_map(fn ($c) => $c['cupos'] ?? 0, array_filter($tutorias, fn ($c) => ($c['cupos'] ?? 0) > 0)));
        $efectivasConCupo = array_sum(array_map(fn ($c) => min($c['efectivas'], $c['cupos']), array_filter($tutorias, fn ($c) => ($c['cupos'] ?? 0) > 0)));
        $llenas = count(array_filter($tutorias, fn ($c) => $c['ocupacion'] === 100));

        return [
            'inscripciones' => $total,
            'asistencia' => $total > 0 ? (int) round(array_sum(array_column($tutorias, 'asistieron')) * 100 / $total) : null,
            'abandono' => $total > 0 ? (int) round((array_sum(array_column($tutorias, 'cancelados')) + array_sum(array_column($tutorias, 'retirados'))) * 100 / $total) : null,
            'ocupacion' => $cupos > 0 ? (int) round($efectivasConCupo * 100 / $cupos) : null,
            'llenas' => $llenas,
            'cupos_libres' => max(0, $cupos - $efectivasConCupo),
        ];
    }

    /**
     * Cuadrícula día × hora con la intensidad relativa (0–100) de cada celda.
     *
     * @param  list<array{dia: int, hora: int, inscritos: int, tutorias: int}>  $celdas
     * @return array{horas: list<int>, celdas: array<int, array<int, array{inscritos: int, tutorias: int, nivel: int}>>, maximo: int, top: list<array<string, int>>}
     */
    public static function mapaCalor(array $celdas): array
    {
        if ($celdas === []) {
            return ['horas' => [], 'celdas' => [], 'maximo' => 0, 'top' => []];
        }

        $horas = array_column($celdas, 'hora');
        $maximo = max(array_column($celdas, 'inscritos'));
        $grid = [];
        foreach ($celdas as $c) {
            $grid[$c['dia']][$c['hora']] = [
                'inscritos' => $c['inscritos'],
                'tutorias' => $c['tutorias'],
                'nivel' => $maximo > 0 ? (int) round($c['inscritos'] * 100 / $maximo) : 0,
            ];
        }

        $top = array_values(array_filter($celdas, fn ($c) => $c['inscritos'] > 0));
        usort($top, fn ($a, $b) => [$b['inscritos'], $a['dia'], $a['hora']] <=> [$a['inscritos'], $b['dia'], $b['hora']]);

        return [
            'horas' => range(min($horas), max($horas)),
            'celdas' => $grid,
            'maximo' => $maximo,
            'top' => array_slice($top, 0, 3),
        ];
    }

    /**
     * Promedio (escala) o % de "sí" de cada pregunta cerrada de la encuesta.
     *
     * @param  list<array{respuestas: array<string, mixed>}>  $respuestas
     */
    private static function porPregunta(array $respuestas): array
    {
        $result = [];
        foreach (SatisfactionSurvey::QUESTIONS as $clave => $q) {
            $tipo = $q["type"];
            $valores = array_values(array_filter(array_map(fn ($r) => $r['respuestas'][$clave] ?? null, $respuestas), fn ($v) => $v !== null && $v !== ''));
            if ($tipo === 'ESCALA') {
                $nums = array_map('floatval', array_filter($valores, 'is_numeric'));
                $result[$clave] = ['texto' => $q["text"], 'tipo' => 'ESCALA', 'n' => count($nums),
                    'valor' => $nums === [] ? null : round(array_sum($nums) / count($nums), 2)];
            } elseif ($tipo === "SI_NO") {
                $si = count(array_filter($valores, fn ($v) => in_array(mb_strtoupper((string) $v), ['SI', 'SÍ', '1', 'TRUE'], true)));
                $result[$clave] = ['texto' => $q["text"], 'tipo' => 'SI_NO', 'n' => count($valores),
                    'valor' => $valores === [] ? null : (int) round($si * 100 / count($valores))];
            }
        }

        return $result;
    }

    /**
     * Promedio de las preguntas de escala agrupado por tutor o categoría.
     *
     * @return list<array{nombre: string, respuestas: int, promedio: ?float, recomienda: ?int}>
     */
    private static function agrupar(array $respuestas, string $campo): array
    {
        $grupos = [];
        foreach ($respuestas as $r) {
            $grupos[$r[$campo]][] = $r;
        }

        $result = [];
        foreach ($grupos as $nombre => $lista) {
            $preguntas = self::porPregunta($lista);
            $escalas = array_filter($preguntas, fn ($p) => $p['tipo'] === 'ESCALA' && $p['valor'] !== null);
            $sino = array_values(array_filter($preguntas, fn ($p) => $p['tipo'] === 'SI_NO'));
            $result[] = [
                'nombre' => (string) $nombre,
                'respuestas' => count($lista),
                'promedio' => $escalas === [] ? null : round(array_sum(array_column($escalas, 'valor')) / count($escalas), 2),
                'recomienda' => $sino[0]['valor'] ?? null,
            ];
        }
        usort($result, fn ($a, $b) => [$b['promedio'] ?? -1, $b['respuestas']] <=> [$a['promedio'] ?? -1, $a['respuestas']]);

        return $result;
    }
}
