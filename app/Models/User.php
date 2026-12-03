<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const SESSION_VERSION_KEY = 'account_session_version';

    protected $attributes = [
        'is_active' => true,
        'session_version' => 0,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'session_version',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'session_version' => 'integer',
        ];
    }

    public function assignedRole(): ?Role
    {
        return Role::tryFrom((string) $this->role);
    }

    public function canSignIn(): bool
    {
        return $this->is_active && $this->assignedRole() !== null;
    }

    public static function hasSupportedPasswordFormat(#[\SensitiveParameter] string $password): bool
    {
        return strlen($password) <= 72 && ! str_contains($password, "\0");
    }

    public function setPlainPassword(#[\SensitiveParameter] string $password): void
    {
        $this->password = Hash::make($password);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function cancelledOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'cancelled_by');
    }

    public function uploadedDesignRevisions(): HasMany
    {
        return $this->hasMany(DesignRevision::class);
    }

    public function reviewedDesignRevisions(): HasMany
    {
        return $this->hasMany(DesignRevision::class, 'reviewed_by');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function productionHistories(): HasMany
    {
        return $this->hasMany(ProductionHistory::class);
    }
}
