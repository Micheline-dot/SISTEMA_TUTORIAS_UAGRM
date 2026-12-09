<?php

namespace App\DataAccess\PostgreSQL\Busqueda\Repositories;

use App\Business\Busqueda\Contracts\CourseEmbeddingRepository;
use App\Business\Cursos\DTO\CourseStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** (+) Tabla curso_embedding (migración 100034). */
final class DbCourseEmbeddingRepository implements CourseEmbeddingRepository
{
    /** Evita fallar si la migración aún no se ejecutó en el servidor. */
    private static ?bool $tableExists = null;

    public function documents(): array
    {
        $temas = DB::table('temario')->groupBy('id_curso')
            ->select('id_curso', DB::raw("string_agg(nombre, '. ' ORDER BY id_temario) AS temas"));

        return DB::table('curso as c')
            ->leftJoin('categoria as cat', 'cat.id_categoria', '=', 'c.id_categoria')
            ->leftJoinSub($temas, 'tem', 'tem.id_curso', '=', 'c.id_curso')
            ->where('c.estado', CourseStatus::PUBLICADO->value)
            ->orderBy('c.id_curso')
            ->get(['c.id_curso', 'c.titulo', 'c.descripcion', 'cat.nombre as categoria', 'tem.temas'])
            ->map(static fn (object $r): array => [
                'courseId' => (string) $r->id_curso,
                'text' => mb_substr(implode("\n", array_filter([
                    trim((string) $r->titulo),
                    $r->categoria !== null ? 'Categoría: '.$r->categoria : null,
                    trim((string) $r->descripcion),
                    $r->temas !== null ? 'Temas: '.$r->temas : null,
                ], static fn ($v): bool => $v !== null && $v !== '')), 0, 4000),
            ])
            ->all();
    }

    public function fingerprints(string $model): array
    {
        if (! $this->ready()) {
            return [];
        }

        return DB::table('curso_embedding')->where('modelo', $model)->pluck('huella', 'id_curso')
            ->mapWithKeys(static fn ($h, $id): array => [(string) $id => (string) $h])->all();
    }

    public function save(string $courseId, string $model, string $fingerprint, array $vector): void
    {
        DB::table('curso_embedding')->upsert([[
            'id_curso' => (int) $courseId,
            'modelo' => $model,
            'huella' => $fingerprint,
            'dimension' => count($vector),
            'vector' => json_encode(array_values($vector)),
            'actualizado_en' => now(),
        ]], ['id_curso'], ['modelo', 'huella', 'dimension', 'vector', 'actualizado_en']);
    }

    public function pruneOtherModels(string $model): int
    {
        return $this->ready() ? DB::table('curso_embedding')->where('modelo', '<>', $model)->delete() : 0;
    }

    public function publishedVectors(string $model): array
    {
        if (! $this->ready()) {
            return [];
        }

        $vectors = [];
        DB::table('curso_embedding as e')
            ->join('curso as c', 'c.id_curso', '=', 'e.id_curso')
            ->where('c.estado', CourseStatus::PUBLICADO->value)
            ->where('e.modelo', $model)
            ->orderBy('e.id_curso')
            ->select(['e.id_curso', 'e.vector'])
            ->each(function (object $r) use (&$vectors): void {
                $vectors[(string) $r->id_curso] = json_decode($r->vector, true);
            });

        return $vectors;
    }

    private function ready(): bool
    {
        if (self::$tableExists !== true) {
            self::$tableExists = Schema::hasTable('curso_embedding');
        }

        return self::$tableExists;
    }
}
