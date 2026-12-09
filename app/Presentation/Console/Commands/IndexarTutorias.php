<?php

namespace App\Presentation\Console\Commands;

use App\Business\Busqueda\UseCases\IndexCourseEmbeddings;
use Illuminate\Console\Command;

/** (+) Búsqueda semántica: calcula los vectores de significado de las tutorías publicadas. */
final class IndexarTutorias extends Command
{
    protected $signature = 'tutorias:indexar {--todo : Recalcula todas, aunque no hayan cambiado}';

    protected $description = 'Calcula con Ollama los embeddings de las tutorías nuevas o modificadas';

    public function handle(IndexCourseEmbeddings $index): int
    {
        $r = $index->execute((bool) $this->option('todo'));

        if (! $r['enabled']) {
            $this->line('Búsqueda semántica desactivada (OLLAMA_ENABLED=false). Nada que hacer.');

            return self::SUCCESS;
        }

        $this->info("Indexadas: {$r['indexed']} · sin cambios: {$r['unchanged']} · pendientes por error: {$r['failed']}"
            .($r['pruned'] > 0 ? " · vectores de otro modelo eliminados: {$r['pruned']}" : ''));

        if ($r['failed'] > 0) {
            $this->warn('Ollama no respondió. ¿Está corriendo (systemctl status ollama) y descargado el modelo (ollama pull '.config('services.ollama.model').')?');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
