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
            'after_data' => [
                'role' => $role->value,
                'granted' => $granted->keys()->values()->all(),
            ],
            'reason' => "Updated permissions for role {$role->label()}",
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

        UserPermissionOverride::query()->updateOrCreate(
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

        return redirect()
            ->route('admin.roles-permissions.index', ['role' => $request->string('role')->toString() ?: UserRole::SalesAdmin->value])
            ->with('status', 'User permission override saved.');
    }

    public function destroyUserOverride(UserPermissionOverride $override): RedirectResponse
    {
        $override->delete();
        PermissionService::clearCache();

        return back()->with('status', 'User permission override removed.');
    }
}
