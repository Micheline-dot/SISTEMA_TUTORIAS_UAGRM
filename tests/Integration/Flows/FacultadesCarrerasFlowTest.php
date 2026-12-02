<?php

namespace Tests\Integration\Flows;

use App\Business\CatalogoAcademico\Exceptions\AcademicCatalogRuleViolation;
use App\Business\CatalogoAcademico\UseCases\ManageAcademicCatalog;
use App\Business\Usuarios\DTO\CompleteAcademicDataInput;
use App\Business\Usuarios\Exceptions\AcademicDataAlreadyCompleted;
use App\Business\Usuarios\Exceptions\InvalidProfileData;
use App\Business\Usuarios\UseCases\CareerNotFound;
use App\Business\Usuarios\UseCases\ChooseCareer;
use App\Business\Usuarios\UseCases\CompleteAcademicData;
use App\Business\Usuarios\UseCases\FacultyNotFound;
use App\Business\Usuarios\UseCases\GetUserProfile;
use App\Business\Usuarios\UseCases\ListFaculties;
use App\Presentation\Livewire\Administracion\GestionarFacultades;
use Livewire\Livewire;

/** (+) CU31 Gestionar facultades y carreras + elección de carrera en el perfil. */
final class FacultadesCarrerasFlowTest extends FlowTestCase
{
    private ManageAcademicCatalog $catalog;

    protected function setUp(): void
    {
        parent::setUp();
        $this->catalog = app(ManageAcademicCatalog::class);
    }

    public function test_migracion_siembra_las_facultades_iniciales(): void
    {
        $this->assertCount(12, $this->catalog->faculties());
        $this->assertCount(12, app(ListFaculties::class)->execute());
    }

    public function test_primero_facultad_luego_carrera_con_nombres_unicos(): void
    {
        $fac = $this->catalog->createFaculty('  facultad de prueba  ', 'fp');
        $this->assertSame('Facultad de prueba', $this->catalog->faculty($fac)->name);
        $this->assertSame('FP', $this->catalog->faculty($fac)->acronym);

        $this->catalog->createCareer($fac, 'Ingeniería de Sistemas', '187-3');
        $this->assertCount(1, $this->catalog->careers($fac));

        $this->expectException(AcademicCatalogRuleViolation::class);
        $this->catalog->createCareer($fac, 'INGENIERÍA DE SISTEMAS', null);
    }

    public function test_no_se_duplica_facultad_ni_se_crea_carrera_en_facultad_inactiva(): void
    {
        $fac = $this->catalog->createFaculty('Facultad Nueva', null);

        try {
            $this->catalog->createFaculty('facultad nueva', null);
            $this->fail('Debió rechazar el nombre repetido.');
        } catch (AcademicCatalogRuleViolation) {
        }

        $this->catalog->toggleFaculty($fac);
        $this->expectException(AcademicCatalogRuleViolation::class);
        $this->catalog->createCareer($fac, 'Carrera X', null);
    }

    public function test_estudiante_elige_carrera_de_su_facultad(): void
    {
        $facultyName = $this->faculty();
        $facId = $this->facultyId($facultyName);
        $career = $this->catalog->createCareer($facId, 'Ingeniería Informática', null);
        $other = $this->catalog->createCareer($this->facultyId($this->faculty(1)), 'Derecho', null);
        $complete = app(CompleteAcademicData::class);

        // Con carreras registradas la carrera es obligatoria…
        try {
            $complete->execute(new CompleteAcademicDataInput($this->register(), $facultyName, 'ESTUDIANTE', '219000101', null, null));
            $this->fail('La carrera debió ser obligatoria.');
        } catch (InvalidProfileData) {
        }

        // …y debe pertenecer a la facultad elegida.
        try {
            $complete->execute(new CompleteAcademicDataInput($this->register(), $facultyName, 'ESTUDIANTE', '219000102', null, null, $other));
            $this->fail('Debió rechazar una carrera de otra facultad.');
        } catch (CareerNotFound) {
        }

        $id = $this->register();
        $complete->execute(new CompleteAcademicDataInput($id, $facultyName, 'ESTUDIANTE', '219000103', null, null, $career));

        $profile = app(GetUserProfile::class)->execute($id);
        $this->assertSame('Ingeniería Informática', $profile->careerName);
        $this->assertSame(1, $this->catalog->careers($facId)[0]->userCount);

        // Con usuarios no se elimina: se desactiva.
        $this->expectException(AcademicCatalogRuleViolation::class);
        $this->catalog->deleteCareer($career);
    }

    public function test_usuario_antiguo_elige_su_carrera_una_sola_vez(): void
    {
        $id = $this->student(); // facultad registrada cuando aún no había carreras
        $career = $this->catalog->createCareer($this->facultyId($this->faculty()), 'Ingeniería Civil', null);
        $choose = app(ChooseCareer::class);

        $this->assertCount(1, $choose->options($id));
        $choose->execute($id, $career);
        $this->assertSame([], $choose->options($id));

        $this->expectException(AcademicDataAlreadyCompleted::class);
        $choose->execute($id, $career);
    }

    public function test_renombrar_facultad_actualiza_a_sus_usuarios_y_desactivada_no_se_ofrece(): void
    {
        $id = $this->student();
        $facId = $this->facultyId($this->faculty());

        $this->catalog->updateFaculty($facId, 'Facultad Renombrada', null);
        $this->assertSame('Facultad Renombrada', $this->user($id)->facultad);

        $this->catalog->toggleFaculty($facId);
        $names = array_map(fn ($f) => $f->name, app(ListFaculties::class)->execute());
        $this->assertNotContains('Facultad Renombrada', $names);

        $this->expectException(FacultyNotFound::class);
        app(CompleteAcademicData::class)->execute(new CompleteAcademicDataInput(
            $this->register(), 'Facultad Renombrada', 'DOCENTE', null, null, 'DOC-77',
        ));
    }

    public function test_pantalla_del_administrador(): void
    {
        $this->actingAs($this->user($this->adminId));
        $this->get(route('admin.facultades'))->assertOk()->assertSee('Facultades y carreras');

        Livewire::test(GestionarFacultades::class)
            ->set('facultadNombre', 'Facultad Desde Pantalla')
            ->call('guardarFacultad')
            ->assertHasNoErrors()
            ->assertSee('Carreras de Facultad Desde Pantalla')
            ->set('carreraNombre', 'Carrera Desde Pantalla')
            ->call('guardarCarrera')
            ->assertHasNoErrors()
            ->assertSee('Carrera Desde Pantalla');

        $this->actingAs($this->user($this->student()));
        $this->get(route('admin.facultades'))->assertForbidden();
    }

    private function facultyId(string $name): string
    {
        foreach ($this->catalog->faculties() as $f) {
            if ($f->name === $name) {
                return $f->id;
            }
        }

        $this->fail("No existe la facultad {$name}");
    }
}
