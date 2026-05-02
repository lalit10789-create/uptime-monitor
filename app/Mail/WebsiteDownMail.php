<?php

namespace App\Mail;

use App\Models\Website;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WebsiteDownMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Website $website,
    ) {}

    /**
     * Subject: "{website URL} is down!" as per spec.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            from: config('mail.from.address', 'do-not-reply@example.com'),
            subject: "{$this->website->url} is down!",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.website-down',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
