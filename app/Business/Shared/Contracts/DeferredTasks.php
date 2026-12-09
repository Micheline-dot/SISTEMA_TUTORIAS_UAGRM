<?php

namespace App\Business\Shared\Contracts;

/** (+) Ejecuta trabajo lento (p. ej. avisos push) después de responder al usuario. */
interface DeferredTasks
{
    public function later(callable $task): void;
}
