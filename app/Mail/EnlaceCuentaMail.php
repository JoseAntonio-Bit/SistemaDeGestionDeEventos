<?php

namespace App\Mail;

use App\Models\TokenCuenta;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Correo con el enlace para crear (invitación) o restablecer la contraseña. */
class EnlaceCuentaMail extends Mailable
{
    public function __construct(
        public readonly User $usuario,
        public readonly string $url,
        public readonly string $tipo,
        public readonly int $horas,
    ) {
    }

    public function envelope(): Envelope
    {
        $sistema = config('app.name');

        return new Envelope(
            subject: $this->tipo === TokenCuenta::INVITACION
                ? "Te invitaron a {$sistema}"
                : "Restablece tu contraseña de {$sistema}",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.enlace-cuenta');
    }
}
