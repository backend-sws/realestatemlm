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

            <div class="grid gap-6 lg:grid-cols-2">
                {{-- Sidebar Modules --}}
                <section class="rounded-2xl border border-emerald-200 bg-white shadow-sm overflow-hidden">
                    <div class="admin-card-header px-5 py-3.5 flex items-center justify-between gap-2">
                        <div>
                            <h2 class="font-display text-sm font-bold text-slate-900">1. Sidebar Modules Visibility</h2>
                            <p class="text-[11px] text-slate-500">Checked modules appear in the sidebar and are accessible to {{ $selectedRole->label() }}.</p>
                        </div>
                        <div class="flex gap-1.5">
                            <button type="button" class="btn-outline btn-xs" onclick="document.querySelectorAll('.perm-module-cb').forEach(c => { if(!c.disabled) c.checked = true; })">All</button>
                            <button type="button" class="btn-outline btn-xs" onclick="document.querySelectorAll('.perm-module-cb').forEach(c => { if(!c.disabled) c.checked = false; })">None</button>
                        </div>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach ($catalog['modules'] as $key => $meta)
                            @php
                                $locked = $selectedRole === \App\Enums\UserRole::SuperAdmin && $key === 'module.settings';
                                $checked = $locked || ($matrix[$key] ?? false);
                            @endphp
                            <label class="flex items-start justify-between gap-4 px-5 py-3 hover:bg-slate-50/70 cursor-pointer">
                                <div>
                                    <div class="text-xs font-bold text-slate-900">{{ $meta['label'] }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $meta['description'] }}</div>
                                </div>
                                <input
                                    type="checkbox"
                                    name="permissions[]"
                                    value="{{ $key }}"
                                    @checked($checked)
                                    @disabled($locked)
                                    class="perm-module-cb mt-1 h-4 w-4 accent-[#034F2F] rounded"
                                >
                            </label>
                        @endforeach
                    </div>
                </section>

                {{-- Action Buttons & Controls --}}
                <section class="rounded-2xl border border-amber-200 bg-white shadow-sm overflow-hidden">
                    <div class="admin-card-header px-5 py-3.5 flex items-center justify-between gap-2">
                        <div>
                            <h2 class="font-display text-sm font-bold text-slate-900">2. Action Buttons &amp; Controls Visibility</h2>
                            <p class="text-[11px] text-slate-500">Unchecked buttons are automatically hidden across screens for {{ $selectedRole->label() }}.</p>
                        </div>
                        <div class="flex gap-1.5">
                            <button type="button" class="btn-outline btn-xs" onclick="document.querySelectorAll('.perm-btn-cb').forEach(c => c.checked = true)">All</button>
                            <button type="button" class="btn-outline btn-xs" onclick="document.querySelectorAll('.perm-btn-cb').forEach(c => c.checked = false)">None</button>
                        </div>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach ($catalog['buttons'] as $key => $meta)
                            <label class="flex items-start justify-between gap-4 px-5 py-3 hover:bg-slate-50/70 cursor-pointer">
                                <div>
                                    <div class="text-xs font-bold text-slate-900">{{ $meta['label'] }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $meta['description'] }}</div>
                                </div>
                                <input
                                    type="checkbox"
                                    name="permissions[]"
                                    value="{{ $key }}"
                                    @checked($matrix[$key] ?? false)
                                    class="perm-btn-cb mt-1 h-4 w-4 accent-[#EC7308] rounded"
                                >
                            </label>
                        @endforeach
                    </div>
                </section>
            </div>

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
                        <option value="">Select Permission</option>
                        <optgroup label="Modules">
                            @foreach ($catalog['modules'] as $key => $meta)
                                <option value="{{ $key }}">{{ $meta['label'] }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Action Buttons">
                            @foreach ($catalog['buttons'] as $key => $meta)
                                <option value="{{ $key }}">{{ $meta['label'] }}</option>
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
                                <td class="font-mono text-xs">{{ $ov->permission_key }}</td>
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
@endsection
