<?php

namespace App\Business\Recomendaciones\DTO;

/** (+) Estrategia que originó una recomendación (en orden de prioridad). */
enum RecommendationSource: string
{
    case COLABORATIVO = 'COLABORATIVO';
    case CARRERA = 'CARRERA';
    case FACULTAD = 'FACULTAD';
    case POPULAR = 'POPULAR';
    case CONTENIDO = 'CONTENIDO';
    case HORARIO = 'HORARIO';
    case NUEVA = 'NUEVA';
}
