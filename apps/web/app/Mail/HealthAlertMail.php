<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class HealthAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param array<string, string|int|null> $details
     */
    public function __construct(
        public string $alertTitle,
        public string $severity, // 'critical', 'warning', 'resolved'
        public string $summary,
        public array $details = [],
    ) {
    }

    public function envelope(): Envelope
    {
        $prefix = match ($this->severity) {
            'critical' => '[CRITICAL]',
            'warning' => '[WARNING]',
            'resolved' => '[RESOLVED]',
            default => '[INFO]',
        };

        return new Envelope(
            subject: "{$prefix} WA Gateway — {$this->alertTitle}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.health-alert',
        );
    }
}
