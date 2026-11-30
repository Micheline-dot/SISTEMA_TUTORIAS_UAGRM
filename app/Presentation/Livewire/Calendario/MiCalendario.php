<?php

namespace App\Presentation\Livewire\Calendario;

use App\Business\Calendario\UseCases\GetCalendar;
use App\Business\Horarios\UseCases\ManageAcademicSchedule;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/** (+) CU26 Ver calendario: sesiones de la semana como estudiante y como tutor. */
final class MiCalendario extends Component
{
    #[Url(except: '')]
    public string $semana = '';

    public function anterior(): void
    {
        $this->semana = $this->base()->modify('-7 days')->format('Y-m-d');
    }

    public function siguiente(): void
    {
        $this->semana = $this->base()->modify('+7 days')->format('Y-m-d');
    }

    public function hoy(): void
    {
        $this->semana = '';
    }

    private function base(): \DateTimeImmutable
    {
        return ($this->semana !== '' ? \DateTimeImmutable::createFromFormat('!Y-m-d', $this->semana) : false)
            ?: new \DateTimeImmutable('today');
    }

    public function render(GetCalendar $calendar, ManageAcademicSchedule $horario): View
    {
        $userId = (string) auth()->id();
        $esTutor = in_array('TUTOR', auth()->user()->nombresRoles(), true);

        // (+) CU29: bloques del horario académico por día de la semana (1 = lunes)
        $bloques = [];
        foreach ($horario->blocks($userId) as $b) {
            $bloques[$b->day][] = $b;
        }

        return view('livewire.calendario.mi-calendario', [
            'bloques' => $bloques,
            'semanaDatos' => $calendar->week($userId, $this->base()->format('Y-m-d')),
            'proximas' => $calendar->upcoming($userId, 5),
            'hoyFecha' => date('Y-m-d'),
        ])->layout($esTutor ? 'layouts.dashboard' : 'layouts.student')->title('Mi calendario');
    }
}
