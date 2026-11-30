<?php

namespace App\Business\Usuarios\Contracts;

/** CU24: tokens de restablecimiento y credenciales de la cuenta. */
interface PasswordResetRepository
{
    /** @return array{id: string, name: string}|null cuenta activa con ese correo */
    public function findActiveAccount(string $email): ?array;

    /** Reemplaza el token vigente del correo. */
    public function saveToken(string $email, string $tokenHash, \DateTimeImmutable $createdAt): void;

    /** @return array{tokenHash: string, createdAt: \DateTimeImmutable}|null */
    public function findToken(string $email): ?array;

    public function deleteToken(string $email): void;

    public function updatePassword(string $userId, string $passwordHash): void;
}
