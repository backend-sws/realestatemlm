@extends('layouts.admin')

@section('title', 'Change Password — ' . config('app.name'))
@section('page-title', 'Change Password')
@section('page-subtitle', 'Update your account login password')

@section('content')
    <div class="max-w-lg">
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="admin-card-header px-6 py-4">
                <h2 class="font-display text-base font-bold text-slate-900">Update Login Password</h2>
                <p class="text-xs text-slate-500 mt-0.5">Logged in as {{ auth()->user()?->name }} ({{ auth()->user()?->role?->label() }})</p>
            </div>
            <form method="POST" action="{{ route('admin.change-password.update') }}" class="p-6 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Current Password *</label>
                    <input type="password" name="current_password" required class="form-control" autocomplete="current-password">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">New Password (min 8 characters) *</label>
                    <input type="password" name="password" required minlength="8" class="form-control" autocomplete="new-password">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Confirm New Password *</label>
                    <input type="password" name="password_confirmation" required minlength="8" class="form-control" autocomplete="new-password">
                </div>
                <div class="pt-2">
                    <button type="submit" class="btn-primary">Update Password</button>
                </div>
            </form>
        </section>
    </div>
@endsection
