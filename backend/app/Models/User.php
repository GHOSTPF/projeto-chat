<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar',
        'bio',
        'is_online',
        'last_seen_at',
        'two_factor_secret',
        'two_factor_enabled',
        'locale',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_seen_at'      => 'datetime',
            'password'          => 'hashed',
            'two_factor_enabled' => 'boolean',
            'is_online'         => 'boolean',
        ];
    }

    /** Conversations this user participates in */
    public function conversations(): BelongsToMany
    {
        return $this->belongsToMany(Conversation::class, 'conversation_participants')
            ->withPivot(['joined_at', 'last_read_at', 'is_admin'])
            ->withTimestamps();
    }

    /** Messages sent by this user */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /** Mark user as online */
    public function setOnline(): void
    {
        $this->update(['is_online' => true, 'last_seen_at' => now()]);
    }

    /** Mark user as offline */
    public function setOffline(): void
    {
        $this->update(['is_online' => false, 'last_seen_at' => now()]);
    }
}
