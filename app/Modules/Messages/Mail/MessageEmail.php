<?php

declare(strict_types=1);

namespace App\Modules\Messages\Mail;

use App\Modules\Messages\Data\Message;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\Lang;

final class MessageEmail extends Mailable
{
    public function __construct(private readonly Message $message) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->part('subject'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'messages.email', with: [
            'title' => $this->part('subject'),
            'text' => $this->part('text'),
            'button' => $this->part('button'),
            'note' => $this->part('note'),
            'link' => $this->message->link(),
        ]);
    }

    private function part(string $name): string
    {
        return Lang::string("{$this->message->kind()->value}.{$name}", $this->message->values());
    }
}
