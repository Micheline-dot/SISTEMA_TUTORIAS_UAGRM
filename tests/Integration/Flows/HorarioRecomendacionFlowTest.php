<?php

namespace Tests\Integration\Flows;

use App\Business\Cursos\UseCases\ManageCourseSchedule;
use App\Business\Horarios\DTO\AcademicBlock;
use App\Business\Horarios\Exceptions\InvalidAcademicSchedule;
use App\Business\Horarios\UseCases\ManageAcademicSchedule;
use App\Business\Horarios\UseCases\RecommendCourses;
use App\Business\Inscripciones\UseCases\EnrollStudent;
use App\Presentation\Livewire\Cursos\CatalogoTutorias;
use App\Presentation\Livewire\Cursos\GestionarTutoria;
use App\Presentation\Livewire\Horario\MiHorario;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/** (+) CU29 Horario académico (manual e importado de la boleta) · CU30 Recomendaciones. */
final class HorarioRecomendacionFlowTest extends FlowTestCase
{
    /** @var list<string> archivos temporales de la prueba */
    private array $tmp = [];

    protected function tearDown(): void
    {
        foreach ($this->tmp as $f) {
            @unlink($f);
        }
        parent::tearDown();
    }

    public function test_bloques_manuales_y_validaciones(): void
    {
        $student = $this->student();
        $schedule = app(ManageAcademicSchedule::class);

        $id = $schedule->add($student, new AcademicBlock(null, 1, '07:00', '09:15', 'CLASE', '  Cálculo II   Aula 236 '));
        $this->assertSame('Cálculo II Aula 236', $schedule->blocks($student)[0]->description);
        $schedule->add($student, new AcademicBlock(null, 1, '09:15', '10:00', 'TRABAJO')); // se tocan, no chocan

        $invalid = [
            new AcademicBlock(null, 1, '08:00', '08:30'),       // se cruza
            new AcademicBlock(null, 7, '08:00', '09:00'),       // domingo
            new AcademicBlock(null, 2, '10:00', '09:00'),       // fin antes del inicio
            new AcademicBlock(null, 2, '25:00', '26:00'),       // hora inválida
            new AcademicBlock(null, 2, '05:00', '06:30'),       // antes de las 06:00
            new AcademicBlock(null, 2, '08:00', '09:00', 'FIESTA'),
        ];
        foreach ($invalid as $block) {
            try {
                $schedule->add($student, $block);
                $this->fail('Aceptó un bloque inválido.');
            } catch (InvalidAcademicSchedule) {
                $this->addToAssertionCount(1);
            }
        }

        $schedule->update($student, new AcademicBlock($id, 3, '18:00', '20:00', 'LABORATORIO', 'Física'));
        $this->assertSame(['day' => 3, 'type' => 'LABORATORIO'], ['day' => $schedule->blocks($student)[1]->day, 'type' => $schedule->blocks($student)[1]->type]);

        $schedule->remove($student, $id);
        $this->assertCount(1, $schedule->blocks($student));

        // Otro usuario no puede borrar bloques ajenos; el administrador no tiene horario.
        $this->expectException(InvalidAcademicSchedule::class);
        try {
            $schedule->remove($this->student(), $schedule->blocks($student)[0]->id);
        } finally {
            $schedule->add($this->adminId, new AcademicBlock(null, 1, '07:00', '08:00'));
        }
    }

    public function test_importar_boleta_agrupa_periodos_y_conserva_bloques_manuales(): void
    {
        $student = $this->student();
        $schedule = app(ManageAcademicSchedule::class);
        $schedule->add($student, new AcademicBlock(null, 1, '15:30', '16:30', 'TRABAJO', 'Trabajo'));

        $preview = $schedule->previewImport($student, $this->boleta());
        $resumen = array_map(fn (AcademicBlock $b) => "{$b->day} {$b->startTime}-{$b->endTime} {$b->description}", $preview);
        $this->assertSame([
            '1 15:15-16:45 ELC006 - EL',
            '2 13:45-14:30 MAT103 - M2',
            '4 09:15-10:45 MAT103 - M2',
            '4 18:15-19:00 MAT302 - S5',
        ], $resumen);
        $this->assertCount(1, $schedule->blocks($student)); // la vista previa no guarda nada

        $result = $schedule->applyImport($student, $preview);
        $this->assertSame(3, $result['saved']);
        $this->assertSame('ELC006 - EL', $result['skipped'][0]->description); // choca con el bloque manual

        // Reimportar reemplaza la importación anterior y conserva lo manual.
        $schedule->applyImport($student, array_slice($preview, 1, 1));
        $this->assertSame(['MANUAL', 'BOLETA'], array_map(fn ($b) => $b->origin, $schedule->blocks($student)));
    }

    public function test_pdf_que_no_es_boleta(): void
    {
        $student = $this->student();
        $schedule = app(ManageAcademicSchedule::class);

        foreach ([$this->pdf([[100, 800, 'Hola, este PDF no tiene horario']]), $this->file('no soy un pdf')] as $path) {
            try {
                $schedule->previewImport($student, $path);
                $this->fail('Aceptó un archivo que no es boleta.');
            } catch (InvalidAcademicSchedule) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_recomienda_tutorias_que_encajan_en_las_horas_libres(): void
    {
        [$student, $choca, $encaja, $sinHorario] = $this->escenario();
        $recommend = app(RecommendCourses::class);

        $fits = $recommend->fits($student);
        $this->assertSame(0, $fits[$choca]->percent());
        $this->assertStringContainsString('Cálculo II', $fits[$choca]->conflicts[0]['block']);
        $this->assertTrue($fits[$encaja]->fitsCompletely());
        $this->assertArrayNotHasKey($sinHorario, $fits);
        $this->assertSame([$encaja], array_map(fn ($f) => $f->courseId, $recommend->recommended($student)));
        $this->assertSame($encaja, $recommend->suggestedThisWeek($student, $this->date(1))[0]['courseId']);

        // Ya inscrito → deja de recomendarse.
        app(EnrollStudent::class)->execute($student, $encaja);
        $this->assertSame([], $recommend->recommended($student));
    }

    public function test_catalogo_y_detalle_muestran_las_recomendaciones(): void
    {
        [$student, $choca, $encaja] = $this->escenario();
        $user = $this->user($student);

        Livewire::actingAs($user)->test(CatalogoTutorias::class)
            ->assertSee('Recomendadas para ti')->assertSee('Encaja en tu horario')->assertSee('0 de '.$this->lunesDelPeriodo().' sesiones encajan')
            ->set('compatibles', true)->assertSee('Álgebra')->assertDontSee('Física I');

        $this->actingAs($user)->get(route('estudiante.tutoria', $choca))->assertOk()->assertSee('Chocan')->assertSee('Cálculo II');

        Livewire::actingAs($this->user($this->student()))->test(CatalogoTutorias::class)
            ->assertSee('Subir mi horario');
    }

    public function test_tutor_es_avisado_si_la_sesion_choca_con_sus_clases(): void
    {
        $tutor = $this->tutor();
        $course = $this->publishedCourse($tutor, 'Estadística');
        app(ManageAcademicSchedule::class)->add($tutor, new AcademicBlock(null, 1, '08:00', '10:00', 'CLASE', 'Clase de posgrado'));

        Livewire::actingAs($this->user($tutor))->test(GestionarTutoria::class, ['courseId' => $course])
            ->set('bloques', [['day' => '1', 'start' => '09:00', 'end' => '11:00']])->set('lugar', 'Aula 1')
            ->call('guardarHorario')->assertHasNoErrors()
            ->assertSee('choca con tu horario académico')->assertSee('Clase de posgrado');
    }

    public function test_pantalla_mi_horario_e_importacion(): void
    {
        $student = $this->student();
        $user = $this->user($student);

        Livewire::actingAs($user)->test(MiHorario::class)
            ->call('nuevo', 3)->set('inicio', '07:00')->set('fin', '09:15')->set('descripcion', 'Programación I')
            ->call('guardar')->assertHasNoErrors()->assertSee('Programación I')
            ->call('nuevo', 3)->set('inicio', '08:00')->set('fin', '08:30')
            ->call('guardar')->assertSee('Se cruza con')
            ->set('boleta', UploadedFile::fake()->createWithContent('boleta.pdf', (string) file_get_contents($this->boleta())))
            ->call('leerBoleta')->assertHasNoErrors()->assertSee('MAT302 - S5')->assertSee('Revisa los 4 bloque(s)')
            ->call('quitarDeVistaPrevia', 0)
            ->call('confirmarImportacion')->assertSee('Se importaron 3 bloque(s)');

        $this->assertSame(3, DB::table('horario_academico')->where('id_usuario', (int) $student)->where('origen', 'BOLETA')->count());

        $this->actingAs($user)->get('/mi-horario')->assertOk()->assertSee('Mi horario académico');
        $this->actingAs($this->user($this->tutor()))->get('/mi-horario')->assertOk();
        $this->actingAs($this->user($this->adminId))->get('/mi-horario')->assertForbidden();
    }

    /**
     * Estudiante con clase los lunes 08:00–10:00 y tres tutorías publicadas:
     * una choca (lunes 09:00), otra encaja (lunes 14:00) y otra sin horario.
     *
     * @return array{0: string, 1: string, 2: string, 3: string}
     */
    public function test_tutoria_sin_sesiones_futuras_se_evalua_por_su_horario_semanal(): void
    {
        // Tutoría que termina hoy y cuyo día de clase no es hoy: ya no le quedan sesiones.
        $tutor = $this->tutor();
        $dia = ((int) date('N') % 6) + 1; // un día de lunes a sábado distinto de hoy
        $make = function (string $title, string $start, string $end) use ($tutor, $dia): string {
            $draft = app(\App\Business\Cursos\UseCases\CreateCourseDraft::class)->execute(new \App\Business\Cursos\DTO\CreateCourseDraftInput($tutor, new \App\Business\Cursos\DTO\CourseDraftData(
                $title, 'Descripción de la tutoría', \App\Business\Cursos\DTO\CourseModality::VIRTUAL, 10, true,
                $this->categoryId(), $this->date(0), $this->date(0),
            )));
            app(\App\Business\Cursos\UseCases\ManageSyllabus::class)->addTopic($tutor, $draft->id, 'Introducción', null);
            app(\App\Business\Cursos\UseCases\PublishCourseDraft::class)->execute($draft->id, $tutor);
            app(ManageCourseSchedule::class)->save($tutor, $draft->id, [['day' => $dia, 'start' => $start, 'end' => $end]], 'Aula 10');

            return $draft->id;
        };
        $encaja = $make('Base de Datos 1', '16:00', '17:00');
        $choca = $make('Redes', '07:30', '08:00');

        $student = $this->student();
        app(ManageAcademicSchedule::class)->add($student, new AcademicBlock(null, $dia, '07:00', '08:30', 'CLASE', 'Cálculo II'));

        $fits = app(RecommendCourses::class)->fits($student);
        $this->assertTrue($fits[$encaja]->weekly);
        $this->assertTrue($fits[$encaja]->fitsCompletely());
        $this->assertFalse($fits[$choca]->fitsCompletely());
        $this->assertSame([], app(RecommendCourses::class)->recommended($student), 'Sin sesiones por delante no se recomienda.');

        // Primero se escribe la búsqueda y luego se marca "Solo compatibles con mi horario".
        Livewire::actingAs($this->user($student))->test(CatalogoTutorias::class)
            ->set('search', 'base datos')->set('compatibles', true)
            ->assertSee('1 tutoría(s) encontrada(s)')->assertSee('Base de Datos 1')
            ->set('search', 'redes')->assertSee('0 tutoría(s) encontrada(s)')
            ->assertSee('coinciden con «redes», pero no cumplen los filtros')->assertDontSee('¿Quisiste decir')
            ->call('quitarFiltros')->assertSet('search', 'redes')->assertSee('1 tutoría(s) encontrada(s)');
    }

    private function escenario(): array
    {
        $tutor = $this->tutor();
        $schedule = app(ManageCourseSchedule::class);
        $make = function (string $title, ?string $start, ?string $end) use ($tutor, $schedule): string {
            $course = $this->publishedCourse($tutor, $title);
            if ($start !== null) {
                // (+) Horario de la tutoría: todos los lunes del periodo.
                $schedule->save($tutor, $course, [['day' => 1, 'start' => $start, 'end' => $end]], 'Aula 10');
            }

            return $course;
        };

        $choca = $make('Física I', '09:00', '10:00');
        $encaja = $make('Álgebra', '14:00', '15:00');
        $sinHorario = $make('Química', null, null);

        $student = $this->student();
        app(ManageAcademicSchedule::class)->add($student, new AcademicBlock(null, 1, '08:00', '10:00', 'CLASE', 'Cálculo II'));

        return [$student, $choca, $encaja, $sinHorario];
    }

    /** Lunes entre el inicio (mañana) y el fin (+30 días) de las tutorías de prueba. */
    private function lunesDelPeriodo(): int
    {
        $n = 0;
        for ($d = 1; $d <= 30; $d++) {
            $n += date('N', strtotime("{$d} days")) === '1' ? 1 : 0;
        }

        return $n;
    }

    /**
     * Boleta sintética con la misma disposición que la del sistema de
     * inscripción web (cabecera centrada, celdas alineadas a la izquierda,
     * algunos textos partidos en fragmentos como "MA" + "T302 - S5").
     */
    private function boleta(): string
    {
        $items = [
            [268, 860, 'BOLETA DE INSCRIPCION 2-2026'],
            [83, 840, 'Registro: 000000000 Nombre: ESTUDIANTE DE PRUEBA'],
            [109, 800, 'HORARIO'], [226.6, 800, 'Lun'], [330.1, 800, 'Mar'], [403.9, 800, 'Mie'],
            [476.9, 800, 'Jue'], [550, 800, 'V'], [556.9, 800, 'ie'], [589.5, 800, 'Sab'],
        ];
        $rows = [
            ['09:15 - 10:00', [[454.5, 'MAT103 - M2']]],
            ['10:00 - 10:45', [[454.5, 'MA'], [469.5, 'T103 - M2']]],
            ['13:45 - 14:30', [[308.0, 'MAT103 - M2']]],
            ['15:15 - 16:00', [[206.2, 'ELC006 - EL']]],
            ['16:00 - 16:45', [[206.2, 'ELC006 - EL']]],
            ['18:15 - 19:00', [[455.4, 'MA'], [470.4, 'T302 - S5']]],
        ];
        $y = 772;
        foreach ($rows as [$time, $cells]) {
            $items[] = [102.8, $y, $time];
            foreach ($cells as [$x, $text]) {
                $items[] = [$x, $y, $text];
            }
            $y -= 27.7;
        }
        $items[] = [88, $y, 'MATERIAS 3 : MAT103, MAT302, ELC006'];

        return $this->pdf($items);
    }

    /** PDF mínimo válido con textos en posiciones absolutas. @param list<array{0: float|int, 1: float|int, 2: string}> $items */
    private function pdf(array $items): string
    {
        $content = '';
        foreach ($items as [$x, $y, $text]) {
            $content .= sprintf("BT /F1 9 Tf 1 0 0 1 %.1F %.1F Tm (%s) Tj ET\n", $x, $y, strtr($text, ['\\' => '\\\\', '(' => '\(', ')' => '\)']));
        }

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 700 900] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($content)." >>\nstream\n".$content."endstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $body) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$body}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref
0 '.(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $o) {
            $pdf .= sprintf("%010d 00000 n \n", $o);
        }
        $pdf .= 'trailer
<< /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";

        return $this->file($pdf);
    }

    private function file(string $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'boleta');
        file_put_contents($path, $contents);
        $this->tmp[] = $path;

        return $path;
    }
}
