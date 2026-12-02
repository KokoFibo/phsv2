<?php

namespace App\Models;

use App\Enums\Role;
use App\Mail\ResetPasswordMail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'locale', 'theme', 'vihara_id', 'pandita_id', 'last_login_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
        ];
    }

    public function vihara(): BelongsTo
    {
        return $this->belongsTo(Vihara::class);
    }

    public function pandita(): BelongsTo
    {
        return $this->belongsTo(Pandita::class);
    }

    public function atLeast(Role $role): bool
    {
        return $this->role->value >= $role->value;
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/u', trim($this->name)) ?: [];
        $letters = collect($parts)->filter()->take(2)->map(fn ($p) => Str::upper(mb_substr($p, 0, 1)))->implode('');

        return $letters !== '' ? $letters : '?';
    }

    /** Password reset e-mail: our own designed mailable instead of the framework notification. */
    public function sendPasswordResetNotification($token): void
    {
        Mail::to($this->email)->send(new ResetPasswordMail($this, $token));
    }
}
