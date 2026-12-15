<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use MongoDB\Laravel\Auth\User as Authenticatable;

/**
 * @property array<string, mixed>|null $stats raw lifetime counters; only changed by StatsService's atomic $inc,
 *                                            read them with StatsServiceInterface::forUser()
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const DEFAULT_PREFERENCES = ['volume' => 100, 'mute' => false];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'preferences',
        'is_guest',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'stats',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_guest' => 'boolean',
        ];
    }

    /**
     * Sound preferences, with defaults for users stored without them.
     *
     * @return array{volume: int, mute: bool}
     */
    public function soundPreferences(): array
    {
        $preferences = is_array($this->preferences) ? $this->preferences : [];

        return [
            'volume' => (int) ($preferences['volume'] ?? self::DEFAULT_PREFERENCES['volume']),
            'mute' => (bool) ($preferences['mute'] ?? self::DEFAULT_PREFERENCES['mute']),
        ];
    }
}
