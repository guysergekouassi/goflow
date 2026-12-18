<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Alerte envoyée aux responsables de la société (compte entreprise et RH) à chaque
 * nouvelle demande d'un salarié : absence (permission), prêt ou autre.
 *
 * @property array{titre: string, message: string, salarie: string, type: string, periode: ?string,
 *                 motif: ?string, societe: ?string, url: string} $demande
 */
class NouvelleDemandeMail extends Mailable
{
    use Queueable;

    public function __construct(public array $demande)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->demande['titre'] . ' – ' . $this->demande['salarie']);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.nouvelle-demande');
    }
}
