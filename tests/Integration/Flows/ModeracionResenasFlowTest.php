<?php

namespace Tests\Integration\Flows;

use App\Business\Calificaciones\Exceptions\RatingRuleViolation;
use App\Business\Calificaciones\UseCases\GetTutorReviews;
use App\Business\Calificaciones\UseCases\ModerateReviews;
use App\Business\Calificaciones\UseCases\RateTutor;
use App\Business\Cursos\UseCases\GetTutorPublicProfile;
use App\Business\Inscripciones\UseCases\EnrollStudent;
use App\Business\Notificaciones\UseCases\GestionarMisNotificaciones;
use App\Presentation\Livewire\Administracion\ComentariosReportados;
use App\Presentation\Livewire\Calificaciones\ResenasTutor;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/** (+) CU32 Silenciar y reportar comentarios ofensivos. */
final class ModeracionResenasFlowTest extends FlowTestCase
{
    private string $tutor;

    private string $course;

    private string $student;

    private string $review;

    private ModerateReviews $moderation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tutor = $this->tutor();
        $this->course = $this->publishedCourse($this->tutor, 'Bases de Datos');
        $this->student = $this->student();
        app(EnrollStudent::class)->execute($this->student, $this->course);
        $this->participate($this->tutor, $this->student, $this->course);
        app(RateTutor::class)->rate($this->student, $this->course, 2, 'Comentario ofensivo de prueba');
        $this->review = (string) DB::table('calificacion_resena')->value('id_calificacion');
        $this->moderation = app(ModerateReviews::class);
    }

    private function publicComments(): array
    {
        return array_map(fn ($r) => $r->comment, app(GetTutorPublicProfile::class)->execute($this->tutor)['resenas']);
    }

    public function test_silenciar_oculta_el_comentario_en_publico_pero_la_nota_cuenta(): void
    {
        $this->moderation->hide($this->tutor, $this->review);

        $this->assertSame([null], $this->publicComments());
        $own = app(GetTutorReviews::class)->execute($this->tutor);
        $this->assertTrue($own['reviews'][0]->hidden);
        $this->assertSame('Comentario ofensivo de prueba', $own['reviews'][0]->comment); // el tutor sí lo ve
        $this->assertSame(2.0, $own['average']);

        $this->moderation->show($this->tutor, $this->review);
        $this->assertSame(['Comentario ofensivo de prueba'], $this->publicComments());

        // Otro tutor no puede moderar reseñas ajenas.
        $this->expectException(RatingRuleViolation::class);
        $this->moderation->hide($this->tutor(), $this->review);
    }

    public function test_reportar_silencia_avisa_al_admin_y_el_admin_retira(): void
    {
        $notifications = app(GestionarMisNotificaciones::class);
        $adminBefore = $notifications->contarNoLeidas($this->adminId);

        try {
            $this->moderation->report($this->tutor, $this->review, 'no');
            $this->fail('Aceptó un motivo demasiado corto.');
        } catch (RatingRuleViolation) {
        }

        $this->moderation->report($this->tutor, $this->review, 'Contiene insultos personales');
        $this->assertSame([null], $this->publicComments());
        $this->assertSame($adminBefore + 1, $notifications->contarNoLeidas($this->adminId));

        try {
            $this->moderation->report($this->tutor, $this->review, 'Otra vez el mismo comentario');
            $this->fail('Se reportó dos veces.');
        } catch (RatingRuleViolation) {
        }
        try {
            $this->moderation->show($this->tutor, $this->review);
            $this->fail('Mostró un comentario en revisión.');
        } catch (RatingRuleViolation) {
        }

        $report = $this->moderation->reports('PENDIENTE')[0];
        $studentBefore = $notifications->contarNoLeidas($this->student);
        $this->moderation->resolve($this->adminId, $report->id, 'ELIMINADO');
        $this->assertSame($studentBefore + 1, $notifications->contarNoLeidas($this->student));
        $this->assertSame([], $this->moderation->reports('PENDIENTE'));

        $this->expectException(RatingRuleViolation::class);
        $this->moderation->show($this->tutor, $this->review); // retirado: ya no se puede mostrar
    }

    public function test_pantallas_del_tutor_y_del_administrador(): void
    {
        Livewire::actingAs($this->user($this->tutor))->test(ResenasTutor::class)
            ->assertSee('Silenciar')->assertSee('Reportar')
            ->call('abrirReporte', $this->review)->set('motivo', 'Lenguaje ofensivo hacia el tutor')
            ->call('enviarReporte')->assertHasNoErrors()
            ->assertSee('Reportado · en revisión');

        $this->actingAs($this->user($this->adminId))->get(route('admin.comentarios'))->assertOk()->assertSee('Lenguaje ofensivo hacia el tutor');

        $report = $this->moderation->reports('PENDIENTE')[0];
        Livewire::actingAs($this->user($this->adminId))->test(ComentariosReportados::class)
            ->call('desestimar', $report->id)
            ->assertSee('Reporte desestimado');

        // Desestimado: el tutor puede volver a mostrarlo.
        $this->moderation->show($this->tutor, $this->review);
        $this->assertSame(['Comentario ofensivo de prueba'], $this->publicComments());

        $this->actingAs($this->user($this->tutor))->get(route('admin.comentarios'))->assertForbidden();
    }
}
