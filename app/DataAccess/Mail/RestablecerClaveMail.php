<?php

namespace App\DataAccess\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Correo con el enlace para crear una contraseña nueva (CU24). */
final class RestablecerClaveMail extends Mailable
{
    use Queueable;

    public function __construct(
        public readonly string $nombre,
        public readonly string $url,
        public readonly int $minutos,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Restablece tu contraseña - Tutorías UAGRM');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.restablecer-clave');
    }
}
