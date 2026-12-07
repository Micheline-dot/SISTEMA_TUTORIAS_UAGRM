<?php

namespace App\Presentation\Livewire\Reportes;

use App\Business\Reportes\DTO\ReportPeriod;
use App\Business\Reportes\Exceptions\InvalidReportPeriod;
use App\Business\Reportes\UseCases\GetAdminAnalytics;
use App\Business\Reportes\UseCases\GetAdminReport;
use App\Presentation\Http\CsvResponse;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** CU22 Generar reportes (administrador) + (+) CU33 reportes analíticos por pestañas. */
final class ReportesAdmin extends Component
{
    public const VISTAS = [
        'general' => 'General',
        'demanda' => 'Demanda y oferta',
        'participacion' => 'Asistencia y cupos',
        'calidad' => 'Calidad y moderación',
        'horario' => 'Horario académico',
    ];

    private const DIAS = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];

    #[Url(except: '')]
    public string $desde = '';

    #[Url(except: '')]
    public string $hasta = '';

    #[Url(except: 'general')]
    public string $vista = 'general';

    protected GetAdminReport $reporte;

    protected GetAdminAnalytics $analitica;

    public function boot(GetAdminReport $reporte, GetAdminAnalytics $analitica): void
    {
        $this->reporte = $reporte;
        $this->analitica = $analitica;
    }

    public function limpiar(): void
    {
        $this->desde = '';
        $this->hasta = '';
    }

    public function verVista(string $vista): void
    {
        $this->vista = array_key_exists($vista, self::VISTAS) ? $vista : 'general';
    }

    public function exportarCsv(): ?StreamedResponse
    {
        $r = $this->generar();
        if ($r === null) {
            return null;
        }

        $t = $r['totales'];
        $rows = [
            ['Reporte general - Sistema de Tutorías UAGRM'],
            ['Periodo', $this->etiquetaPeriodo($r['periodo'])],
            [],
            ['Indicador', 'Valor'],
            ['Usuarios activos', $t['usuarios_activos']],
            ['Estudiantes', $t['estudiantes']],
            ['Tutores habilitados', $t['tutores']],
            ['Solicitudes de tutor pendientes', $t['solicitudes_pendientes']],
            ['Tutorías publicadas', $t['cursos']['PUBLICADO']],
            ['Tutorías concluidas', $t['cursos']['FINALIZADO']],
            ['Tutorías canceladas', $t['cursos']['CANCELADO']],
            ['Borradores', $t['cursos']['BORRADOR']],
            ['Inscripciones', $t['inscripciones']],
            ['Inscripciones vigentes o completadas', $t['inscripciones_efectivas']],
            ['Participaciones confirmadas', $t['confirmadas']],
            ['Cancelaciones', $t['cancelaciones']],
            ['Calificaciones', $t['calificaciones']],
            ['Calificación promedio', $t['promedio_calificacion']],
            [],
            ['Mejores tutores'],
            ['Tutor', 'Promedio', 'Calificaciones', 'Tutorías', 'Inscritos'],
        ];
        foreach ($r['mejores_tutores'] as $x) {
            $rows[] = [$x['nombre'], $x['promedio'], $x['calificaciones'], $x['tutorias'], $x['inscritos']];
        }
        $rows[] = [];
        $rows[] = ['Demanda por categoría'];
        $rows[] = ['Categoría', 'Inscripciones', 'Tutorías'];
        foreach ($r['categorias'] as $x) {
            $rows[] = [$x['nombre'], $x['inscripciones'], $x['tutorias']];
        }
        $rows[] = [];
        $rows[] = ['Demanda por facultad'];
        $rows[] = ['Facultad', 'Inscripciones', 'Estudiantes'];
        foreach ($r['facultades'] as $x) {
            $rows[] = [$x['nombre'], $x['inscripciones'], $x['estudiantes']];
        }

        // (+) CU33 secciones analíticas
        $p = $r['periodo'];
        $d = $this->analitica->demanda($p);
        $rows[] = [];
        $rows[] = ['Demanda por carrera'];
        $rows[] = ['Facultad', 'Carrera', 'Inscripciones', 'Estudiantes'];
        foreach ($d['por_carrera'] as $x) {
            $rows[] = [$x['facultad'], $x['carrera'], $x['inscripciones'], $x['estudiantes']];
        }
        $rows[] = [];
        $rows[] = ['Oferta frente a demanda por categoría'];
        $rows[] = ['Categoría', 'Inscripciones', 'Tutorías vigentes', 'Cupos libres', 'Inscripciones por tutoría', 'Demanda sin oferta'];
        foreach ($d['categorias'] as $x) {
            $rows[] = [$x['nombre'], $x['inscripciones'], $x['tutorias_vigentes'], $x['cupos_libres'], $x['presion'], $x['sin_oferta'] ? 'Sí' : 'No'];
        }
        $rows[] = [];
        $rows[] = ['Estudiantes y tutores por carrera'];
        $rows[] = ['Facultad', 'Carrera', 'Estudiantes', 'Tutores', 'Estudiantes por tutor', 'Demanda sin oferta'];
        foreach ($d['carreras'] as $x) {
            $rows[] = [$x['facultad'], $x['carrera'], $x['estudiantes'], $x['tutores'], $x['por_tutor'], $x['sin_oferta'] ? 'Sí' : 'No'];
        }

        $rows[] = [];
        $rows[] = ['Evolución mensual'];
        $rows[] = ['Mes', 'Inscripciones', 'Calificaciones', 'Tutorías iniciadas', 'Solicitudes de tutor'];
        foreach ($this->analitica->evolucion($p)['meses'] as $mes => $x) {
            $rows[] = [$mes, $x['inscripciones'], $x['calificaciones'], $x['tutorias'], $x['solicitudes']];
        }

        $pa = $this->analitica->participacion($p);
        $rows[] = [];
        $rows[] = ['Asistencia, abandono y ocupación por tutoría'];
        $rows[] = ['Tutoría', 'Tutor', 'Estado', 'Cupos', 'Inscripciones', 'Vigentes', 'Asistencia (%)', 'Abandono (%)', 'Ocupación (%)'];
        foreach ($pa['tutorias'] as $x) {
            $rows[] = [$x['titulo'], $x['tutor'], $x['estado'], $x['cupos'], $x['total'], $x['efectivas'], $x['asistencia'], $x['abandono'], $x['ocupacion']];
        }
        $rows[] = [];
        $rows[] = ['Horarios más demandados'];
        $rows[] = ['Día', 'Hora', 'Inscritos', 'Tutorías'];
        foreach ($pa['horarios']['celdas'] as $dia => $horas) {
            foreach ($horas as $hora => $c) {
                $rows[] = [self::DIAS[$dia] ?? $dia, sprintf('%02d:00', $hora), $c['inscritos'], $c['tutorias']];
            }
        }

        $ca = $this->analitica->calidad($p);
        $rows[] = [];
        $rows[] = ['Encuesta de satisfacción ('.$ca['encuesta']['respuestas'].' respuestas)'];
        $rows[] = ['Pregunta', 'Respuestas', 'Resultado'];
        foreach ($ca['encuesta']['preguntas'] as $q) {
            $rows[] = [$q['texto'], $q['n'], $q['valor'] === null ? '' : ($q['tipo'] === 'ESCALA' ? $q['valor'].' / 5' : $q['valor'].'% sí')];
        }
        $rows[] = ['Tutor', 'Respuestas', 'Promedio (1-5)', 'Recomienda (%)'];
        foreach ($ca['encuesta']['por_tutor'] as $x) {
            $rows[] = [$x['nombre'], $x['respuestas'], $x['promedio'], $x['recomienda']];
        }
        $rows[] = ['Categoría', 'Respuestas', 'Promedio (1-5)', 'Recomienda (%)'];
        foreach ($ca['encuesta']['por_categoria'] as $x) {
            $rows[] = [$x['nombre'], $x['respuestas'], $x['promedio'], $x['recomienda']];
        }
        $m = $ca['moderacion'];
        $e = $ca['embudo'];
        $rows[] = [];
        $rows[] = ['Moderación y solicitudes de tutor', 'Valor'];
        $rows[] = ['Reportes pendientes', $m['pendientes']];
        $rows[] = ['Comentarios eliminados', $m['eliminados']];
        $rows[] = ['Reportes desestimados', $m['desestimados']];
        $rows[] = ['Comentarios silenciados por tutores', $m['silenciados']];
        $rows[] = ['Horas promedio de revisión', $m['horas_revision']];
        $rows[] = ['Solicitudes enviadas', $e['enviadas']];
        $rows[] = ['Solicitudes aprobadas', $e['aprobadas']];
        $rows[] = ['Solicitudes rechazadas', $e['rechazadas']];
        $rows[] = ['Días promedio de respuesta', $e['dias_respuesta']];
        $rows[] = ['Tutores habilitados', $e['tutores_habilitados']];
        $rows[] = ['Tutores con tutorías publicadas', $e['tutores_con_publicacion']];

        $h = $this->analitica->horarioAcademico();
        $rows[] = [];
        $rows[] = ['Horario académico (estado actual)', 'Valor'];
        $rows[] = ['Estudiantes activos', $h['estudiantes_activos']];
        $rows[] = ['Estudiantes con horario cargado', $h['estudiantes_con_horario']];
        $rows[] = ['Tutorías vigentes con horario', $h['tutorias_con_horario'].' de '.$h['tutorias_vigentes']];
        $rows[] = ['Compatibilidad promedio (%)', $h['compatibilidad_promedio']];
        $rows[] = ['Estudiantes con al menos una tutoría compatible (%)', $h['pct_con_alguna_compatible']];

        return CsvResponse::make('reporte-general-'.now()->format('Y-m-d').'.csv', $rows);
    }

    /** @return array<string, mixed>|null */
    private function generar(): ?array
    {
        $this->resetErrorBag('periodo');

        try {
            return $this->reporte->execute(ReportPeriod::fromInput($this->desde, $this->hasta));
        } catch (InvalidReportPeriod $e) {
            $this->addError('periodo', $e->getMessage());

            return null;
        }
    }

    private function etiquetaPeriodo(ReportPeriod $p): string
    {
        return $p->isAll() ? 'Todo el historial' : ($p->from ?? 'inicio').' a '.($p->to ?? 'hoy');
    }

    public function render(): View
    {
        $r = $this->generar() ?? $this->reporte->execute();
        $vista = array_key_exists($this->vista, self::VISTAS) ? $this->vista : 'general';
        $p = $r['periodo'];

        // Solo se calcula la pestaña visible.
        $a = match ($vista) {
            'demanda' => $this->analitica->demanda($p) + ['evolucion' => $this->analitica->evolucion($p)],
            'participacion' => $this->analitica->participacion($p),
            'calidad' => $this->analitica->calidad($p),
            'horario' => $this->analitica->horarioAcademico(),
            default => [],
        };

        return view('livewire.reportes.reportes-admin', [
            'r' => $r,
            'a' => $a,
            'vistaActual' => $vista,
            'vistas' => self::VISTAS,
            'periodo' => $this->etiquetaPeriodo($p),
        ])->layout('layouts.admin')->title('Reportes');
    }
}
