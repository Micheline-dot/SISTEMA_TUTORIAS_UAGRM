<?php

namespace App\DataAccess\PostgreSQL\Certificados\Repositories;

use App\Business\Certificados\Contracts\CertificateRepository;
use App\DataAccess\PostgreSQL\Users\Repositories\UniqueViolation;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

final class DbCertificateRepository implements CertificateRepository
{
    public function enrollment(string $studentId, string $courseId): ?array
    {
        $row = DB::table('curso_inscripcion as ci')
            ->join('inscripcion as i', 'i.id_inscripcion', '=', 'ci.id_inscripcion')
            ->join('curso as c', 'c.id_curso', '=', 'ci.id_curso')
            ->where('i.id_usuario', (int) $studentId)
            ->where('ci.id_curso', (int) $courseId)
            ->orderByRaw("CASE ci.estado WHEN 'confirmada' THEN 0 ELSE 1 END")
            ->orderByDesc('ci.id_inscripcion')
            ->first(['ci.id_inscripcion', 'ci.estado', 'c.estado as estado_curso']);

        return $row === null ? null : [
            'enrollmentId' => (int) $row->id_inscripcion,
            'participation' => $row->estado,
            'courseStatus' => $row->estado_curso,
        ];
    }

    public function codeFor(int $enrollmentId, string $courseId): ?string
    {
        return DB::table('certificado')->where('id_inscripcion', $enrollmentId)->where('id_curso', (int) $courseId)->value('codigo');
    }

    public function create(int $enrollmentId, string $courseId, string $code): bool
    {
        try {
            DB::table('certificado')->insert(['codigo' => $code, 'id_inscripcion' => $enrollmentId, 'id_curso' => (int) $courseId]);

            return true;
        } catch (QueryException $e) {
            if (UniqueViolation::matches($e, 'certificado_codigo_unique') || UniqueViolation::matches($e, 'certificado_inscripcion_unique')) {
                return false;
            }

            throw $e;
        }
    }

    public function findByCode(string $code): ?array
    {
        $row = DB::table('certificado as ce')
            ->join('inscripcion as i', 'i.id_inscripcion', '=', 'ce.id_inscripcion')
            ->join('usuario as e', 'e.id_usuario', '=', 'i.id_usuario')
            ->join('curso as c', 'c.id_curso', '=', 'ce.id_curso')
            ->join('usuario as t', 't.id_usuario', '=', 'c.id_tutor')
            ->leftJoin('categoria as cat', 'cat.id_categoria', '=', 'c.id_categoria')
            ->where('ce.codigo', $code)
            ->first([
                'ce.codigo', 'ce.fecha_emision', 'ce.id_curso', 'e.nombres', 'e.apellidos', 'c.titulo', 'cat.nombre as categoria',
                't.nombres as t_nombres', 't.apellidos as t_apellidos', 'c.fecha_inicio', 'c.fecha_finalizacion', 'c.modalidad',
            ]);

        if ($row === null) {
            return null;
        }

        return [
            'code' => $row->codigo,
            'issuedAt' => substr((string) $row->fecha_emision, 0, 10),
            'studentName' => trim($row->nombres.' '.$row->apellidos),
            'courseTitle' => (string) $row->titulo,
            'category' => $row->categoria,
            'tutorName' => trim($row->t_nombres.' '.$row->t_apellidos),
            'startDate' => $row->fecha_inicio === null ? null : substr((string) $row->fecha_inicio, 0, 10),
            'endDate' => $row->fecha_finalizacion === null ? null : substr((string) $row->fecha_finalizacion, 0, 10),
            'modality' => $row->modalidad,
            'topics' => DB::table('temario')->where('id_curso', $row->id_curso)->count(),
        ];
    }

    public function eligibleCourseIds(string $studentId): array
    {
        return DB::table('curso_inscripcion as ci')
            ->join('inscripcion as i', 'i.id_inscripcion', '=', 'ci.id_inscripcion')
            ->join('curso as c', 'c.id_curso', '=', 'ci.id_curso')
            ->where('i.id_usuario', (int) $studentId)
            ->where('ci.estado', 'confirmada')
            ->where('c.estado', 'FINALIZADO')
            ->pluck('ci.id_curso')
            ->map(fn ($id) => (string) $id)
            ->all();
    }
}
