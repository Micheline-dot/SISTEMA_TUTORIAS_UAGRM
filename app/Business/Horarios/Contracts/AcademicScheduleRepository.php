<?php

namespace App\Business\Horarios\Contracts;

use App\Business\Horarios\DTO\AcademicBlock;

interface AcademicScheduleRepository
{
    /** @return list<AcademicBlock> ordenados por día y hora de inicio */
    public function forUser(string $userId): array;

    public function add(string $userId, AcademicBlock $block): string;

    /** @return bool false si el bloque no existe o no es del usuario */
    public function update(string $userId, AcademicBlock $block): bool;

    public function delete(string $userId, string $blockId): bool;

    /**
     * Reemplaza, en una transacción, los bloques importados (origen BOLETA)
     * del usuario por los nuevos.
     *
     * @param  list<AcademicBlock>  $blocks
     */
    public function replaceImported(string $userId, array $blocks): void;

    public function deleteAll(string $userId): int;
}
