@extends('layouts.app')

@section('title', 'Forgot Password — ' . config('app.name'))

@section('content')
    <div class="max-w-lg mx-auto px-3 sm:px-6 py-8 sm:py-14">
        <div class="rounded-2xl sm:rounded-3xl border border-[#E5DEC9] bg-white p-5 sm:p-8 shadow-xl space-y-6">
            <div>
                <span class="inline-flex rounded-full bg-emerald-900/10 px-3 py-1 text-xs font-bold uppercase tracking-wider text-emerald-900">
                    Account Recovery
                </span>
                <h1 class="mt-3 text-2xl font-bold text-stone-900">Forgot Password?</h1>
                <p class="mt-1 text-sm text-stone-600">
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
                    class="w-full rounded-xl bg-emerald-900 px-5 py-3.5 text-sm font-bold text-white shadow-sm hover:bg-emerald-950 transition cursor-pointer"
                >
                    Send Password Reset Link
                </button>
            </form>

            <p class="text-center text-sm text-stone-600">
                Remembered your password?
                <a href="{{ route('login') }}" class="font-semibold text-emerald-900 hover:underline">Back to Sign In</a>
            </p>
        </div>
    </div>
@endsection
