<?php

namespace Tests\Integration\Flows;

use App\Business\Calendario\UseCases\GetCalendar;
use App\Business\Calendario\UseCases\SendSessionReminders;
use App\Business\Cursos\UseCases\CourseRuleViolation;
use App\Business\Cursos\UseCases\ManageSyllabus;
use App\Business\Inscripciones\UseCases\CancelEnrollment;
use App\Business\Inscripciones\UseCases\EnrollStudent;
use App\Business\Notificaciones\UseCases\GestionarMisNotificaciones;
use App\Presentation\Livewire\Calendario\MiCalendario;
use App\Presentation\Livewire\Cursos\GestionarTutoria;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/** (+) CU26 Calendario de sesiones y recordatorios. */
final class CalendarioFlowTest extends FlowTestCase
{
    private string $tutor;

    private string $course;

    private string $topic;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tutor = $this->tutor();
        $this->course = $this->publishedCourse($this->tutor, 'Estadística', startInDays: 0);
        $this->topic = (string) DB::table('temario')->where('id_curso', (int) $this->course)->value('id_temario');
    }

    public function test_horario_de_la_sesion_y_validaciones(): void
    {
        $syllabus = app(ManageSyllabus::class);
        $syllabus->updateTopic($this->tutor, $this->course, $this->topic, 'Introducción', $this->date(1), 'PENDIENTE');
        $syllabus->setSchedule($this->tutor, $this->course, $this->topic, '18:30', '20:00', 'https://meet.google.com/abc-defg-hij');

        $topic = $syllabus->topics($this->tutor, $this->course)[0];
        $this->assertSame('18:30', $topic->startTime);
        $this->assertSame('20:00', $topic->endTime);
        $this->assertTrue($topic->locationIsLink());

        foreach ([['25:00', null, null], ['10:00', '09:00', null], [null, '10:00', null], ['10:00', null, 'javascript:alert(1)']] as [$i, $f, $l]) {
            try {
                $syllabus->setSchedule($this->tutor, $this->course, $this->topic, $i, $f, $l);
                $this->fail('Aceptó un horario inválido.');
            } catch (CourseRuleViolation) {
                $this->addToAssertionCount(1);
            }
        }

        $this->expectException(\App\Business\Cursos\UseCases\CourseNotOwned::class);
        $syllabus->setSchedule($this->tutor(), $this->course, $this->topic, '10:00', null, 'Aula 1');
    }

    public function test_calendario_del_estudiante_y_del_tutor(): void
    {
        $syllabus = app(ManageSyllabus::class);
        $syllabus->updateTopic($this->tutor, $this->course, $this->topic, 'Probabilidad', $this->date(2), 'PENDIENTE');
        $syllabus->setSchedule($this->tutor, $this->course, $this->topic, '09:00', '11:00', 'Aula 236');
        $student = $this->student();
        app(EnrollStudent::class)->execute($student, $this->course);

        $calendar = app(GetCalendar::class);
        $week = $calendar->week($student, $this->date(2));
        $this->assertCount(7, $week['days']);
        $session = $week['days'][$this->date(2)][0];
        $this->assertSame('Probabilidad', $session->topicName);
        $this->assertSame('ESTUDIANTE', $session->role);
        $this->assertSame('TUTOR', $calendar->upcoming($this->tutor)[0]->role);

        Livewire::actingAs($this->user($student))->test(MiCalendario::class, [])->set('semana', $this->date(2))
            ->assertSee('Probabilidad')->assertSee('Aula 236')->assertSee('09:00');
        $this->actingAs($this->user($student))->get('/calendario')->assertOk();
        $this->actingAs($this->user($this->adminId))->get('/calendario')->assertForbidden();

        app(CancelEnrollment::class)->execute($student, $this->course, 'Ya no puedo asistir');
        $this->assertSame([], $calendar->week($student, $this->date(2))['days'][$this->date(2)]);
    }

    public function test_recordatorio_una_sola_vez_y_se_reinicia_al_cambiar_la_fecha(): void
    {
        $syllabus = app(ManageSyllabus::class);
        $syllabus->updateTopic($this->tutor, $this->course, $this->topic, 'Muestreo', $this->date(1), 'PENDIENTE');
        $syllabus->setSchedule($this->tutor, $this->course, $this->topic, '10:00', '12:00', 'Aula 5');
        $student = $this->student();
        app(EnrollStudent::class)->execute($student, $this->course);
        $notifications = app(GestionarMisNotificaciones::class);
        $before = $notifications->contarNoLeidas($student);
        $reminders = app(SendSessionReminders::class);
        $now = new \DateTimeImmutable($this->date(0).' 12:00');

        $this->assertSame(1, $reminders->execute($now));
        $this->assertSame($before + 1, $notifications->contarNoLeidas($student));
        $this->assertStringContainsString('mañana a las 10:00', $notifications->listar($student)[0]->mensaje);
        $this->assertSame(0, $reminders->execute($now)); // no repite

        $syllabus->updateTopic($this->tutor, $this->course, $this->topic, 'Muestreo', $this->date(2), 'PENDIENTE');
        $this->assertSame(0, $reminders->execute($now)); // fuera de las 24 h
        $this->assertSame(1, $reminders->execute(new \DateTimeImmutable($this->date(1).' 12:00'))); // nueva fecha → nuevo aviso
    }

    public function test_pantalla_gestionar_guarda_horario_y_comando(): void
    {
        Livewire::actingAs($this->user($this->tutor))->test(GestionarTutoria::class, ['courseId' => $this->course])
            ->call('abrirHorario', $this->topic, null, null, null)
            ->set('horaInicio', '14:00')->set('horaFin', '15:30')->set('lugar', 'Módulo 236')
            ->call('guardarHorario')->assertHasNoErrors();

        $this->assertDatabaseHas('temario', ['id_temario' => (int) $this->topic, 'lugar' => 'Módulo 236']);
        $this->artisan('tutorias:recordatorios')->assertSuccessful();
    }
}
