<?php

namespace App\Business\Usuarios\UseCases;

use DomainException;

/** (+) CU31: la carrera no existe, está desactivada o no es de la facultad del usuario. */
final class CareerNotFound extends DomainException
{
}
