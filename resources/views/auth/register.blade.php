@extends('layouts.app')

@section('title', 'Associate Registration — ' . ($siteBrand['name'] ?? config('app.name')))

@section('content')
    <section class="bg-mint-band py-8 sm:py-14 lg:py-16">
        <div class="max-w-5xl mx-auto px-3 sm:px-6">
            <div class="grid lg:grid-cols-12 rounded-2xl sm:rounded-3xl overflow-hidden border border-[#001935]/15 bg-white shadow-xl">
                {{-- Left Deep Forest Green Indian Panel --}}
                <div class="lg:col-span-5 bg-gradient-to-br from-[#034F2F] via-[#045C37] to-[#001935] text-white p-5 sm:p-8 lg:p-10 flex flex-col justify-between gap-6 min-w-0 border-b-4 lg:border-b-0 lg:border-r-4 border-[#EC7308]">
                    <div class="space-y-4">
                        <span class="inline-flex rounded-full bg-[#EC7308] px-3 py-1 text-[11px] font-display font-bold uppercase tracking-wider text-white shadow-xs">
                            Partner Onboarding
                        </span>
                        <h1 class="font-display text-2xl sm:text-3xl font-bold leading-snug text-white">
                            Register Your Associate Account
                        </h1>
                        <p class="text-sm text-emerald-50/90 leading-relaxed">
                            Every partner receives a dedicated Associate ID and Referral Link connected to an active primary Sponsor.
                        </p>

                        <ul class="space-y-2.5 pt-2 text-xs text-emerald-50">
                            <li class="flex items-start gap-2">
                                <span class="font-bold text-[#6EE7B7]">✓</span>
                                <span>Active Sponsor Code is required for onboarding.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="font-bold text-[#6EE7B7]">✓</span>
                                <span>Zero registration fee for creating your associate ID.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="font-bold text-[#6EE7B7]">✓</span>
                                <span>Manage plot leads, site visits, KYC, and statements in one portal.</span>
                            </li>
                        </ul>
                    </div>

                    @if (app()->environment('local'))
                        <div class="rounded-2xl border border-white/20 bg-white/10 p-4 text-xs text-emerald-50">
                            <div class="font-bold text-[#FDE68A] uppercase tracking-wider">Local Root Sponsor Code</div>
                            <div class="mt-1 font-mono font-semibold text-white">SPON-ROOT (RE-1001)</div>
                        </div>
                    @endif
                </div>

                {{-- Right Registration Form --}}
                <div class="lg:col-span-7 p-5 sm:p-8 lg:p-10 bg-white min-w-0">
                    <div class="mb-6">
                        <p class="eyebrow">New Partner Form</p>
                        <h2 class="mt-1 font-display text-2xl font-bold text-[#001935]">Create Associate Account</h2>
                        <p class="text-sm text-[#52606D] mt-1">Fill in your details and your sponsor's referral code below.</p>
                    </div>

                    @if ($errors->has('general') || $errors->has('business_rule'))
                        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                            {{ $errors->first('general') ?: $errors->first('business_rule') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('register.submit') }}" data-validate novalidate>
                        @csrf

                        <x-ui.form-field
                            name="name"
                            label="Full Name"
                            type="text"
                            autocomplete="name"
                            enterkeyhint="next"
                            required
                        />

                        <div class="grid sm:grid-cols-2 gap-x-4">
                            <x-ui.form-field
                                name="mobile"
                                label="Mobile Number"
                                type="text"
                                inputmode="numeric"
                                autocomplete="tel"
                                hint="10-digit Indian mobile number"
                                enterkeyhint="next"
                                required
                            />

                            <x-ui.form-field
                                name="email"
                                label="Email Address"
                                type="email"
                                autocomplete="email"
                                autocorrect="off"
                                autocapitalize="none"
                                spellcheck="false"
                                enterkeyhint="next"
                                required
                            />
                        </div>

                        <x-ui.form-field
                            name="sponsor_code"
                            label="Sponsor / Referral Code"
                            type="text"
                            :value="$prefilledSponsor"
                            autocorrect="off"
                            autocapitalize="characters"
                            spellcheck="false"
                            hint="Enter an active Associate ID or Referral Code (e.g. SPON-ROOT)"
                            enterkeyhint="next"
                            required
                        />

                        <div class="grid sm:grid-cols-2 gap-x-4">
                            <div class="form-field">
                                <div class="flex items-center justify-between">
                                    <label for="reg-password">
                                        Password <span class="text-red-700" aria-hidden="true">*</span>
                                    </label>
                                    <button
                                        type="button"
                                        data-toggle-password="reg-password"
                                        aria-pressed="false"
                                        aria-label="Show password"
                                        class="text-xs font-bold text-[#034F2F] hover:text-[#D95F02] hover:underline cursor-pointer"
                                    >
                                        Show
                                    </button>
                                </div>
                                <input
                                    id="reg-password"
                                    name="password"
                                    type="password"
                                    autocomplete="new-password"
                                    minlength="8"
                                    enterkeyhint="next"
                                    required
                                    @if ($errors->has('password')) aria-invalid="true" aria-describedby="reg-password-error" @endif
                                    class="form-control"
                                >
                                <span class="text-xs text-[#52606D]">Minimum 8 characters with letters &amp; numbers.</span>
                                @if ($errors->has('password'))
                                    <span id="reg-password-error" class="text-xs font-medium text-red-700" role="alert">
                                        {{ $errors->first('password') }}
                                    </span>
                                @endif
                            </div>

                            <div class="form-field">
                                <div class="flex items-center justify-between">
                                    <label for="reg-password-confirm">
                                        Confirm Password <span class="text-red-700" aria-hidden="true">*</span>
                                    </label>
                                    <button
                                        type="button"
                                        data-toggle-password="reg-password-confirm"
                                        aria-pressed="false"
                                        aria-label="Show password"
                                        class="text-xs font-bold text-[#034F2F] hover:text-[#D95F02] hover:underline cursor-pointer"
                                    >
                                        Show
                                    </button>
                                </div>
                                <input
                                    id="reg-password-confirm"
                                    name="password_confirmation"
                                    type="password"
                                    autocomplete="new-password"
                                    minlength="8"
                                    enterkeyhint="done"
                                    required
                                    class="form-control"
                                >
                            </div>
                        </div>

                        <div class="mb-6 rounded-xl border border-[#009966]/25 bg-[#EAF7F0] p-4">
                            <div class="flex items-start gap-3">
                                <input
                                    id="agreement_accepted"
                                    name="agreement_accepted"
                                    type="checkbox"
                                    value="1"
                                    @checked(old('agreement_accepted'))
                                    required
                                    class="mt-1 h-4 w-4 accent-[#034F2F] rounded border-stone-400"
                                >
                                <label for="agreement_accepted" class="text-xs sm:text-sm text-[#1F2937] leading-relaxed">
                                    I agree to the Associate Terms &amp; Code of Conduct and confirm my details are accurate.
                                </label>
                            </div>
                            @if ($errors->has('agreement_accepted'))
                                <p class="mt-2 text-xs font-medium text-red-700" role="alert">
                                    {{ $errors->first('agreement_accepted') }}
                                </p>
                            @endif
                        </div>

                        <button
                            type="submit"
                            class="w-full rounded-xl bg-[#034F2F] hover:bg-[#007A52] px-5 py-3.5 text-sm font-display font-bold uppercase tracking-wider text-white shadow-sm transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#034F2F]"
                        >
                            Create Associate Account
                        </button>
                    </form>

                    <p class="mt-6 pt-5 border-t border-slate-100 text-center text-sm text-[#52606D]">
                        Already have an account?
                        <a href="{{ route('login') }}" class="font-bold text-[#C25500] hover:underline">Sign In</a>
                    </p>
                </div>
            </div>
        </div>
    </section>
@endsection
