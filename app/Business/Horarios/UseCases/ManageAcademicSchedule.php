<?php

namespace App\Business\Horarios\UseCases;

use App\Business\Horarios\Contracts\AcademicScheduleRepository;
use App\Business\Horarios\Contracts\EnrollmentSlipReader;
use App\Business\Horarios\DTO\AcademicBlock;
use App\Business\Horarios\Exceptions\InvalidAcademicSchedule;
use App\Business\Usuarios\Contracts\RoleAssignmentRepository;

/**
 * (+) CU29 Gestionar horario académico: el estudiante o tutor registra sus
 * bloques semanales fijos (lunes a sábado), a mano o importando la boleta
 * de inscripción. Los bloques de un usuario nunca se superponen.
 */
final class ManageAcademicSchedule
{
    public const EARLIEST = '06:00';

    public const LATEST = '23:59';

    public const MAX_BLOCKS = 60;

    public function __construct(
        private readonly AcademicScheduleRepository $schedule,
        private readonly EnrollmentSlipReader $slipReader,
        private readonly RoleAssignmentRepository $roles,
    ) {
    }

    /** @return list<AcademicBlock> */
    public function blocks(string $userId): array
    {
        return $this->schedule->forUser($userId);
    }

    public function add(string $userId, AcademicBlock $block): string
    {
        $this->assertCanHaveSchedule($userId);
        $block = $this->normalize($block, 'MANUAL');
        $current = $this->schedule->forUser($userId);
        if (count($current) >= self::MAX_BLOCKS) {
            throw new InvalidAcademicSchedule('Alcanzaste el máximo de '.self::MAX_BLOCKS.' bloques en tu horario.');
        }
        $this->assertNoOverlap($block, $current);

        return $this->schedule->add($userId, $block);
    }

    public function update(string $userId, AcademicBlock $block): void
    {
        $this->assertCanHaveSchedule($userId);
        $existing = $this->find($userId, (string) $block->id);
        $block = $this->normalize($block, $existing->origin);
        $others = array_filter($this->schedule->forUser($userId), fn (AcademicBlock $b) => $b->id !== $existing->id);
        $this->assertNoOverlap($block, $others);

        $this->schedule->update($userId, $block);
    }

    public function remove(string $userId, string $blockId): void
    {
        if (! $this->schedule->delete($userId, $blockId)) {
            throw new InvalidAcademicSchedule('El bloque no existe en tu horario.');
        }
    }

    public function clear(string $userId): int
    {
        return $this->schedule->deleteAll($userId);
    }

    /**
     * Lee la boleta y agrupa los periodos consecutivos de la misma materia en
     * un solo bloque (p. ej. 09:15–10:00 + 10:00–10:45 → 09:15–10:45).
     * No guarda nada: el usuario revisa la vista previa antes de confirmar.
     *
     * @return list<AcademicBlock>
     */
    public function previewImport(string $userId, string $pdfPath): array
    {
        $this->assertCanHaveSchedule($userId);
        $periods = $this->slipReader->read($pdfPath);

        usort($periods, fn (array $a, array $b) => [$a['day'], $a['startTime'], $a['subject']] <=> [$b['day'], $b['startTime'], $b['subject']]);

        /** @var list<array{day: int, startTime: string, endTime: string, subject: string}> $merged */
        $merged = [];
        foreach ($periods as $p) {
            $subject = trim((string) preg_replace('/\s+/u', ' ', $p['subject']));
            foreach ($merged as $i => $m) {
                if ($m['day'] === $p['day'] && $m['subject'] === $subject && $m['endTime'] === $p['startTime']) {
                    $merged[$i]['endTime'] = $p['endTime'];

                    continue 2;
                }
            }
            $merged[] = ['day' => $p['day'], 'startTime' => $p['startTime'], 'endTime' => $p['endTime'], 'subject' => $subject];
        }

        $blocks = [];
        foreach ($merged as $m) {
            try {
                $blocks[] = $this->normalize(new AcademicBlock(null, $m['day'], $m['startTime'], $m['endTime'], 'CLASE', $m['subject'], 'BOLETA'), 'BOLETA');
            } catch (InvalidAcademicSchedule) {
                // Periodo fuera de lunes a sábado o con horas no válidas: se omite.
            }
        }

        if ($blocks === []) {
            throw new InvalidAcademicSchedule('No encontramos materias con horario en la boleta. Verifica que sea la boleta de inscripción descargada del sistema de la UAGRM.');
        }

        return $blocks;
    }

    /**
     * Guarda los bloques importados reemplazando la importación anterior.
     * Los bloques manuales se conservan; un bloque importado que choque con
     * uno manual se omite y se informa.
     *
     * @param  list<AcademicBlock>  $blocks
     * @return array{saved: int, skipped: list<AcademicBlock>}
     */
    public function applyImport(string $userId, array $blocks): array
    {
        $this->assertCanHaveSchedule($userId);
        $manual = array_values(array_filter($this->schedule->forUser($userId), fn (AcademicBlock $b) => $b->origin === 'MANUAL'));

        $accepted = [];
        $skipped = [];
        foreach ($blocks as $block) {
            $block = $this->normalize($block, 'BOLETA');
            if ($this->overlapping($block, [...$manual, ...$accepted]) !== null) {
                $skipped[] = $block;

                continue;
            }
            $accepted[] = $block;
        }

        if (count($manual) + count($accepted) > self::MAX_BLOCKS) {
            throw new InvalidAcademicSchedule('El horario superaría el máximo de '.self::MAX_BLOCKS.' bloques.');
        }

        $this->schedule->replaceImported($userId, $accepted);

        return ['saved' => count($accepted), 'skipped' => $skipped];
    }

    /** Bloque del horario que choca con una sesión en esa fecha y horas, si existe. */
    public function conflictFor(string $userId, string $date, string $startTime, string $endTime): ?AcademicBlock
    {
        $day = self::dayOfWeek($date);
        if ($day === null) {
            return null;
        }

        foreach ($this->schedule->forUser($userId) as $block) {
            if ($block->overlaps($day, $startTime, $endTime)) {
                return $block;
            }
        }

        return null;
    }

    /** (+) Bloque académico que choca con un horario semanal (día 1–7, HH:MM). */
    public function conflictForDay(string $userId, int $day, string $startTime, string $endTime): ?AcademicBlock
    {
        foreach ($this->schedule->forUser($userId) as $block) {
            if ($block->overlaps($day, $startTime, $endTime)) {
                return $block;
            }
        }

        return null;
    }

    /** 1 = lunes … 6 = sábado; null para domingo o fecha inválida. */
    public static function dayOfWeek(string $date): ?int
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', substr($date, 0, 10));
        $n = $d ? (int) $d->format('N') : 7;

        return $n <= 6 ? $n : null;
    }

    private function find(string $userId, string $blockId): AcademicBlock
    {
        foreach ($this->schedule->forUser($userId) as $b) {
            if ($b->id === $blockId) {
                return $b;
            }
        }

        throw new InvalidAcademicSchedule('El bloque no existe en tu horario.');
    }

    private function normalize(AcademicBlock $block, string $origin): AcademicBlock
    {
        if (! isset(AcademicBlock::DAYS[$block->day])) {
            throw new InvalidAcademicSchedule('Elige un día entre lunes y sábado.');
        }

        $start = self::time($block->startTime, 'inicio');
        $end = self::time($block->endTime, 'fin');
        if ($start < self::EARLIEST || $end > self::LATEST) {
            throw new InvalidAcademicSchedule('El horario debe estar entre las '.self::EARLIEST.' y las 23:59.');
        }
        if ($end <= $start) {
            throw new InvalidAcademicSchedule('La hora de fin debe ser posterior a la de inicio.');
        }

        $type = strtoupper(trim($block->type));
        if (! in_array($type, AcademicBlock::TYPES, true)) {
            throw new InvalidAcademicSchedule('Tipo de bloque no válido.');
        }

        $description = $block->description === null ? '' : trim((string) preg_replace('/[\p{C}\s]+/u', ' ', $block->description));
        if (mb_strlen($description) > 100) {
            throw new InvalidAcademicSchedule('La descripción no debe superar 100 caracteres.');
        }

        return new AcademicBlock($block->id, $block->day, $start, $end, $type, $description === '' ? null : $description, $origin);
    }

    private static function time(string $value, string $label): string
    {
        $value = trim($value);
        if (preg_match('/^(\d):(\d\d)$/', $value, $m) === 1) {
            $value = '0'.$value;
        }
        if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) !== 1) {
            throw new InvalidAcademicSchedule("La hora de {$label} no es válida (usa HH:MM).");
        }

        return $value;
    }

    /** @param iterable<AcademicBlock> $others */
    private function assertNoOverlap(AcademicBlock $block, iterable $others): void
    {
        $other = $this->overlapping($block, $others);
        if ($other !== null) {
            throw new InvalidAcademicSchedule(sprintf(
                'Se cruza con "%s" (%s %s–%s).', $other->label(), $other->dayName(), $other->startTime, $other->endTime,
            ));
        }
    }

    /** @param iterable<AcademicBlock> $others */
    private function overlapping(AcademicBlock $block, iterable $others): ?AcademicBlock
    {
        foreach ($others as $other) {
            if ($other->overlaps($block->day, $block->startTime, $block->endTime)) {
                return $other;
            }
        }

        return null;
    }

    private function assertCanHaveSchedule(string $userId): void
    {
        if (! $this->roles->hasRole($userId, 'ESTUDIANTE') && ! $this->roles->hasRole($userId, 'TUTOR')) {
            throw new InvalidAcademicSchedule('El horario académico es solo para estudiantes y tutores.');
        }
    }
}
