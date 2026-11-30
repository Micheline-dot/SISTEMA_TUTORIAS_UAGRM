<?php

namespace App\DataAccess\Mail;

use App\Business\Usuarios\Contracts\PasswordResetMailer;
use Illuminate\Support\Facades\Mail;

/** Envía el correo con el mailer configurado en .env (MAIL_MAILER: smtp, log…). */
final class LaravelPasswordResetMailer implements PasswordResetMailer
{
    public function send(string $email, string $name, string $token, int $validMinutes): void
    {
        $url = route('password.reset', ['token' => $token, 'correo' => $email]);

        Mail::to($email)->send(new RestablecerClaveMail($name, $url, $validMinutes));
    }
}
