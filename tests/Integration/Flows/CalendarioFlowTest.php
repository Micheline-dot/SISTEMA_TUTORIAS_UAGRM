<?php

namespace Tests\Integration\Flows;

use App\Business\Calendario\UseCases\GetCalendar;
use App\Business\Calendario\UseCases\SendSessionReminders;
use App\Business\Cursos\UseCases\CourseNotOwned;
use App\Business\Cursos\UseCases\CourseRuleViolation;
use App\Business\Cursos\UseCases\ManageCourseSchedule;
use App\Business\Cursos\UseCases\ManageSyllabus;
use App\Business\Inscripciones\UseCases\CancelEnrollment;
use App\Business\Inscripciones\UseCases\EnrollStudent;
use App\Business\Notificaciones\UseCases\GestionarMisNotificaciones;
use App\Presentation\Livewire\Calendario\MiCalendario;
use App\Presentation\Livewire\Cursos\GestionarTutoria;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/** (+) CU26 Calendario y recordatorios, con el horario definido en la TUTORÍA (no por tema). */
final class CalendarioFlowTest extends FlowTestCase
{
    private string $tutor;

    private string $course;

    private ManageCourseSchedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tutor = $this->tutor();
        $this->course = $this->publishedCourse($this->tutor, 'Estadística', startInDays: 0);
        $this->schedule = app(ManageCourseSchedule::class);
    }

    /** Día de la semana (1 = lunes … 7 = domingo) de la fecha dentro de $days días. */
    private function dow(int $days): int
    {
        return (int) date('N', strtotime("{$days} days"));
    }

    public function test_horario_de_la_tutoria_y_validaciones(): void
    {
        $saved = $this->schedule->save($this->tutor, $this->course, [
            ['day' => 3, 'start' => '18:30', 'end' => '20:00'],
            ['day' => 1, 'start' => '18:30', 'end' => '20:00'],
            ['day' => 5, 'start' => '', 'end' => ''], // fila vacía: se ignora
        ], 'https://meet.google.com/abc-defg-hij');

        $this->assertCount(2, $saved->slots);
        $this->assertSame('Lunes 18:30–20:00 · Miércoles 18:30–20:00', $saved->summary());
        $this->assertTrue($saved->locationIsLink());

        $invalid = [
            [[['day' => 1, 'start' => '25:00', 'end' => '26:00']], null],
            [[['day' => 1, 'start' => '10:00', 'end' => '09:00']], null],
            [[['day' => 9, 'start' => '10:00', 'end' => '11:00']], null],
            [[['day' => 2, 'start' => '10:00', 'end' => '12:00'], ['day' => 2, 'start' => '11:00', 'end' => '13:00']], null],
            [[['day' => 1, 'start' => '10:00', 'end' => '11:00']], 'javascript:alert(1)'],
        ];
        foreach ($invalid as [$rows, $place]) {
            try {
                $this->schedule->save($this->tutor, $this->course, $rows, $place);
                $this->fail('Aceptó un horario inválido.');
            } catch (CourseRuleViolation) {
                $this->addToAssertionCount(1);
            }
        }

        $this->expectException(CourseNotOwned::class);
        $this->schedule->save($this->tutor(), $this->course, [['day' => 1, 'start' => '10:00', 'end' => '11:00']], 'Aula 1');
    }

    public function test_calendario_del_estudiante_y_del_tutor(): void
    {
        $this->schedule->save($this->tutor, $this->course, [['day' => $this->dow(2), 'start' => '09:00', 'end' => '11:00']], 'Aula 236');
        $topic = (string) DB::table('temario')->where('id_curso', (int) $this->course)->value('id_temario');
        app(ManageSyllabus::class)->updateTopic($this->tutor, $this->course, $topic, 'Probabilidad', $this->date(2), 'PENDIENTE');
        $student = $this->student();
        app(EnrollStudent::class)->execute($student, $this->course);

        $calendar = app(GetCalendar::class);
        $week = $calendar->week($student, $this->date(2));
        $this->assertCount(7, $week['days']);
        $session = $week['days'][$this->date(2)][0];
        $this->assertSame('Probabilidad', $session->topicName); // tema programado ese día
        $this->assertSame('09:00', $session->startTime);
        $this->assertSame('ESTUDIANTE', $session->role);
        $this->assertSame('TUTOR', $calendar->upcoming($this->tutor)[0]->role);

        // Una semana después hay otra sesión (sin tema asignado).
        $next = $calendar->week($student, $this->date(9))['days'][$this->date(9)][0];
        $this->assertSame('Sesión de tutoría', $next->topicName);

        Livewire::actingAs($this->user($student))->test(MiCalendario::class, [])->set('semana', $this->date(2))
            ->assertSee('Probabilidad')->assertSee('Aula 236')->assertSee('09:00');
        $this->actingAs($this->user($student))->get('/calendario')->assertOk();
        $this->actingAs($this->user($this->adminId))->get('/calendario')->assertForbidden();

        app(CancelEnrollment::class)->execute($student, $this->course, 'Ya no puedo asistir');
        $this->assertSame([], $calendar->week($student, $this->date(2))['days'][$this->date(2)]);
    }

    public function test_recordatorio_una_sola_vez_y_aviso_al_cambiar_el_horario(): void
    {
        $this->schedule->save($this->tutor, $this->course, [['day' => $this->dow(1), 'start' => '10:00', 'end' => '12:00']], 'Aula 5');
        $student = $this->student();
        app(EnrollStudent::class)->execute($student, $this->course);
        $notifications = app(GestionarMisNotificaciones::class);
        $reminders = app(SendSessionReminders::class);
        $now = new \DateTimeImmutable($this->date(0).' 12:00');

        $before = $notifications->contarNoLeidas($student);
        $this->assertSame(1, $reminders->execute($now));
        $this->assertSame($before + 1, $notifications->contarNoLeidas($student));
        $this->assertStringContainsString('mañana a las 10:00', $notifications->listar($student)[0]->mensaje);
        $this->assertSame(0, $reminders->execute($now)); // no repite

        // Cambiar el horario avisa a los inscritos y reinicia los recordatorios futuros.
        $before = $notifications->contarNoLeidas($student);
        $this->schedule->save($this->tutor, $this->course, [['day' => $this->dow(1), 'start' => '11:00', 'end' => '12:30']], 'Aula 5');
        $this->assertSame($before + 1, $notifications->contarNoLeidas($student));
        $this->assertStringContainsString('11:00–12:30', $notifications->listar($student)[0]->mensaje);
        $this->assertSame(1, $reminders->execute($now));
    }

    public function test_pantalla_gestionar_guarda_horario_y_comando(): void
    {
        Livewire::actingAs($this->user($this->tutor))->test(GestionarTutoria::class, ['courseId' => $this->course])
            ->set('bloques', [['day' => '2', 'start' => '14:00', 'end' => '15:30']])
            ->set('lugar', 'Módulo 236')
            ->call('guardarHorario')->assertHasNoErrors()
            ->assertSee('Horario guardado');

        $this->assertDatabaseHas('horario_curso', ['id_curso' => (int) $this->course, 'dia_semana' => 2]);
        $this->assertDatabaseHas('curso', ['id_curso' => (int) $this->course, 'lugar' => 'Módulo 236']);
        $this->artisan('tutorias:recordatorios')->assertSuccessful();
    }
}
