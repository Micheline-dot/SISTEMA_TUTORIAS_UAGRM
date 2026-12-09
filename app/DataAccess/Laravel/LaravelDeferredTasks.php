<?php

namespace App\DataAccess\Laravel;

use App\Business\Shared\Contracts\DeferredTasks;
use Illuminate\Support\Facades\Log;
use Throwable;

use function Illuminate\Support\defer;

/**
 * (+) Usa defer() de Laravel: la tarea corre después de enviar la respuesta HTTP
 * (o al terminar el comando de consola). Un fallo se registra y no afecta al usuario.
 */
final class LaravelDeferredTasks implements DeferredTasks
{
    public function later(callable $task): void
    {
        defer(static function () use ($task): void {
            try {
                $task();
            } catch (Throwable $e) {
                Log::warning('Tarea diferida fallida: '.$e->getMessage());
            }
        });
    }
}
