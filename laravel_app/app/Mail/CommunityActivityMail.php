<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CommunityActivityMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly array $details) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: (string) ($this->details['subject'] ?? 'CreativeQuad Community update'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.community-activity');
    }
}
