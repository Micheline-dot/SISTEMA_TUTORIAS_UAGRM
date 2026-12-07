<?php

namespace Tests\Integration\Flows;

use App\Business\Calificaciones\UseCases\RateTutor;
use App\Business\Cursos\UseCases\ManageTutorCourse;
use App\Business\Inscripciones\UseCases\CancelEnrollment;
use App\Business\Inscripciones\UseCases\EnrollStudent;
use App\Business\Reportes\DTO\ReportPeriod;
use App\Business\Reportes\Exceptions\InvalidReportPeriod;
use App\Business\CatalogoAcademico\UseCases\ManageAcademicCatalog;
use App\Business\Calificaciones\UseCases\ModerateReviews;
use App\Business\Cursos\UseCases\ManageCourseSchedule;
use App\Business\Horarios\DTO\AcademicBlock;
use App\Business\Horarios\UseCases\ManageAcademicSchedule;
use App\Business\Reportes\UseCases\GetAdminAnalytics;
use App\Business\Reportes\UseCases\GetAdminReport;
use App\Business\Usuarios\UseCases\ChooseCareer;
use Illuminate\Support\Facades\DB;
use App\Business\Reportes\UseCases\GetTutorReport;
use App\Presentation\Livewire\Reportes\ReportesAdmin;
use Livewire\Livewire;

/** CU22 Reportes del administrador · CU23 Reportes del tutor. */
final class ReportesFlowTest extends FlowTestCase
{
    private string $bestTutor;

    private string $otherTutor;

    private string $courseA;

    private string $courseB;

    private string $courseZ;

    /** @var list<string> */
    private array $students;

    protected function setUp(): void
    {
        parent::setUp();

        // Tutor 1: A (3 inscritos de 4, calificaciones 5 y 4) y B (1 inscrito, 1 cancelación, calificación 3)
        // Tutor 2: Z (2 inscritos, calificaciones 5 y 5) → 6 inscripciones efectivas en total
        $this->otherTutor = $this->tutor('Uno');
        $this->bestTutor = $this->tutor('Dos');
        $this->courseA = $this->publishedCourse($this->otherTutor, 'Curso A', 4, 0, 0);
        $this->courseB = $courseB = $this->publishedCourse($this->otherTutor, 'Curso B', 10, 1);
        $this->courseZ = $courseZ = $this->publishedCourse($this->bestTutor, 'Curso Z', 5, 0);

        $this->students = $s = [$this->student(1), $this->student(1), $this->student(1), $this->student(2)];
        foreach ([0, 1, 2] as $i) {
            app(EnrollStudent::class)->execute($s[$i], $this->courseA);
        }
        app(EnrollStudent::class)->execute($s[0], $courseB);
        app(EnrollStudent::class)->execute($s[3], $courseB);
        app(CancelEnrollment::class)->execute($s[3], $courseB, 'Cruce de horario');
        app(EnrollStudent::class)->execute($s[1], $courseZ);
        app(EnrollStudent::class)->execute($s[3], $courseZ);

        $rate = app(RateTutor::class);
        foreach ([[$this->otherTutor, $s[0], $this->courseA, 5], [$this->otherTutor, $s[1], $this->courseA, 4], [$this->otherTutor, $s[0], $courseB, 3], [$this->bestTutor, $s[1], $courseZ, 5], [$this->bestTutor, $s[3], $courseZ, 5]] as [$t, $st, $c, $score]) {
            $this->participate($t, $st, $c);
            $rate->rate($st, $c, $score, 'Reseña de prueba número '.$score);
        }
        app(ManageTutorCourse::class)->finalize($this->otherTutor, $this->courseA);
    }

    public function test_reporte_del_tutor(): void
    {
        $r = app(GetTutorReport::class)->execute($this->otherTutor);

        $this->assertSame(1, $r['resumen']['publicadas']);
        $this->assertSame(1, $r['resumen']['concluidas']);
        $this->assertSame(4, $r['resumen']['total_inscritos']);
        $this->assertSame(2.0, $r['resumen']['promedio_inscritos']);
        $this->assertSame(4.0, $r['resumen']['promedio_calificacion']);
        $this->assertSame($this->courseA, $r['mejor_tutoria']['tutoria']['id']);
        $this->assertSame(75, $r['tutorias'][array_search($this->courseA, array_column($r['tutorias'], 'id'))]['ocupacion']);
    }

    public function test_reporte_del_administrador(): void
    {
        $r = app(GetAdminReport::class)->execute();

        $this->assertSame(6, $r['totales']['inscripciones_efectivas']);
        $this->assertSame(1, $r['totales']['cancelaciones']);
        $this->assertSame(5, $r['totales']['calificaciones']);
        $this->assertSame($this->bestTutor, $r['mejor_tutor']['id']);
        $this->assertSame(5.0, $r['mejor_tutor']['promedio']);
        $this->assertSame(5, $r['categoria_mas_solicitada']['inscripciones']);
        $this->assertSame($this->faculty(1), $r['facultad_mas_solicitada']['nombre']);
    }

    public function test_periodo_filtra_y_se_valida(): void
    {
        $future = ReportPeriod::fromInput($this->date(1), $this->date(10));
        $r = app(GetAdminReport::class)->execute($future);

        $this->assertSame(0, $r['totales']['inscripciones']);
        $this->assertNull($r['mejor_tutor']);

        $this->expectException(InvalidReportPeriod::class);
        ReportPeriod::fromInput($this->date(10), $this->date(1));
    }

    public function test_pantallas_y_exportacion(): void
    {
        $this->actingAs($this->user($this->adminId))->get('/administracion/reportes')->assertOk()->assertSee('Tutor Dos');
        $this->actingAs($this->user($this->otherTutor))->get('/tutor/reportes')->assertOk()->assertSee('Curso A')->assertDontSee('Curso Z');
        $this->actingAs($this->user($this->otherTutor))->get('/administracion/reportes')->assertForbidden();

        Livewire::actingAs($this->user($this->adminId))
            ->test(ReportesAdmin::class)
            ->call('exportarCsv')
            ->assertFileDownloaded('reporte-general-'.date('Y-m-d').'.csv');
    }

    // ---- (+) CU33 reportes analíticos ----

    public function test_asistencia_abandono_y_ocupacion(): void
    {
        // A: 3 inscritos (2 confirmados) de 4 cupos · B: 2 (1 confirmado, 1 cancelado) de 10 · Z: 2 confirmados de 5
        $a = app(GetAdminAnalytics::class)->participacion();
        $this->assertSame(['inscripciones' => 7, 'asistencia' => 71, 'abandono' => 14, 'ocupacion' => 32, 'llenas' => 0, 'cupos_libres' => 13], $a['resumen']);

        $b = $a['tutorias'][array_search($this->courseB, array_column($a['tutorias'], 'id'))];
        $this->assertSame([50, 50, 10], [$b['asistencia'], $b['abandono'], $b['ocupacion']]);

        $t = app(GetTutorReport::class)->execute($this->otherTutor);
        $this->assertSame(60, $t['participacion']['asistencia']);
        $this->assertSame(20, $t['participacion']['abandono']);
        $this->assertSame(67, $t['tutorias'][array_search($this->courseA, array_column($t['tutorias'], 'id'))]['asistencia']);
    }

    public function test_demanda_por_carrera_y_demanda_sin_oferta(): void
    {
        $catalog = app(ManageAcademicCatalog::class);
        $facultyId = (string) DB::table('facultad')->where('nombre', $this->faculty(1))->value('id_facultad');
        $career = $catalog->createCareer($facultyId, 'Ingeniería Informática', 'INF');
        app(ChooseCareer::class)->execute($this->students[0], $career);

        $d = app(GetAdminAnalytics::class)->demanda();

        // students[0] tiene 2 inscripciones vigentes (A y B); el resto aún no elige carrera.
        $porCarrera = array_column($d['por_carrera'], null, 'carrera');
        $this->assertSame(2, $porCarrera['Ingeniería Informática']['inscripciones']);
        $sinCarrera = array_filter($d['por_carrera'], fn ($x) => $x['carrera'] === 'Sin carrera registrada');
        $this->assertSame(4, array_sum(array_column($sinCarrera, 'inscripciones'))); // separadas por facultad

        // Categoría 0: 5 inscripciones y solo Z vigente (A concluyó) → 5 por tutoría: falta oferta.
        $cat = array_column($d['categorias'], null, 'nombre');
        $cat0 = $cat[DB::table('categoria')->where('id_categoria', $this->categoryId(0))->value('nombre')];
        $this->assertSame([5, 1, 3, 5.0, true], [$cat0['inscripciones'], $cat0['tutorias_vigentes'], $cat0['cupos_libres'], $cat0['presion'], $cat0['sin_oferta']]);
        $cat1 = $cat[DB::table('categoria')->where('id_categoria', $this->categoryId(1))->value('nombre')];
        $this->assertFalse($cat1['sin_oferta']);

        // La carrera tiene un estudiante y ningún tutor.
        $this->assertSame('Ingeniería Informática', $d['brechas']['carreras'][0]['carrera']);
    }

    public function test_evolucion_mensual_y_horarios_mas_demandados(): void
    {
        $e = app(GetAdminAnalytics::class)->evolucion();
        $this->assertCount(12, $e['meses']);
        $this->assertSame(6, $e['meses'][date('Y-m')]['inscripciones']);
        $this->assertSame(5, $e['meses'][date('Y-m')]['calificaciones']);

        app(ManageCourseSchedule::class)->save($this->bestTutor, $this->courseZ, [['day' => 1, 'start' => '10:00', 'end' => '12:00']], 'Aula 10');
        app(ManageCourseSchedule::class)->save($this->otherTutor, $this->courseB, [['day' => 3, 'start' => '18:30', 'end' => '20:00']], null);

        $mapa = app(GetAdminAnalytics::class)->participacion()['horarios'];
        $this->assertSame(range(10, 18), $mapa['horas']);
        $this->assertSame(2, $mapa['celdas'][1][10]['inscritos']);
        $this->assertSame(1, $mapa['celdas'][3][18]['inscritos']);
        $this->assertSame(100, $mapa['celdas'][1][10]['nivel']);
        $this->assertSame(['dia' => 1, 'hora' => 10, 'inscritos' => 2, 'tutorias' => 1], $mapa['top'][0]);

        // El tutor solo ve sus horarios.
        $propio = app(GetTutorReport::class)->execute($this->otherTutor)['horarios'];
        $this->assertSame([3], array_keys($propio['celdas']));
    }

    public function test_encuesta_moderacion_y_embudo_de_tutores(): void
    {
        app(RateTutor::class)->answerSurvey($this->students[1], $this->courseZ, ['claridad' => 5, 'puntualidad' => 4, 'material' => 3, 'recomienda' => 'SI']);
        app(RateTutor::class)->answerSurvey($this->students[3], $this->courseZ, ['claridad' => 3, 'puntualidad' => 4, 'material' => 5, 'recomienda' => 'NO']);

        $review = (string) DB::table('calificacion_resena')->where('id_curso', $this->courseZ)->orderBy('id_calificacion')->value('id_calificacion');
        app(ModerateReviews::class)->hide($this->bestTutor, $review);
        app(ModerateReviews::class)->report($this->bestTutor, $review, 'Lenguaje ofensivo hacia el tutor');

        $c = app(GetAdminAnalytics::class)->calidad();

        $this->assertSame(2, $c['encuesta']['respuestas']);
        $this->assertSame(4.0, $c['encuesta']['preguntas']['claridad']['valor']);
        $this->assertSame(50, $c['encuesta']['preguntas']['recomienda']['valor']);
        $this->assertSame(['nombre' => 'Tutor Dos', 'respuestas' => 2, 'promedio' => 4.0, 'recomienda' => 50], $c['encuesta']['por_tutor'][0]);

        $this->assertSame(1, $c['moderacion']['pendientes']);
        $this->assertSame(1, $c['moderacion']['silenciados']);

        // Ambos tutores enviaron su solicitud y fue aprobada el mismo día.
        $e = $c['embudo'];
        $this->assertSame([2, 2, 0, 0.0, 100], [$e['enviadas'], $e['aprobadas'], $e['rechazadas'], $e['dias_respuesta'], $e['tasa_aprobacion']]);
        $this->assertSame([2, 2], [$e['tutores_habilitados'], $e['tutores_con_publicacion']]);
    }

    public function test_compatibilidad_con_el_horario_academico(): void
    {
        app(ManageCourseSchedule::class)->save($this->bestTutor, $this->courseZ, [['day' => 1, 'start' => '10:00', 'end' => '12:00']], null);
        app(ManageCourseSchedule::class)->save($this->otherTutor, $this->courseB, [['day' => 3, 'start' => '18:00', 'end' => '19:00']], null);

        // students[2] no está en B ni en Z; su clase del lunes choca con Z, B queda libre.
        app(ManageAcademicSchedule::class)->add($this->students[2], new AcademicBlock(null, 1, '09:00', '11:00', 'CLASE', 'Física I'));

        $h = app(GetAdminAnalytics::class)->horarioAcademico();

        $this->assertSame(1, $h['estudiantes_con_horario']);
        $this->assertSame([2, 2], [$h['tutorias_vigentes'], $h['tutorias_con_horario']]);
        $this->assertSame(1, $h['evaluados']);
        $this->assertSame(50, $h['compatibilidad_promedio']);
        $this->assertSame(100, $h['pct_con_alguna_compatible']);
    }

    public function test_pestanas_de_reportes_analiticos(): void
    {
        $component = Livewire::actingAs($this->user($this->adminId))->test(ReportesAdmin::class);

        foreach (['demanda' => 'Evolución mensual', 'participacion' => 'Horarios más demandados', 'calidad' => 'Embudo de tutores', 'horario' => 'Compatibilidad promedio'] as $vista => $texto) {
            $component->call('verVista', $vista)->assertOk()->assertSee($texto);
        }
        $component->call('verVista', 'inexistente')->assertSet('vista', 'general')->assertSee('Mejores tutores');

        $this->actingAs($this->user($this->otherTutor))->get('/tutor/reportes')->assertOk()->assertSee('Tasa de asistencia')->assertSee('Horarios con más inscritos');
    }
}
