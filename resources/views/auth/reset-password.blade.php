@extends('layouts.app')

@section('title', 'Reset Password — ' . config('app.name'))

@section('content')
    <div class="max-w-lg mx-auto px-3 sm:px-6 py-8 sm:py-14">
        <div class="rounded-2xl sm:rounded-3xl border border-[#E5DEC9] bg-white p-5 sm:p-8 shadow-xl space-y-6">
            <div>
                <span class="inline-flex rounded-full bg-emerald-900/10 px-3 py-1 text-xs font-bold uppercase tracking-wider text-emerald-900">
                    Set New Password
                </span>
                <h1 class="mt-3 text-2xl font-bold text-stone-900">Create New Password</h1>
                <p class="mt-1 text-sm text-stone-600">
                    Choose a strong password (minimum 8 characters with letters and numbers).
                </p>
            </div>

            <form method="POST" action="{{ route('password.update') }}" class="space-y-4" data-validate novalidate>
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <x-ui.form-field
                    name="email"
                    label="Email Address"
                    type="email"
                    :value="old('email', $email)"
                    autocomplete="email"
                    required
                />

                <x-ui.form-field
                    name="password"
                    label="New Password"
                    type="password"
                    autocomplete="new-password"
                    hint="Min 8 chars, letters + numbers"
                    required
                />

                <x-ui.form-field
                    name="password_confirmation"
                    label="Confirm New Password"
                    type="password"
                    autocomplete="new-password"
                    required
                />

                <button
                    type="submit"
                    class="w-full rounded-xl bg-emerald-900 px-5 py-3.5 text-sm font-bold text-white shadow-sm hover:bg-emerald-950 transition cursor-pointer"
                >
                    Reset Password
                </button>
            </form>
        </div>
    </div>
@endsection
