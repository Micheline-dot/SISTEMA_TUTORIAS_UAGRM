<?php

namespace App\Presentation\Console\Commands;

use App\Business\Calendario\UseCases\SendSessionReminders;
use Illuminate\Console\Command;

/** (+) CU26: envía los recordatorios de las sesiones de las próximas 24 horas. */
final class EnviarRecordatoriosSesiones extends Command
{
    protected $signature = 'tutorias:recordatorios';

    protected $description = 'Notifica a inscritos y tutores las sesiones de las próximas 24 horas';

    public function handle(SendSessionReminders $reminders): int
    {
        $count = $reminders->execute();
        $this->info("Recordatorios enviados: {$count} sesión(es).");

        return self::SUCCESS;
    }
}
