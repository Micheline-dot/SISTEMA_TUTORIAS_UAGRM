<?php

namespace App\Business\Certificados\UseCases;

use App\Business\Certificados\Contracts\CertificateRepository;
use App\Business\Certificados\Exceptions\CertificateNotAvailable;

/**
 * (+) CU25 Emitir y verificar certificado de participación.
 * Requisitos: participación confirmada (curso_inscripcion = confirmada) en una
 * tutoría FINALIZADA. Se emite una sola vez por inscripción (idempotente) y
 * cualquiera puede verificarlo con su código.
 */
final class ManageCertificates
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // sin 0/O ni 1/I

    public function __construct(private readonly CertificateRepository $certificates)
    {
    }

    /** Emite (o reutiliza) el certificado y devuelve su código. */
    public function issue(string $studentId, string $courseId): string
    {
        $enrollment = ctype_digit($courseId) ? $this->certificates->enrollment($studentId, $courseId) : null;

        if ($enrollment === null) {
            throw new CertificateNotAvailable('No estás inscrito en esta tutoría.');
        }
        if ($enrollment['participation'] !== 'confirmada') {
            throw new CertificateNotAvailable('El certificado requiere que confirmes tu participación.');
        }
        if ($enrollment['courseStatus'] !== 'FINALIZADO') {
            throw new CertificateNotAvailable('El certificado estará disponible cuando el tutor finalice la tutoría.');
        }

        $existing = $this->certificates->codeFor($enrollment['enrollmentId'], $courseId);
        if ($existing !== null) {
            return $existing;
        }

        for ($i = 0; $i < 5; $i++) {
            $code = self::newCode();
            if ($this->certificates->create($enrollment['enrollmentId'], $courseId, $code)) {
                return $code;
            }
            // Otra petición pudo emitirlo al mismo tiempo.
            $existing = $this->certificates->codeFor($enrollment['enrollmentId'], $courseId);
            if ($existing !== null) {
                return $existing;
            }
        }

        throw new \RuntimeException('No se pudo generar un código de certificado único.');
    }

    /** @return array<string, mixed>|null datos del certificado, o null si el código no existe */
    public function verify(string $code): ?array
    {
        $code = strtoupper(trim($code));

        return preg_match('/^UAGRM-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $code) === 1
            ? $this->certificates->findByCode($code)
            : null;
    }

    /** @return list<string> */
    public function eligibleCourseIds(string $studentId): array
    {
        return $this->certificates->eligibleCourseIds($studentId);
    }

    private static function newCode(): string
    {
        $chars = '';
        for ($i = 0; $i < 8; $i++) {
            $chars .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return 'UAGRM-'.substr($chars, 0, 4).'-'.substr($chars, 4, 4);
    }
}
