<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use App\Services\PermissionService;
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
    'district',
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
    'is_profile_locked',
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
            'is_profile_locked' => 'boolean',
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

    public function canAccess(string $permissionKey): bool
    {
        return PermissionService::canAccess($this, $permissionKey);
    }

    public function canAccessAdminPanel(): bool
    {
        return $this->role !== null && $this->role->isStaff();
    }

    public function isActive(): bool
    {
        return strtoupper((string) $this->status) === 'ACTIVE';
    }

    public function profileCompletionPercent(): int
    {
        $fields = [
            $this->name,
            $this->father_husband_name,
            $this->gender,
            $this->mobile,
            $this->email,
            $this->date_of_birth,
            $this->pan_number,
            $this->country,
            $this->state,
            $this->city,
            $this->landmark,
            $this->pincode,
            $this->address,
            $this->nominee_name,
            $this->nominee_relation,
            $this->profile_photo_path,
        ];

        $filled = 0;
        foreach ($fields as $value) {
            if ($value !== null && trim((string) $value) !== '') {
                $filled++;
            }
        }

        return (int) round(($filled / count($fields)) * 100);
    }
}
