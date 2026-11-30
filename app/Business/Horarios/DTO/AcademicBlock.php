<?php

namespace App\Business\Horarios\DTO;

/** (+) CU29: bloque semanal fijo del horario académico (día 1 = lunes … 6 = sábado). */
final readonly class AcademicBlock
{
    public const TYPES = ['CLASE', 'TRABAJO', 'LABORATORIO', 'OTRO'];

    public const DAYS = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado'];

    public function __construct(
        public ?string $id,
        public int $day,
        public string $startTime,
        public string $endTime,
        public string $type = 'CLASE',
        public ?string $description = null,
        /** MANUAL | BOLETA */
        public string $origin = 'MANUAL',
    ) {
    }

    /** ¿Se cruza con el intervalo [start, end) del mismo día? (los extremos que solo se tocan no chocan) */
    public function overlaps(int $day, string $startTime, string $endTime): bool
    {
        return $this->day === $day && $startTime < $this->endTime && $this->startTime < $endTime;
    }

    public function dayName(): string
    {
        return self::DAYS[$this->day] ?? '';
    }

    public function label(): string
    {
        return $this->description ?? ucfirst(mb_strtolower($this->type));
    }

    public function minutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', $time));

        return $h * 60 + $m;
    }

    /** @return array{id: ?string, day: int, startTime: string, endTime: string, type: string, description: ?string, origin: string} */
    public function toArray(): array
    {
        return [
            'id' => $this->id, 'day' => $this->day, 'startTime' => $this->startTime, 'endTime' => $this->endTime,
            'type' => $this->type, 'description' => $this->description, 'origin' => $this->origin,
        ];
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            isset($data['id']) ? (string) $data['id'] : null,
            (int) ($data['day'] ?? 0),
            (string) ($data['startTime'] ?? ''),
            (string) ($data['endTime'] ?? ''),
            (string) ($data['type'] ?? 'CLASE'),
            isset($data['description']) && $data['description'] !== '' ? (string) $data['description'] : null,
            (string) ($data['origin'] ?? 'MANUAL'),
        );
    }
}
