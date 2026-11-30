<?php

namespace Tests\Integration\Flows;

use App\Business\Inicio\UseCases\GetDashboard;
use App\Business\Inscripciones\UseCases\EnrollStudent;
use App\Business\Inscripciones\UseCases\VerifyAttendance;

/** (+) CU27 Panel de inicio por rol. */
final class PanelInicioFlowTest extends FlowTestCase
{
    public function test_datos_por_rol(): void
    {
        $tutor = $this->tutor();
        $course = $this->publishedCourse($tutor, startInDays: 0);
        $a = $this->student();
        $b = $this->student();
        app(EnrollStudent::class)->execute($a, $course);
        app(EnrollStudent::class)->execute($b, $course);
        app(VerifyAttendance::class)->execute($tutor, $course, $a);

        $dashboard = app(GetDashboard::class);
        $student = $dashboard->execute($a);
        $this->assertSame(1, $student['estudiante']['vigentes']);
        $this->assertSame(1, $student['estudiante']['porConfirmar']);
        $this->assertNull($student['tutor']);
        $this->assertNull($student['admin']);

        $t = $dashboard->execute($tutor)['tutor'];
        $this->assertSame(1, $t['publicadas']);
        $this->assertSame(2, $t['inscritos']);
        $this->assertSame(1, $t['porVerificar']); // b aún sin asistencia registrada

        $admin = $dashboard->execute($this->adminId);
        $this->assertNull($admin['estudiante']);
        $this->assertSame(1, $admin['admin']['tutoriasPublicadas']);
        $this->assertSame(2, $admin['admin']['inscripcionesMes']);
    }

    public function test_pantalla_de_inicio(): void
    {
        $tutor = $this->tutor();
        $this->publishedCourse($tutor);

        $this->actingAs($this->user($this->student()))->get('/inicio')->assertOk()
            ->assertSee('Mi actividad')->assertSee('Tutorías en las que estoy inscrito')->assertSee('Próximas sesiones');
        $this->actingAs($this->user($tutor))->get('/inicio')->assertOk()->assertSee('Tutorías que dicto')->assertSee('Mi valoración');
        $this->actingAs($this->user($this->adminId))->get('/inicio')->assertOk()
            ->assertSee('Solicitudes de tutor por revisar')->assertDontSee('Próximas sesiones');
    }
}
