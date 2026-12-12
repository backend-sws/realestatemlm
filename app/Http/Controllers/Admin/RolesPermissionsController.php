<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\RolePermission;
use App\Models\User;
use App\Models\UserPermissionOverride;
use App\Services\PermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RolesPermissionsController extends Controller
{
    public function index(Request $request): View
    {
        $selectedRoleValue = $request->string('role')->toString() ?: UserRole::SalesAdmin->value;
        $candidateRole = UserRole::tryFrom($selectedRoleValue);
        $selectedRole = ($candidateRole !== null && $candidateRole->isStaff()) ? $candidateRole : UserRole::SalesAdmin;

        $roles = collect(UserRole::cases())
            ->filter(fn (UserRole $r): bool => $r->isStaff())
            ->values()
            ->map(fn (UserRole $r): array => [
                'value' => $r->value,
                'label' => $r->label(),
                'user_count' => User::query()->where('role', $r->value)->count(),
            ]);

        $matrix = PermissionService::resolvedMatrixForRole($selectedRole);
        $catalog = PermissionService::catalog();

        $users = User::query()
            ->whereNotIn('role', [UserRole::Associate->value, UserRole::Customer->value])
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role']);
        $overrides = UserPermissionOverride::query()
            ->with('user:id,name,email,role')
            ->latest('id')
            ->get();

        return view('admin.roles-permissions.index', [
            'roles' => $roles,
            'selectedRole' => $selectedRole,
            'matrix' => $matrix,
            'catalog' => $catalog,
            'moduleActions' => PermissionService::MODULE_ACTIONS,
            'specialButtonKeys' => PermissionService::SPECIAL_BUTTON_KEYS,
            'users' => $users,
            'overrides' => $overrides,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string'],
            'permissions' => ['nullable', 'array'],
        ]);

        $role = UserRole::from($validated['role']);
        abort_unless($role->isStaff(), 422, 'Permissions apply only to admin/staff roles.');
        $granted = collect($validated['permissions'] ?? [])->map(fn ($v): string => (string) $v)->flip();

        foreach ($granted->keys()->all() as $grantedKey) {
            if (preg_match('/^(sub\.[a-z_]+\.[a-z_]+)/', $grantedKey, $m) === 1) {
                $parentModule = PermissionService::parentModuleForSubmodule($m[1]);
                if ($parentModule !== null && ! $granted->has($parentModule)) {
                    $granted->put($parentModule, true);
                }
            }
        }

        $actorId = $request->user()->id;

        foreach (PermissionService::allKeys() as $key) {
            // SuperAdmin always retains Master & Policy Settings + Roles View/Edit access so they cannot lock themselves out.
            $allowed = ($role === UserRole::SuperAdmin && in_array($key, ['module.settings', 'module.settings.edit', 'sub.settings.roles', 'sub.settings.roles.edit'], true))
                ? true
                : $granted->has($key);

            RolePermission::query()->updateOrCreate(
                ['role' => $role->value, 'permission_key' => $key],
                ['allowed' => $allowed, 'updated_by' => $actorId],
            );
        }

        PermissionService::clearCache();

        AuditLog::query()->create([
            'actor_id' => $actorId,
            'action' => 'ROLE_PERMISSIONS_UPDATED',
            'entity_type' => RolePermission::class,
            'entity_id' => 0,
            'after_state' => [
                'role' => $role->value,
                'granted' => $granted->keys()->values()->all(),
            ],
            'reason' => "Updated permissions for role {$role->label()}",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()
            ->route('admin.roles-permissions.index', ['role' => $role->value])
            ->with('status', "Permissions updated for {$role->label()}.");
    }

    public function reset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string'],
        ]);

        $role = UserRole::from($validated['role']);
        abort_unless($role->isStaff(), 422, 'Permissions apply only to admin/staff roles.');

        RolePermission::query()->where('role', $role->value)->delete();
        PermissionService::clearCache();

        AuditLog::query()->create([
            'actor_id' => $request->user()->id,
            'action' => 'ROLE_PERMISSIONS_RESET',
            'entity_type' => RolePermission::class,
            'entity_id' => 0,
            'after_state' => ['role' => $role->value],
            'reason' => "Reset permissions to defaults for {$role->label()}",
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()
            ->route('admin.roles-permissions.index', ['role' => $role->value])
            ->with('status', "{$role->label()} permissions reset to defaults.");
    }

    public function storeUserOverride(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'permission_key' => ['required', 'string', 'in:'.implode(',', PermissionService::allKeys())],
            'allowed' => ['required', 'boolean'],
        ]);

        $override = UserPermissionOverride::query()->updateOrCreate(
            [
                'user_id' => (int) $validated['user_id'],
                'permission_key' => $validated['permission_key'],
            ],
            [
                'allowed' => (bool) $validated['allowed'],
                'updated_by' => $request->user()->id,
            ],
        );

        PermissionService::clearCache();

        AuditLog::query()->create([
            'actor_id' => $request->user()->id,
            'action' => 'USER_PERMISSION_OVERRIDE_SAVED',
            'entity_type' => UserPermissionOverride::class,
            'entity_id' => $override->id,
            'after_state' => [
                'user_id' => (int) $validated['user_id'],
                'permission_key' => $validated['permission_key'],
                'allowed' => (bool) $validated['allowed'],
            ],
            'reason' => 'Saved per-user permission override',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()
            ->route('admin.roles-permissions.index', ['role' => $request->string('role')->toString() ?: UserRole::SalesAdmin->value])
            ->with('status', 'User permission override saved.');
    }

    public function destroyUserOverride(Request $request, UserPermissionOverride $override): RedirectResponse
    {
        $before = $override->only(['user_id', 'permission_key', 'allowed']);
        $overrideId = $override->id;
        $override->delete();
        PermissionService::clearCache();

        AuditLog::query()->create([
            'actor_id' => $request->user()->id,
            'action' => 'USER_PERMISSION_OVERRIDE_REMOVED',
            'entity_type' => UserPermissionOverride::class,
            'entity_id' => $overrideId,
            'before_state' => $before,
            'reason' => 'Removed per-user permission override',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('status', 'User permission override removed.');
    }
}
