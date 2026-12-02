<?php

namespace App\Business\CatalogoAcademico\Exceptions;

use DomainException;

/** Regla del catálogo de facultades y carreras incumplida (mensaje para el usuario). */
final class AcademicCatalogRuleViolation extends DomainException
{
}
