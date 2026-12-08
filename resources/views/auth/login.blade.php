@extends('layouts.app')

@section('title', 'Sign In — ' . ($siteBrand['name'] ?? config('app.name')))

@section('content')
    <section class="bg-mint-band py-8 sm:py-14 lg:py-16">
        <div class="max-w-5xl mx-auto px-3 sm:px-6">
            <div class="grid lg:grid-cols-12 rounded-2xl sm:rounded-3xl overflow-hidden border border-[#001935]/15 bg-white shadow-xl">
                {{-- Left Deep Forest Green Indian Panel --}}
                <div class="lg:col-span-5 bg-gradient-to-br from-[#034F2F] via-[#045C37] to-[#001935] text-white p-5 sm:p-8 lg:p-10 flex flex-col justify-between gap-6 sm:gap-8 min-w-0 border-b-4 lg:border-b-0 lg:border-r-4 border-[#EC7308]">
                    <div class="space-y-4">
                        <span class="inline-flex rounded-full bg-[#EC7308] px-3 py-1 text-[11px] font-display font-bold uppercase tracking-wider text-white shadow-xs">
                            Buyer &amp; Member Portal
                        </span>
                        <h1 class="font-display text-2xl sm:text-3xl font-bold leading-snug text-white">
                            Sign In to Your Account
                        </h1>
                        <p class="text-sm text-emerald-50/90 leading-relaxed">
                            Plot buyers, team partners, and operations staff can sign in safely from one portal to track bookings, receipts, and daily updates.
                        </p>
                    </div>

                    @if (app()->environment('local'))
                        <div class="rounded-2xl border border-white/20 bg-white/10 backdrop-blur-xs p-4 space-y-2 text-xs">
                            <div class="font-bold text-[#FDE68A] uppercase tracking-wider">Local Demo Accounts (Password@123)</div>
                            <ul class="space-y-1 text-emerald-50 font-mono text-[11px] break-all">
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

                {{-- Right Crisp White Login Form --}}
                <div class="lg:col-span-7 p-5 sm:p-8 lg:p-10 bg-white min-w-0">
                    <div class="mb-6">
                        <p class="eyebrow">Welcome Back</p>
                        <h2 class="mt-1 font-display text-2xl font-bold text-[#001935]">Account Sign In</h2>
                        <p class="text-sm text-[#52606D] mt-1">Enter your registered email and password to continue.</p>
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
                                    class="text-xs font-bold text-[#034F2F] hover:text-[#D95F02] hover:underline cursor-pointer"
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
                                    class="h-4 w-4 accent-[#034F2F] rounded border-stone-400"
                                >
                                <label for="remember" class="text-sm text-[#1F2937]">Keep me signed in</label>
                            </div>

                            <a href="{{ route('password.request') }}" class="text-sm font-bold text-[#C25500] hover:underline">
                                Forgot Password?
                            </a>
                        </div>

                        <button
                            type="submit"
                            class="w-full rounded-xl bg-[#D95F02] hover:bg-[#C25500] px-5 py-3.5 text-sm font-display font-bold uppercase tracking-wider text-white shadow-sm transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#D95F02]"
                        >
                            Sign In
                        </button>
                    </form>

                    <div class="mt-6 pt-5 border-t border-slate-100 flex flex-wrap items-center justify-center gap-x-4 gap-y-2 text-sm text-[#52606D]">
                        <span>
                            Plot Buyer?
                            <a href="{{ route('customer.register') }}" class="font-bold text-[#034F2F] hover:underline">
                                Create Buyer Account
                            </a>
                        </span>
                        <span class="text-slate-300">|</span>
                        <span>
                            Team Partner?
                            <a href="{{ route('register') }}" class="font-bold text-[#C25500] hover:underline">
                                Register with Sponsor Code
                            </a>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
