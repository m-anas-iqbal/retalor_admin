<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PasswordResetOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $otp,
        public readonly string $recipientName,
        public readonly int $expiresInMinutes = 10,
        public readonly string $accountType = 'Shopkeeper Account',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: config('app.name', 'Retalors').' — Password Reset OTP',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.password-reset-otp',
        );
    }
}
