<?php

namespace App\Mail;

use App\Mail\Concerns\IsTransactional;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OneTimeCodeMail extends Mailable
{
    use IsTransactional;
    use Queueable;

    public function __construct(
        public string $code,
        public string $context,
        public int $minutes,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your verification code: '.$this->code);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.portal.code',
            with: ['code' => $this->code, 'context' => $this->context, 'minutes' => $this->minutes, 'brandName' => config('payments.business.name')],
        );
    }
}
