<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Email simple : un titre, une phrase et un bouton.
 */

declare(strict_types=1);

namespace App\Modules\Messages\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class PlainMail extends Mailable
{
    public function __construct(private readonly string $title, private readonly string $text, private readonly ?string $url, private readonly ?string $action) {}

    /** Sujet de l'email. */
    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->title);
    }

    /** Version mise en forme et version texte. */
    public function content(): Content
    {
        return new Content(view: 'mail', text: 'mail-text', with: ['title' => $this->title, 'body' => $this->text, 'url' => $this->url, 'action' => $this->action]);
    }
}
