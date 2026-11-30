<?php

namespace Tests\Integration\Flows;

use App\Business\Certificados\Exceptions\CertificateNotAvailable;
use App\Business\Certificados\UseCases\ManageCertificates;
use App\Business\Cursos\UseCases\ManageTutorCourse;
use App\Business\Inscripciones\UseCases\EnrollStudent;
use App\Presentation\Livewire\Inscripciones\MisInscripciones;
use Livewire\Livewire;

/** (+) CU25 Certificado de participación. */
final class CertificadoFlowTest extends FlowTestCase
{
    public function test_requisitos_emision_unica_y_verificacion(): void
    {
        $tutor = $this->tutor();
        $course = $this->publishedCourse($tutor, 'Álgebra Lineal', startInDays: 0);
        $student = $this->student();
        app(EnrollStudent::class)->execute($student, $course);
        $certs = app(ManageCertificates::class);

        try {
            $certs->issue($student, $course);
            $this->fail('Emitió sin participación confirmada.');
        } catch (CertificateNotAvailable) {
        }

        $this->participate($tutor, $student, $course);
        try {
            $certs->issue($student, $course);
            $this->fail('Emitió con la tutoría todavía publicada.');
        } catch (CertificateNotAvailable) {
        }
        $this->assertSame([], $certs->eligibleCourseIds($student));

        app(ManageTutorCourse::class)->finalize($tutor, $course);
        $this->assertSame([$course], $certs->eligibleCourseIds($student));

        $code = $certs->issue($student, $course);
        $this->assertMatchesRegularExpression('/^UAGRM-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $code);
        $this->assertSame($code, $certs->issue($student, $course)); // una sola vez

        $data = $certs->verify(strtolower($code));
        $this->assertSame('Álgebra Lineal', $data['courseTitle']);
        $this->assertNull($certs->verify('UAGRM-XXXX-0000'));

        // Verificación pública (sin sesión)
        auth()->logout();
        $this->get("/certificados/{$code}")->assertOk()->assertSee('CERTIFICADO')->assertSee('Álgebra Lineal')->assertSee($code);
        $this->get('/certificados?codigo='.strtolower($code))->assertRedirect(route('certificados.ver', ['codigo' => $code]));
        $this->get('/certificados?codigo=UAGRM-NOPE-0000')->assertOk()->assertSee('No existe ningún certificado');
        $this->get('/certificados/UAGRM-NOPE-0000')->assertNotFound();
    }

    public function test_boton_en_mis_inscripciones_y_ruta_de_emision(): void
    {
        $tutor = $this->tutor();
        $course = $this->publishedCourse($tutor, startInDays: 0);
        $student = $this->student();
        app(EnrollStudent::class)->execute($student, $course);
        $this->participate($tutor, $student, $course);

        Livewire::actingAs($this->user($student))->test(MisInscripciones::class)->assertDontSee('Descargar certificado');
        $this->actingAs($this->user($student))->get("/estudiante/tutorias/{$course}/certificado")
            ->assertRedirect(route('estudiante.inscripciones'));

        app(ManageTutorCourse::class)->finalize($tutor, $course);
        Livewire::actingAs($this->user($student))->test(MisInscripciones::class)->assertSee('Descargar certificado');
        $response = $this->actingAs($this->user($student))->get("/estudiante/tutorias/{$course}/certificado");
        $response->assertRedirect();
        $this->assertStringContainsString('/certificados/UAGRM-', $response->headers->get('Location'));

        // Otro estudiante no obtiene certificado de una tutoría ajena.
        $this->actingAs($this->user($this->student()))->get("/estudiante/tutorias/{$course}/certificado")
            ->assertRedirect(route('estudiante.inscripciones'));
    }
}
