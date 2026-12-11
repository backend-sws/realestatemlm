<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\UnauthorizedActionException;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Lead;
use App\Models\User;
use App\Support\ServiceResult;
use App\Traits\NormalizesContact;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class UserManagementService extends BaseService
{
    use NormalizesContact;

    /**
     * List all system users (Staff, Associates, Customers) with optional search, role, and status filters.
     */
    public function listUsers(string $search = '', string $roleFilter = '', string $statusFilter = ''): LengthAwarePaginator
    {
        $query = User::query()
            ->with('associate')
            ->latest('id');

        $trimmed = trim($search);
        if ($trimmed !== '') {
            $query->where(function ($q) use ($trimmed): void {
                $q->where('name', 'like', "%{$trimmed}%")
                    ->orWhere('email', 'like', "%{$trimmed}%")
                    ->orWhere('mobile', 'like', "%{$trimmed}%");
            });
        }

        if ($roleFilter !== '') {
            $query->where('role', $roleFilter);
        }

        if ($statusFilter !== '') {
            $query->where('status', strtoupper($statusFilter));
        }

        return $query->paginate(20)->withQueryString();
    }

    /**
     * Build a full user profile view model including role context, linked bookings/associate, and recent activity.
     *
     * @return array<string, mixed>
     */
    public function getUserProfile(User $user): array
    {
        $user->load(['associate.sponsor.user']);

        $customerBookingsCount = 0;
        if ($user->role === UserRole::Customer) {
            $leadIds = Lead::query()
                ->where(function ($q) use ($user): void {
                    if ($user->mobile) {
                        $q->where('normalized_mobile', $user->mobile);
                    }
                    if ($user->email) {
                        $q->orWhere('normalized_email', strtolower($user->email));
                    }
                })
                ->pluck('id');

            if ($leadIds->isNotEmpty()) {
                $customerBookingsCount = Booking::query()->whereIn('customer_lead_id', $leadIds)->count();
            }
        }

        $recentActivity = AuditLog::query()
            ->where('actor_id', $user->id)
            ->latest()
            ->limit(20)
            ->get();

        return [
            'profileUser' => $user,
            'customerBookingsCount' => $customerBookingsCount,
            'recentActivity' => $recentActivity,
            'roles' => UserRole::cases(),
        ];
    }

    /**
     * Create a Staff, Auditor, or Customer account directly from the Super Admin Users directory.
     *
     * @param  array{name: string, email: string, mobile: string, role: string, password: string}  $data
     */
    public function createUser(User $actor, array $data): ServiceResult
    {
        if (! $actor->canAccess('module.users.create')) {
            throw new UnauthorizedActionException('You do not have permission to create system users.');
        }

        $role = UserRole::from($data['role']);
        if ($role === UserRole::Associate) {
            throw new BusinessRuleException(
                'Sponsor-linked Associates must be created from Associates & KYC so genealogy integrity is enforced.',
                'USE_ASSOCIATE_MODULE',
            );
        }

        return $this->runInTransaction(function () use ($data, $role): ServiceResult {
            $normalizedMobile = $this->normalizeMobile($data['mobile']);
            $normalizedEmail = $this->normalizeEmail($data['email']);

            if ($normalizedMobile === null || strlen($normalizedMobile) !== 10) {
                throw new BusinessRuleException('Enter a valid 10-digit Indian mobile number.', 'INVALID_MOBILE');
            }

            if ($normalizedEmail === null) {
                throw new BusinessRuleException('Enter a valid email address.', 'INVALID_EMAIL');
            }

            $user = User::query()->create([
                'name' => trim($data['name']),
                'email' => $normalizedEmail,
                'mobile' => $normalizedMobile,
                'password' => $data['password'],
                'role' => $role,
                'status' => 'ACTIVE',
                'email_verified_at' => now(),
            ]);

            $this->recordAudit(
                action: 'USER_CREATED_BY_ADMIN',
                entityType: User::class,
                entityId: $user->id,
                after: [
                    'email' => $user->email,
                    'role' => $role->value,
                ],
                reason: "Created {$role->label()} user via Super Admin Users directory",
            );

            return $this->ok("User '{$user->name}' ({$role->label()}) created.", $user, 201);
        });
    }

    /**
     * Update a user's details, status, role, or optional password with audit logging.
     *
     * @param  array{name: string, email: string, mobile: string, role: string, status: string, password?: ?string, reason: string}  $data
     */
    public function updateUser(User $actor, User $target, array $data): ServiceResult
    {
        if (! $actor->canAccess('module.users.edit')) {
            throw new UnauthorizedActionException('You do not have permission to modify user accounts.');
        }

        $newRole = UserRole::from($data['role']);
        $newStatus = strtoupper(trim($data['status']));

        if ($target->id === $actor->id && ($newRole !== UserRole::SuperAdmin || $newStatus !== 'ACTIVE')) {
            throw new BusinessRuleException(
                'You cannot demote or deactivate your own currently active Super Admin account.',
                'SELF_LOCKOUT_BLOCKED',
            );
        }

        return $this->runInTransaction(function () use ($target, $data, $newRole, $newStatus): ServiceResult {
            $normalizedMobile = $this->normalizeMobile($data['mobile']) ?? $target->mobile;
            $normalizedEmail = $this->normalizeEmail($data['email']) ?? $target->email;

            $before = [
                'name' => $target->name,
                'email' => $target->email,
                'mobile' => $target->mobile,
                'role' => $target->role->value,
                'status' => $target->status,
            ];

            $payload = [
                'name' => trim($data['name']),
                'email' => $normalizedEmail,
                'mobile' => $normalizedMobile,
                'role' => $newRole,
                'status' => $newStatus,
            ];

            if (! empty($data['password'])) {
                $payload['password'] = $data['password'];
            }

            $target->update($payload);

            $this->recordAudit(
                action: 'USER_UPDATED',
                entityType: User::class,
                entityId: $target->id,
                before: $before,
                after: [
                    'name' => $target->name,
                    'email' => $target->email,
                    'mobile' => $target->mobile,
                    'role' => $newRole->value,
                    'status' => $newStatus,
                ],
                reason: $data['reason'],
            );

            return $this->ok("User '{$target->name}' updated successfully.", $target);
        });
    }

    /**
     * Switch Super Admin into another active user's workspace panel in audited Impersonation Mode.
     */
    public function startImpersonation(User $actor, User $target): ServiceResult
    {
        if (! $actor->canAccess('btn.impersonate')) {
            throw new UnauthorizedActionException('You do not have permission to impersonate user panels.');
        }

        if (session()->has('impersonator_id')) {
            throw new BusinessRuleException(
                'You are already impersonating another account. Exit impersonation first before switching again.',
                'ALREADY_IMPERSONATING',
            );
        }

        if ($target->id === $actor->id) {
            throw new BusinessRuleException('You are already signed in as this account.', 'SELF_IMPERSONATION');
        }

        if (! $target->isActive()) {
            throw new BusinessRuleException('Cannot impersonate an inactive or suspended account.', 'INACTIVE_USER');
        }

        $this->recordAudit(
            action: 'IMPERSONATION_STARTED',
            entityType: User::class,
            entityId: $target->id,
            after: [
                'target_email' => $target->email,
                'target_role' => $target->role->value,
            ],
            reason: "Super Admin {$actor->email} entered impersonation view for {$target->email}",
        );

        session()->put('impersonator_id', $actor->id);
        session()->put('impersonator_name', $actor->name);

        Auth::login($target);
        request()->session()->regenerate();

        $redirectRoute = match (true) {
            $target->canAccessAdminPanel() => 'admin.dashboard',
            $target->role === UserRole::Customer => 'customer.dashboard',
            default => 'associate.dashboard',
        };

        return $this->ok(
            "Impersonation active: now viewing as {$target->name} ({$target->role->label()}).",
            ['redirect_route' => $redirectRoute],
        );
    }

    /**
     * Exit active impersonation session and restore the original Super Admin session.
     */
    public function stopImpersonation(User $current): ServiceResult
    {
        $impersonatorId = (int) session()->pull('impersonator_id', 0);
        session()->forget('impersonator_name');

        if ($impersonatorId <= 0) {
            throw new UnauthorizedActionException('No active impersonation session found.');
        }

        $superAdmin = User::query()->find($impersonatorId);

        if ($superAdmin === null || ! $superAdmin->isActive() || ! $superAdmin->canAccess('btn.impersonate')) {
            throw new UnauthorizedActionException('Original impersonator account is unavailable.');
        }

        Auth::login($superAdmin);
        request()->session()->regenerate();

        $this->recordAudit(
            action: 'IMPERSONATION_STOPPED',
            entityType: User::class,
            entityId: $current->id,
            after: [
                'exited_user' => $current->email,
                'restored_super_admin' => $superAdmin->email,
            ],
            reason: "Exited impersonation of {$current->email}",
        );

        return $this->ok("Returned to Super Admin ({$superAdmin->name}).");
    }
}
