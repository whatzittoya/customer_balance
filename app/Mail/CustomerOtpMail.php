<?php

namespace App\Mail;

use App\Models\Client;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The 6-digit sign-in code for a store's customer app. */
class CustomerOtpMail extends Mailable
{
    public function __construct(
        public Client $client,
        public string $customerName,
        public string $code,
        public int $minutes,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address((string) config('mail.from.address'), $this->client->name),
            subject: $this->code . ' is your ' . $this->client->name . ' sign-in code',
        );
    }

    public function content(): Content
    {
        return new Content(
            html: 'mail.otp',
            text: 'mail.otp_text',
            with: ['theme' => $this->client->theme(), 'logo' => $this->client->logoUrl()],
        );
    }
}
