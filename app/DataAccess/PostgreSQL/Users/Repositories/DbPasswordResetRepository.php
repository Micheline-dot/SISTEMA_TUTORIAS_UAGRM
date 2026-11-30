<?php

namespace App\DataAccess\PostgreSQL\Users\Repositories;

use App\Business\Usuarios\Contracts\PasswordResetRepository;
use Illuminate\Support\Facades\DB;

final class DbPasswordResetRepository implements PasswordResetRepository
{
    public function findActiveAccount(string $email): ?array
    {
        $row = DB::table('usuario')->where('correo', $email)->where('activo', true)
            ->first(['id_usuario', 'nombres', 'apellidos']);

        return $row === null ? null : [
            'id' => (string) $row->id_usuario,
            'name' => trim($row->nombres.' '.$row->apellidos),
        ];
    }

    public function saveToken(string $email, string $tokenHash, \DateTimeImmutable $createdAt): void
    {
        DB::table('restablecimiento_clave')->upsert(
            [['correo' => $email, 'token_hash' => $tokenHash, 'creado_en' => $createdAt->format('Y-m-d H:i:s')]],
            ['correo'],
            ['token_hash', 'creado_en'],
        );
    }

    public function findToken(string $email): ?array
    {
        $row = DB::table('restablecimiento_clave')->where('correo', $email)->first();

        return $row === null ? null : [
            'tokenHash' => $row->token_hash,
            'createdAt' => new \DateTimeImmutable((string) $row->creado_en),
        ];
    }

    public function deleteToken(string $email): void
    {
        DB::table('restablecimiento_clave')->where('correo', $email)->delete();
    }

    public function updatePassword(string $userId, string $passwordHash): void
    {
        DB::table('usuario')->where('id_usuario', (int) $userId)->update(['contrasena' => $passwordHash]);
    }
}
