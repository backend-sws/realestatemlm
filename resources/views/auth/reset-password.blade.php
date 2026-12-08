@extends('layouts.app')

@section('title', 'Reset Password — ' . ($siteBrand['name'] ?? config('app.name')))

@section('content')
    <section class="bg-mint-band py-8 sm:py-14">
        <div class="max-w-lg mx-auto px-3 sm:px-6">
            <div class="rounded-2xl sm:rounded-3xl border border-[#001935]/15 border-t-4 border-t-[#EC7308] bg-white p-5 sm:p-8 shadow-xl space-y-6">
                <div>
                    <span class="inline-flex rounded-full bg-[#EAF7F0] border border-[#009966]/25 px-3 py-1 text-xs font-bold uppercase tracking-wider text-[#034F2F]">
                        Set New Password
                    </span>
                    <h1 class="mt-3 font-display text-2xl font-bold text-[#001935]">Create New Password</h1>
                    <p class="mt-1 text-sm text-[#52606D]">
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
                        class="w-full rounded-xl bg-[#D95F02] hover:bg-[#C25500] px-5 py-3.5 text-sm font-display font-bold uppercase tracking-wider text-white shadow-sm transition cursor-pointer"
                    >
                        Reset Password
                    </button>
                </form>
            </div>
        </div>
    </section>
@endsection
