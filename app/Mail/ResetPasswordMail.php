<?php

namespace App\Mail;

use App\Models\User;
use App\Support\Bi;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Bilingual (Indonesian + Traditional Chinese), no personal names. */
class ResetPasswordMail extends Mailable
{
    public function __construct(public User $user, public string $token)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: Bi::subject('Reset your :app password', ['app' => config('app.name')]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.reset-password', with: [
            'url' => url('/reset-password/'.$this->token).'?'.http_build_query(['email' => $this->user->email]),
            'hours' => (int) round(config('auth.passwords.users.expire') / 60),
        ]);
    }
}
