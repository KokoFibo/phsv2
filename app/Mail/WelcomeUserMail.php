<?php

namespace App\Mail;

use App\Models\User;
use App\Support\Bi;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Invitation: the new user chooses their own password through the reset flow. Bilingual, no names. */
class WelcomeUserMail extends Mailable
{
    public function __construct(public User $user, public string $token)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: Bi::subject('You have been invited to :app', ['app' => config('app.name')]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.welcome', with: [
            'user' => $this->user,
            'url' => url('/reset-password/'.$this->token).'?'.http_build_query(['email' => $this->user->email, 'invited' => 1]),
            'hours' => (int) round(config('auth.passwords.users.expire') / 60),
        ]);
    }
}
