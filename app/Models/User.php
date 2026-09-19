<?php

namespace App\Models;

use App\Enums\UserRole;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'wilayah_id',
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'last_login_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
        'wilayah_id' => 'integer',
        'last_login_at' => 'datetime',
        'role' => UserRole::class,
    ];

    public function blesscomnsCreated(): HasMany
    {
        return $this->hasMany(Blesscomn::class, 'created_by');
    }

    public function attendanceReports(): HasMany
    {
        return $this->hasMany(AttendanceReport::class, 'created_by');
    }

    public function blesscomnSplits(): HasMany
    {
        return $this->hasMany(BlesscomnSplit::class, 'created_by');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SUPER_ADMIN;
    }

    public function hasAbility(string $ability): bool
    {
        $role = $this->role instanceof UserRole ? $this->role->value : (string) $this->role;

        if ($role === UserRole::SUPER_ADMIN->value) {
            return true;
        }

        return in_array($role, config("igniteyouth.permissions.{$ability}", []), true);
    }

    public function abilities(): array
    {
        return collect(config('igniteyouth.permissions', []))
            ->keys()
            ->filter(fn (string $ability) => $this->hasAbility($ability))
            ->values()
            ->all();
    }
}
