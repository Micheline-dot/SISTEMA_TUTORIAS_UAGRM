<?php

namespace App\Business\Usuarios\UseCases;

use App\Business\Usuarios\Contracts\PasswordHasher;
use App\Business\Usuarios\Contracts\PasswordResetMailer;
use App\Business\Usuarios\Contracts\PasswordResetRepository;
use App\Business\Usuarios\Exceptions\PasswordResetFailed;

/**
 * (+) CU24 Recuperar contraseña.
 *  1. request(): genera un token aleatorio de un solo uso (60 min) y lo envía por correo.
 *     No revela si el correo existe (responde igual) y limita a 1 solicitud por minuto.
 *  2. reset(): valida el token y guarda la contraseña nueva con hash bcrypt.
 */
final class RecoverPassword
{
    public const VALID_MINUTES = 60;

    public const THROTTLE_SECONDS = 60;

    public function __construct(
        private readonly PasswordResetRepository $resets,
        private readonly PasswordResetMailer $mailer,
        private readonly PasswordHasher $passwords,
    ) {
    }

    public function request(string $email): void
    {
        $email = RegisterUser::normalizeEmail($email);
        $account = $this->resets->findActiveAccount($email);
        if ($account === null) {
            return; // misma respuesta: no se revela qué correos están registrados
        }

        $previous = $this->resets->findToken($email);
        $now = new \DateTimeImmutable();
        if ($previous !== null && $now->getTimestamp() - $previous['createdAt']->getTimestamp() < self::THROTTLE_SECONDS) {
            return; // evita el envío masivo de correos
        }

        $token = bin2hex(random_bytes(32));
        $this->resets->saveToken($email, self::hash($token), $now);
        $this->mailer->send($email, $account['name'], $token, self::VALID_MINUTES);
    }

    public function isValidToken(string $email, string $token): bool
    {
        $stored = $this->resets->findToken(RegisterUser::normalizeEmail($email));

        return $stored !== null
            && ! $this->expired($stored['createdAt'])
            && hash_equals($stored['tokenHash'], self::hash($token));
    }

    public function reset(string $email, string $token, string $password, string $confirmation): void
    {
        $email = RegisterUser::normalizeEmail($email);

        if (mb_strlen($password) < RegisterUser::MIN_PASSWORD_LENGTH) {
            throw new PasswordResetFailed('La contraseña debe tener al menos '.RegisterUser::MIN_PASSWORD_LENGTH.' caracteres.');
        }
        if ($password !== $confirmation) {
            throw new PasswordResetFailed('Las contraseñas no coinciden.');
        }
        if (! $this->isValidToken($email, $token)) {
            throw new PasswordResetFailed('El enlace no es válido o ya venció. Solicita uno nuevo.');
        }

        $account = $this->resets->findActiveAccount($email)
            ?? throw new PasswordResetFailed('El enlace no es válido o ya venció. Solicita uno nuevo.');

        $this->resets->updatePassword($account['id'], $this->passwords->hash($password));
        $this->resets->deleteToken($email); // un solo uso
    }

    private function expired(\DateTimeImmutable $createdAt): bool
    {
        return (new \DateTimeImmutable())->getTimestamp() - $createdAt->getTimestamp() > self::VALID_MINUTES * 60;
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
