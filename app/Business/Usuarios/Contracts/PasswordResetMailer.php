<?php

namespace App\Business\Usuarios\Contracts;

interface PasswordResetMailer
{
    /** Envía el correo con el enlace para crear una contraseña nueva. */
    public function send(string $email, string $name, string $token, int $validMinutes): void;
}
