@extends('layouts.app')

@section('title', 'Sign In — ' . config('app.name'))

@section('content')
    <div class="max-w-5xl mx-auto px-3 sm:px-6 py-6 sm:py-12 lg:py-16">
        <div class="grid lg:grid-cols-12 rounded-2xl sm:rounded-3xl overflow-hidden border border-[#E5DEC9] bg-white shadow-xl">
            {{-- Left Light Editorial Panel --}}
            <div class="lg:col-span-5 bg-[#F3EFE7] border-b lg:border-b-0 lg:border-r border-[#E5DEC9] text-stone-900 p-5 sm:p-8 lg:p-10 flex flex-col justify-between gap-6 sm:gap-8 min-w-0">
                <div class="space-y-4">
                    <span class="inline-flex rounded-full bg-emerald-900/10 px-3 py-1 text-xs font-bold uppercase tracking-wider text-emerald-900">
                        Role-Based Gateway
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-bold leading-snug text-stone-900">
                        Sign In to Your Operations or Associate Portal
                    </h1>
                    <p class="text-sm text-stone-600 leading-relaxed">
                        Super Admin, Project Manager, Sales Admin, Finance Admin, Auditor, and Associates access their authorized workspaces through one secure gateway.
                    </p>
                </div>

                @if (app()->environment('local'))
                    <div class="rounded-2xl border border-[#DFD7C5] bg-white p-4 space-y-2 text-xs">
                        <div class="font-bold text-emerald-900 uppercase tracking-wider">Local Demo Accounts (Password@123)</div>
                        <ul class="space-y-1 text-stone-700 font-mono text-[11px] break-all">
                            <li>Super Admin: superadmin@realestatemlm.test</li>
                            <li>Project Mgr: projects@realestatemlm.test</li>
                            <li>Sales Admin: sales@realestatemlm.test</li>
                            <li>Finance: finance@realestatemlm.test</li>
                            <li>Associate: associate@realestatemlm.test</li>
                            <li>Customer: customer@realestatemlm.test</li>
                        </ul>
                    </div>
                @endif
            </div>

            {{-- Right Login Form --}}
            <div class="lg:col-span-7 p-5 sm:p-8 lg:p-10 bg-white min-w-0">
                <div class="mb-6">
                    <h2 class="text-xl font-bold text-stone-900">Account Sign In</h2>
                    <p class="text-sm text-stone-600 mt-1">Enter your registered email and password.</p>
                </div>

                @if ($errors->has('general') || $errors->has('business_rule'))
                    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                        {{ $errors->first('general') ?: $errors->first('business_rule') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.submit') }}" data-validate novalidate>
                    @csrf

                    <x-ui.form-field
                        name="email"
                        label="Email Address"
                        type="email"
                        autocomplete="username"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        enterkeyhint="next"
                        required
                    />

                    <div class="form-field">
                        <div class="flex items-center justify-between">
                            <label for="login-password">
                                Password <span class="text-red-700" aria-hidden="true">*</span>
                            </label>
                            <button
                                type="button"
                                data-toggle-password="login-password"
                                aria-pressed="false"
                                aria-label="Show password"
                                class="text-xs font-semibold text-emerald-900 hover:underline cursor-pointer"
                            >
                                Show
                            </button>
                        </div>

                        <input
                            id="login-password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            enterkeyhint="done"
                            required
                            @if ($errors->has('password')) aria-invalid="true" aria-describedby="login-password-error" @endif
                            class="form-control"
                        >

                        @if ($errors->has('password'))
                            <span id="login-password-error" class="text-xs font-medium text-red-700" role="alert">
                                {{ $errors->first('password') }}
                            </span>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 mb-6">
                        <div class="flex items-center gap-2">
                            <input
                                id="remember"
                                name="remember"
                                type="checkbox"
                                value="1"
                                class="h-4 w-4 accent-emerald-800 rounded border-stone-400"
                            >
                            <label for="remember" class="text-sm text-stone-700">Keep me signed in</label>
                        </div>

                        <a href="{{ route('password.request') }}" class="text-sm font-semibold text-emerald-900 hover:underline">
                            Forgot Password?
                        </a>
                    </div>

                    <button
                        type="submit"
                        class="w-full rounded-xl bg-emerald-900 px-5 py-3.5 text-sm font-bold text-white shadow-sm hover:bg-emerald-950 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-900"
                    >
                        Sign In
                    </button>
                </form>

                <div class="mt-6 flex flex-wrap items-center justify-center gap-x-4 gap-y-2 text-sm text-stone-600">
                    <span>
                        Plot Buyer?
                        <a href="{{ route('customer.register') }}" class="font-semibold text-emerald-900 hover:underline">
                            Create Customer Account
                        </a>
                    </span>
                    <span class="text-stone-300">|</span>
                    <span>
                        Joining the sales network?
                        <a href="{{ route('register') }}" class="font-semibold text-emerald-900 hover:underline">
                            Register as Associate
                        </a>
                    </span>
                </div>
            </div>
        </div>
    </div>
@endsection
