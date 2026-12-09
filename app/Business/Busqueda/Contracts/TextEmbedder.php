<?php

namespace App\Business\Busqueda\Contracts;

/**
 * (+) Convierte textos en vectores de significado (embeddings).
 * Implementación: modelo local en Ollama. Si el servicio no está disponible devuelve
 * null y el sistema sigue funcionando solo con la búsqueda por texto.
 */
interface TextEmbedder
{
    /** Identificador del modelo (se guarda con cada vector para no mezclar modelos). */
    public function model(): string;

    /** ¿Está activada la búsqueda semántica en la configuración? */
    public function enabled(): bool;

    /** Similitud coseno mínima para considerar que un texto "trata de lo mismo". */
    public function minSimilarity(): float;

    /**
     * @param  list<string>  $texts
     * @param  bool  $forQuery  true para el texto que escribe el usuario (respuesta rápida, con caché)
     * @return list<list<float>>|null  un vector por texto, o null si el servicio falló
     */
    public function embed(array $texts, bool $forQuery = false): ?array;
}
