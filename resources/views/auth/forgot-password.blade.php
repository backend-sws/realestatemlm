@extends('layouts.app')

@section('title', 'Forgot Password — ' . ($siteBrand['name'] ?? config('app.name')))

@section('content')
    <section class="bg-mint-band py-8 sm:py-14">
        <div class="max-w-lg mx-auto px-3 sm:px-6">
            <div class="rounded-2xl sm:rounded-3xl border border-[#001935]/15 border-t-4 border-t-[#EC7308] bg-white p-5 sm:p-8 shadow-xl space-y-6">
                <div>
                    <span class="inline-flex rounded-full bg-[#EAF7F0] border border-[#009966]/25 px-3 py-1 text-xs font-bold uppercase tracking-wider text-[#034F2F]">
                        Account Recovery
                    </span>
                    <h1 class="mt-3 font-display text-2xl font-bold text-[#001935]">Forgot Password?</h1>
                    <p class="mt-1 text-sm text-[#52606D]">
                        Enter your registered email address and we will send you a password reset link.
                    </p>
                </div>

                <form method="POST" action="{{ route('password.email') }}" class="space-y-4" data-validate novalidate>
                    @csrf

                    <x-ui.form-field
                        name="email"
                        label="Registered Email Address"
                        type="email"
                        autocomplete="email"
                        required
                    />

                    <button
                        type="submit"
                        class="w-full rounded-xl bg-[#034F2F] hover:bg-[#007A52] px-5 py-3.5 text-sm font-display font-bold uppercase tracking-wider text-white shadow-sm transition cursor-pointer"
                    >
                        Send Password Reset Link
                    </button>
                </form>

                <p class="text-center text-sm text-[#52606D]">
                    Remembered your password?
                    <a href="{{ route('login') }}" class="font-bold text-[#C25500] hover:underline">Back to Sign In</a>
                </p>
            </div>
        </div>
    </section>
@endsection
