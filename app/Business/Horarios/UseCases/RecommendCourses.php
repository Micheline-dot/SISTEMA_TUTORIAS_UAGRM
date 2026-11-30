<?php

namespace App\Business\Horarios\UseCases;

use App\Business\Horarios\Contracts\AcademicScheduleRepository;
use App\Business\Horarios\Contracts\TutoringSessionRepository;
use App\Business\Horarios\DTO\AcademicBlock;
use App\Business\Horarios\DTO\CourseFit;

/**
 * (+) CU30 Recomendar tutorías según el horario: compara las sesiones futuras
 * de cada tutoría publicada con los bloques del horario académico.
 *
 *   una sesión choca  ⇔  mismo día de la semana
 *                        y sesión.inicio < bloque.fin y bloque.inicio < sesión.fin
 *   compatibilidad    =  sesiones sin choque / sesiones con horario
 *
 * Las tutorías sin sesiones con horario no se evalúan (no se recomiendan).
 */
final class RecommendCourses
{
    public function __construct(
        private readonly AcademicScheduleRepository $schedule,
        private readonly TutoringSessionRepository $sessions,
    ) {
    }

    public function hasSchedule(string $userId): bool
    {
        return $this->schedule->forUser($userId) !== [];
    }

    /**
     * @return array<string, CourseFit> por id de tutoría; vacío si el usuario no tiene horario.
     *   Excluye las tutorías donde ya está inscrito o que dicta.
     */
    public function fits(string $userId, ?string $today = null): array
    {
        $blocks = $this->schedule->forUser($userId);
        if ($blocks === []) {
            return [];
        }

        $excluded = array_flip($this->sessions->coursesToExclude($userId));
        $byCourse = [];
        foreach ($this->sessions->upcomingScheduled($today ?? date('Y-m-d')) as $s) {
            if (! isset($excluded[$s['courseId']])) {
                $byCourse[$s['courseId']][] = $s;
            }
        }

        $fits = [];
        foreach ($byCourse as $courseId => $list) {
            $fits[(string) $courseId] = $this->evaluate((string) $courseId, $list, $blocks);
        }

        return $fits;
    }

    /**
     * Tutorías totalmente compatibles, la próxima sesión primero.
     *
     * @return list<CourseFit>
     */
    public function recommended(string $userId, int $limit = 6, ?string $today = null): array
    {
        $fits = array_values(array_filter($this->fits($userId, $today), fn (CourseFit $f) => $f->fitsCompletely()));
        usort($fits, fn (CourseFit $a, CourseFit $b) => [$a->nextSessionDate, $b->totalSessions] <=> [$b->nextSessionDate, $a->totalSessions]);

        return array_slice($fits, 0, $limit);
    }

    /**
     * Sesiones de tutorías compatibles en los próximos 7 días, para dibujarlas
     * sobre la cuadrícula semanal del horario.
     *
     * @return list<array{courseId: string, courseTitle: string, topic: string, date: string, day: int, startTime: string, endTime: string}>
     */
    public function suggestedThisWeek(string $userId, ?string $today = null): array
    {
        $today ??= date('Y-m-d');
        $limit = (new \DateTimeImmutable($today))->modify('+6 days')->format('Y-m-d');
        $compatible = array_filter($this->fits($userId, $today), fn (CourseFit $f) => $f->fitsCompletely());

        $result = [];
        foreach ($this->sessions->upcomingScheduled($today) as $s) {
            $day = ManageAcademicSchedule::dayOfWeek($s['date']);
            if (isset($compatible[$s['courseId']]) && $s['date'] <= $limit && $day !== null) {
                $result[] = [...$s, 'day' => $day];
            }
        }

        return $result;
    }

    /**
     * @param  list<array{courseId: string, courseTitle: string, topic: string, date: string, startTime: string, endTime: string}>  $sessions
     * @param  list<AcademicBlock>  $blocks
     */
    private function evaluate(string $courseId, array $sessions, array $blocks): CourseFit
    {
        $free = 0;
        $conflicts = [];
        $next = null;
        foreach ($sessions as $s) {
            $next = $next === null || $s['date'] < $next ? $s['date'] : $next;
            $day = ManageAcademicSchedule::dayOfWeek($s['date']);
            $clash = null;
            foreach ($day === null ? [] : $blocks as $b) {
                if ($b->overlaps($day, $s['startTime'], $s['endTime'])) {
                    $clash = $b;
                    break;
                }
            }

            if ($clash === null) {
                $free++;
            } else {
                $conflicts[] = [
                    'date' => $s['date'], 'startTime' => $s['startTime'], 'endTime' => $s['endTime'],
                    'topic' => $s['topic'], 'block' => $clash->label().' ('.$clash->startTime.'–'.$clash->endTime.')',
                ];
            }
        }

        return new CourseFit($courseId, count($sessions), $free, $conflicts, $next);
    }
}
