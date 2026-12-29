<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 21:20
 *
 * @ Description: Email simple : un titre, une phrase et un bouton.
 *
 * @ Modified by: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Modified time: Mercredi 30 Décembre 2026 00:30
 */

declare(strict_types=1);

namespace App\Modules\Messages\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

final class PlainMail extends Mailable
{
    public function __construct(private readonly string $title, private readonly string $text, private readonly ?string $url, private readonly ?string $action, private readonly ?string $stopUrl = null) {}

    /** Sujet de l'email. */
    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->title);
    }

    /** Les messageries montrent leur propre bouton « Se désabonner ». */
    public function headers(): Headers
    {
        return new Headers(text: $this->stopUrl === null ? [] : ['List-Unsubscribe' => "<{$this->stopUrl}>"]);
    }

    /** Version mise en forme et version texte. */
    public function content(): Content
    {
        return new Content(view: 'mail', text: 'mail-text', with: ['title' => $this->title, 'body' => $this->text, 'url' => $this->url, 'action' => $this->action, 'stopUrl' => $this->stopUrl]);
    }
}
