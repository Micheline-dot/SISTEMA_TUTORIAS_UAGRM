<?php

namespace App\DataAccess\PostgreSQL\Horarios\Repositories;

use App\Business\Horarios\Contracts\AcademicScheduleRepository;
use App\Business\Horarios\DTO\AcademicBlock;
use Illuminate\Support\Facades\DB;

final class DbAcademicScheduleRepository implements AcademicScheduleRepository
{
    public function forUser(string $userId): array
    {
        return DB::table('horario_academico')
            ->where('id_usuario', (int) $userId)
            ->orderBy('dia_semana')->orderBy('hora_inicio')
            ->get()
            ->map(fn (object $r) => new AcademicBlock(
                (string) $r->id_horario,
                (int) $r->dia_semana,
                substr((string) $r->hora_inicio, 0, 5),
                substr((string) $r->hora_fin, 0, 5),
                (string) $r->tipo,
                $r->descripcion,
                (string) $r->origen,
            ))
            ->all();
    }

    public function add(string $userId, AcademicBlock $block): string
    {
        return (string) DB::table('horario_academico')->insertGetId($this->row($userId, $block), 'id_horario');
    }

    public function update(string $userId, AcademicBlock $block): bool
    {
        return DB::table('horario_academico')
            ->where('id_usuario', (int) $userId)
            ->where('id_horario', (int) $block->id)
            ->update([
                'dia_semana' => $block->day,
                'hora_inicio' => $block->startTime,
                'hora_fin' => $block->endTime,
                'tipo' => $block->type,
                'descripcion' => $block->description,
            ]) > 0;
    }

    public function delete(string $userId, string $blockId): bool
    {
        if (! ctype_digit($blockId)) {
            return false;
        }

        return DB::table('horario_academico')->where('id_usuario', (int) $userId)->where('id_horario', (int) $blockId)->delete() > 0;
    }

    public function replaceImported(string $userId, array $blocks): void
    {
        DB::transaction(function () use ($userId, $blocks): void {
            DB::table('horario_academico')->where('id_usuario', (int) $userId)->where('origen', 'BOLETA')->delete();
            if ($blocks !== []) {
                DB::table('horario_academico')->insert(array_map(fn (AcademicBlock $b) => $this->row($userId, $b), $blocks));
            }
        });
    }

    public function deleteAll(string $userId): int
    {
        return DB::table('horario_academico')->where('id_usuario', (int) $userId)->delete();
    }

    /** @return array<string, mixed> */
    private function row(string $userId, AcademicBlock $block): array
    {
        return [
            'id_usuario' => (int) $userId,
            'dia_semana' => $block->day,
            'hora_inicio' => $block->startTime,
            'hora_fin' => $block->endTime,
            'tipo' => $block->type,
            'descripcion' => $block->description,
            'origen' => $block->origin,
        ];
    }
}
