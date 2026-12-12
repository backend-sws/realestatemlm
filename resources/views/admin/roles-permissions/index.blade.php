@extends('layouts.admin')

@section('title', 'Roles & Permissions — ' . config('app.name'))
@section('page-title', 'Roles, Module & Button Permissions')
@section('page-subtitle', 'Control which modules and action buttons each role or specific user can see and use')

@section('content')
    <div class="space-y-6">
        {{-- Role Selector Pills --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    @foreach ($roles as $r)
                        @php $isSel = $selectedRole->value === $r['value']; @endphp
                        <a
                            href="{{ route('admin.roles-permissions.index', ['role' => $r['value']]) }}"
                            class="rounded-xl px-3.5 py-2 text-xs font-semibold transition flex items-center gap-2 {{ $isSel ? 'bg-[#034F2F] text-white shadow-xs ring-2 ring-[#EC7308]/50' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}"
                        >
                            <span>{{ $r['label'] }}</span>
                            <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $isSel ? 'bg-white/20 text-white' : 'bg-white text-slate-600' }}">{{ $r['user_count'] }}</span>
                        </a>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('admin.roles-permissions.reset') }}">
                    @csrf
                    <input type="hidden" name="role" value="{{ $selectedRole->value }}">
                    <button type="submit" class="btn-outline btn-xs" onclick="return confirm('Reset {{ $selectedRole->label() }} permissions to system defaults?')">
                        Reset to Defaults
                    </button>
                </form>
            </div>
        </section>

        {{-- Permission Matrix Form --}}
        <form method="POST" action="{{ route('admin.roles-permissions.update') }}" class="space-y-6">
            @csrf
            @method('PUT')
            <input type="hidden" name="role" value="{{ $selectedRole->value }}">

            {{-- 1. Module-Wise Granular CRUD Matrix --}}
            <section class="rounded-2xl border border-emerald-200 bg-white shadow-sm overflow-hidden">
                <div class="admin-card-header px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display text-sm font-bold text-slate-900">1. Module-Wise Granular Permissions (Independent CRUD)</h2>
                        <p class="text-[11px] text-slate-500">Har module ke liye <strong>View, Create, Edit, Delete, Approve</strong> aur <strong>Export</strong> alag-alag control karein for {{ $selectedRole->label() }}.</p>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" class="btn-outline btn-xs" onclick="document.querySelectorAll('.perm-matrix-cb').forEach(c => { if(!c.disabled) c.checked = true; })">Select All</button>
                        <button type="button" class="btn-outline btn-xs" onclick="document.querySelectorAll('.perm-matrix-cb').forEach(c => { if(!c.disabled) c.checked = c.dataset.action === 'view'; })">View Only All</button>
                        <button type="button" class="btn-outline btn-xs" onclick="document.querySelectorAll('.perm-matrix-cb').forEach(c => { if(!c.disabled) c.checked = false; })">Clear All</button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/90 text-[11px] font-bold uppercase tracking-wider text-slate-600">
                                <th scope="col" class="px-5 py-3 min-w-[260px]">Module</th>
                                @foreach ($moduleActions as $actionKey => $actionLabel)
                                    <th scope="col" class="px-3 py-3 text-center whitespace-nowrap">
                                        <div>{{ $actionLabel }}</div>
                                        <div class="mt-1 flex items-center justify-center gap-1 font-normal normal-case">
                                            <button type="button" class="text-[10px] text-emerald-700 hover:underline" onclick="document.querySelectorAll('.perm-matrix-cb[data-action=\'{{ $actionKey }}\']').forEach(c => { if(!c.disabled) c.checked = true; })">All</button>
                                            <span class="text-slate-300">/</span>
                                            <button type="button" class="text-[10px] text-rose-600 hover:underline" onclick="document.querySelectorAll('.perm-matrix-cb[data-action=\'{{ $actionKey }}\']').forEach(c => { if(!c.disabled) c.checked = false; })">None</button>
                                        </div>
                                    </th>
                                @endforeach
                                <th scope="col" class="px-4 py-3 text-right whitespace-nowrap">Row</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($catalog['modules'] as $moduleKey => $meta)
                                @php
                                    $submodules = $catalog['submodules'][$moduleKey] ?? [];
                                @endphp
                                <tr class="bg-slate-50/60 hover:bg-slate-100/70 transition" data-module-row="{{ $moduleKey }}">
                                    <td class="px-5 py-3.5 align-top">
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-extrabold text-[#001935] uppercase tracking-wide">{{ $meta['label'] }}</span>
                                            @if (count($submodules) > 0)
                                                <button
                                                    type="button"
                                                    onclick="document.querySelectorAll('.sub-row-{{ str_replace('.', '-', $moduleKey) }}').forEach(r => r.classList.toggle('hidden'));"
                                                    class="rounded-full bg-emerald-100/80 px-2 py-0.5 text-[10px] font-bold text-[#034F2F] hover:bg-emerald-200/80 cursor-pointer"
                                                >
                                                    {{ count($submodules) }} Submenus ▾
                                                </button>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-slate-500 mt-0.5">{{ $meta['description'] }}</div>
                                    </td>
                                    @foreach ($moduleActions as $actionKey => $actionLabel)
                                        @php
                                            $permKey = \App\Services\PermissionService::permissionKeyForModuleAction($moduleKey, $actionKey);
                                            $locked = $selectedRole === \App\Enums\UserRole::SuperAdmin && in_array($permKey, ['module.settings', 'module.settings.edit'], true);
                                            $checked = $locked || ($matrix[$permKey] ?? false);
                                            $accentClass = match ($actionKey) {
                                                'delete' => 'accent-rose-600',
                                                'edit' => 'accent-amber-600',
                                                'approve' => 'accent-indigo-600',
                                                'export' => 'accent-sky-600',
                                                default => 'accent-[#034F2F]',
                                            };
                                        @endphp
                                        <td class="px-3 py-3.5 text-center align-middle">
                                            <label class="inline-flex items-center justify-center p-1.5 rounded-lg hover:bg-slate-200/60 cursor-pointer" title="{{ $meta['label'] }} — {{ $actionLabel }}">
                                                <input
                                                    type="checkbox"
                                                    name="permissions[]"
                                                    value="{{ $permKey }}"
                                                    data-module="{{ $moduleKey }}"
                                                    data-action="{{ $actionKey }}"
                                                    @checked($checked)
                                                    @disabled($locked)
                                                    class="perm-matrix-cb h-4 w-4 rounded {{ $accentClass }}"
                                                >
                                            </label>
                                        </td>
                                    @endforeach
                                    <td class="px-4 py-3.5 text-right align-middle whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button" class="btn-outline btn-xs" onclick="document.querySelectorAll('[data-module=\'{{ $moduleKey }}\'], [data-parent-module=\'{{ $moduleKey }}\']').forEach(c => { if(!c.disabled) c.checked = true; })">All</button>
                                            <button type="button" class="btn-outline btn-xs" onclick="document.querySelectorAll('[data-module=\'{{ $moduleKey }}\'], [data-parent-module=\'{{ $moduleKey }}\']').forEach(c => { if(!c.disabled) c.checked = false; })">None</button>
                                        </div>
                                    </td>
                                </tr>

                                @foreach ($submodules as $subKey => $subMeta)
                                    @php
                                        $supportedActions = $subMeta['actions'] ?? ['view'];
                                    @endphp
                                    <tr class="sub-row-{{ str_replace('.', '-', $moduleKey) }} bg-white hover:bg-emerald-50/30 transition">
                                        <td class="pl-9 pr-5 py-2.5 align-top border-l-2 border-emerald-200">
                                            <div class="text-xs font-semibold text-slate-800">↳ {{ $subMeta['label'] }}</div>
                                            <div class="text-[11px] text-slate-500 mt-0.5">{{ $subMeta['description'] }}</div>
                                        </td>
                                        @foreach ($moduleActions as $actionKey => $actionLabel)
                                            @if (in_array($actionKey, $supportedActions, true))
                                                @php
                                                    $subPermKey = \App\Services\PermissionService::permissionKeyForSubmoduleAction($subKey, $actionKey);
                                                    $subLocked = $selectedRole === \App\Enums\UserRole::SuperAdmin && in_array($subPermKey, ['sub.settings.roles', 'sub.settings.roles.edit'], true);
                                                    $subChecked = $subLocked || ($matrix[$subPermKey] ?? false);
                                                    $accentClass = match ($actionKey) {
                                                        'delete' => 'accent-rose-600',
                                                        'edit' => 'accent-amber-600',
                                                        'approve' => 'accent-indigo-600',
                                                        'export' => 'accent-sky-600',
                                                        default => 'accent-[#034F2F]',
                                                    };
                                                @endphp
                                                <td class="px-3 py-2.5 text-center align-middle">
                                                    <label class="inline-flex items-center justify-center p-1 rounded-lg hover:bg-slate-100 cursor-pointer" title="{{ $subMeta['label'] }} — {{ $actionLabel }}">
                                                        <input
                                                            type="checkbox"
                                                            name="permissions[]"
                                                            value="{{ $subPermKey }}"
                                                            data-parent-module="{{ $moduleKey }}"
                                                            data-submodule="{{ $subKey }}"
                                                            data-action="{{ $actionKey }}"
                                                            @checked($subChecked)
                                                            @disabled($subLocked)
                                                            class="perm-matrix-cb h-3.5 w-3.5 rounded {{ $accentClass }}"
                                                        >
                                                    </label>
                                                </td>
                                            @else
                                                <td class="px-3 py-2.5 text-center align-middle text-slate-300 text-xs select-none">—</td>
                                            @endif
                                        @endforeach
                                        <td class="px-4 py-2.5 text-right align-middle whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1">
                                                <button type="button" class="text-[10px] font-semibold text-emerald-700 hover:underline px-1" onclick="this.closest('tr').querySelectorAll('.perm-matrix-cb').forEach(c => { if(!c.disabled) c.checked = true; })">All</button>
                                                <span class="text-slate-300 text-[10px]">/</span>
                                                <button type="button" class="text-[10px] font-semibold text-rose-600 hover:underline px-1" onclick="this.closest('tr').querySelectorAll('.perm-matrix-cb').forEach(c => { if(!c.disabled) c.checked = false; })">None</button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- 2. Special High-Risk Controls --}}
            <section class="rounded-2xl border border-amber-200 bg-white shadow-sm overflow-hidden">
                <div class="admin-card-header px-5 py-3.5 flex items-center justify-between gap-2">
                    <div>
                        <h2 class="font-display text-sm font-bold text-slate-900">2. Special High-Risk Actions</h2>
                        <p class="text-[11px] text-slate-500">Sensitive financial &amp; impersonation actions for {{ $selectedRole->label() }}.</p>
                    </div>
                </div>
                <div class="grid gap-3 p-5 sm:grid-cols-3">
                    @foreach ($specialButtonKeys as $key)
                        @php $meta = $catalog['buttons'][$key] ?? ['label' => $key, 'description' => '']; @endphp
                        <label class="flex items-start justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/50 p-3.5 hover:bg-slate-50 cursor-pointer">
                            <div>
                                <div class="text-xs font-bold text-slate-900">{{ $meta['label'] }}</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">{{ $meta['description'] }}</div>
                            </div>
                            <input
                                type="checkbox"
                                name="permissions[]"
                                value="{{ $key }}"
                                @checked($matrix[$key] ?? false)
                                class="perm-matrix-cb mt-0.5 h-4 w-4 accent-[#EC7308] rounded shrink-0"
                            >
                        </label>
                    @endforeach
                </div>
            </section>

            <div class="flex justify-end">
                <button type="submit" class="btn-primary">Save {{ $selectedRole->label() }} Permissions</button>
            </div>
        </form>

        {{-- Per-User Override Section --}}
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="admin-card-header px-6 py-4">
                <h2 class="font-display text-base font-bold text-slate-900">3. Individual User Permission Override (Optional)</h2>
                <p class="text-xs text-slate-500 mt-0.5">Grant or hide a specific module or button for one user without changing their whole role.</p>
            </div>
            <form method="POST" action="{{ route('admin.roles-permissions.user-override') }}" class="p-6 grid gap-4 sm:grid-cols-4 items-end border-b border-slate-100">
                @csrf
                @method('PUT')
                <input type="hidden" name="role" value="{{ $selectedRole->value }}">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Select User *</label>
                    <select name="user_id" required class="form-control">
                        <option value="">Select User</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->role?->label() }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Module / Button *</label>
                    <select name="permission_key" required class="form-control" data-searchable="true">
                        <option value="">Select Module Action</option>
                        @foreach ($catalog['modules'] as $moduleKey => $meta)
                            <optgroup label="{{ $meta['label'] }}">
                                @foreach ($moduleActions as $actionKey => $actionLabel)
                                    @php $optKey = \App\Services\PermissionService::permissionKeyForModuleAction($moduleKey, $actionKey); @endphp
                                    <option value="{{ $optKey }}">{{ $meta['label'] }} — {{ $actionLabel }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                        <optgroup label="Special High-Risk Actions">
                            @foreach ($specialButtonKeys as $key)
                                <option value="{{ $key }}">{{ $catalog['buttons'][$key]['label'] ?? $key }}</option>
                            @endforeach
                        </optgroup>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Access *</label>
                    <select name="allowed" required class="form-control">
                        <option value="1">Allow (Show)</option>
                        <option value="0">Deny (Hide)</option>
                    </select>
                </div>
                <div>
                    <button type="submit" class="btn-primary w-full">Apply Override</button>
                </div>
            </form>

            <div class="p-4">
                <x-ui.table id="user-overrides-table" caption="Active User Overrides">
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">User</th>
                            <th scope="col">Role</th>
                            <th scope="col">Permission</th>
                            <th scope="col">Status</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($overrides as $idx => $ov)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <th scope="row">{{ $ov->user?->name }} <span class="text-xs text-slate-500">({{ $ov->user?->email }})</span></th>
                                <td>{{ $ov->user?->role?->label() }}</td>
                                <td>
                                    <div class="text-xs font-semibold text-slate-800">{{ \App\Services\PermissionService::labelForKey($ov->permission_key) }}</div>
                                    <div class="font-mono text-[10px] text-slate-400">{{ $ov->permission_key }}</div>
                                </td>
                                <td>
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $ov->allowed ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $ov->allowed ? 'Allowed' : 'Hidden / Denied' }}
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('admin.roles-permissions.user-override.destroy', $ov) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger btn-xs">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-6 text-slate-500">No per-user overrides configured.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>
            </div>
        </section>
    </div>

    <script>
        (function () {
            document.addEventListener('change', function (e) {
                const cb = e.target;
                if (!cb.classList || !cb.classList.contains('perm-matrix-cb')) {
                    return;
                }

                const mod = cb.dataset.module;
                const action = cb.dataset.action;

                if (mod && action) {
                    document.querySelectorAll(
                        `.perm-matrix-cb[data-parent-module="${mod}"][data-action="${action}"]`
                    ).forEach(function (child) {
                        if (!child.disabled) {
                            child.checked = cb.checked;
                        }
                    });
                }

                const parentMod = cb.dataset.parentModule;
                if (parentMod && cb.checked) {
                    const parentView = document.querySelector(
                        `.perm-matrix-cb[data-module="${parentMod}"][data-action="view"]`
                    );
                    if (parentView && !parentView.disabled) {
                        parentView.checked = true;
                    }
                }
            });
        })();
    </script>
@endsection
