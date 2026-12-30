<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use Notifiable;

    protected $attributes = ['active' => true];

    protected $fillable = ['name', 'username', 'email', 'password', 'role', 'active'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            $user->username ??= 'user-'.strtolower((string) Str::ulid());
        });
    }

    protected function username(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => $value === null ? null : strtolower(trim($value)));
    }

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'active' => 'boolean'];
    }

    /** Accesso riservato al titolare: gli account cliente della versione precedente restano, ma non entrano. */
    public function canEnter(): bool
    {
        return $this->active && $this->role === 'super_admin';
    }
}
