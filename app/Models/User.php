<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'father_husband_name',
    'gender',
    'email',
    'mobile',
    'profile_photo_path',
    'city',
    'state',
    'country',
    'landmark',
    'pincode',
    'address',
    'date_of_birth',
    'pan_number',
    'nominee_name',
    'nominee_relation',
    'password',
    'role',
    'status',
    'referred_by_associate_id',
    'last_login_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'date_of_birth' => 'date',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    public function associate(): HasOne
    {
        return $this->hasOne(Associate::class);
    }

    public function referredByAssociate(): BelongsTo
    {
        return $this->belongsTo(Associate::class, 'referred_by_associate_id');
    }

    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function canAccessAdminPanel(): bool
    {
        return $this->role !== null && $this->role->isStaff();
    }

    public function isActive(): bool
    {
        return strtoupper((string) $this->status) === 'ACTIVE';
    }
}
