<?php

namespace App\Business\Inscripciones\Exceptions;

use RuntimeException;

/** (+) Para inscribirse hay que completar en "Mi perfil" la facultad y, si la facultad tiene carreras, la carrera. */
final class ProfileIncompleteForEnrollment extends RuntimeException
{
    /** @param list<string> $missing p. ej. ['facultad', 'carrera'] */
    public function __construct(public readonly array $missing)
    {
        parent::__construct('Completa tu perfil ('.implode(' y ', $missing).') en «Mi perfil» antes de inscribirte en una tutoría.');
    }
}
