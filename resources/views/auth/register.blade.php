@extends('layouts.app')

@section('title', 'Associate Registration — ' . config('app.name'))

@section('content')
    <div class="max-w-5xl mx-auto px-3 sm:px-6 py-6 sm:py-12 lg:py-16">
        <div class="grid lg:grid-cols-12 rounded-2xl sm:rounded-3xl overflow-hidden border border-[#E5DEC9] bg-white shadow-xl">
            {{-- Left Light Editorial Panel --}}
            <div class="lg:col-span-5 bg-[#F3EFE7] border-b lg:border-b-0 lg:border-r border-[#E5DEC9] text-stone-900 p-5 sm:p-8 lg:p-10 flex flex-col justify-between gap-6 min-w-0">
                <div class="space-y-4">
                    <span class="inline-flex rounded-full bg-emerald-900/10 px-3 py-1 text-xs font-bold uppercase tracking-wider text-emerald-900">
                        Sponsor-Verified Onboarding
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-bold leading-snug text-stone-900">
                        Join the Real Estate Associate Network
                    </h1>
                    <p class="text-sm text-stone-600 leading-relaxed">
                        Every Associate receives a unique Associate ID and Referral Code linked to an active primary Sponsor.
                    </p>

                    <ul class="space-y-2.5 pt-2 text-xs text-stone-700">
                        <li class="flex items-start gap-2">
                            <span class="font-bold text-emerald-800">✓</span>
                            <span>Active Sponsor Code is mandatory (use <code class="font-mono font-bold">SPON-ROOT</code> for local testing).</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="font-bold text-emerald-800">✓</span>
                            <span>Zero joining fee and ₹0 commission for recruitment or ID creation.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="font-bold text-emerald-800">✓</span>
                            <span>Commissions accrue solely on verified plot sales and cleared brokerage.</span>
                        </li>
                    </ul>
                </div>

                @if (app()->environment('local'))
                    <div class="rounded-2xl border border-[#DFD7C5] bg-white p-4 text-xs text-stone-700">
                        <div class="font-bold text-emerald-900 uppercase tracking-wider">Local Root Sponsor Code</div>
                        <div class="mt-1 font-mono font-semibold">SPON-ROOT (RE-1001)</div>
                    </div>
                @endif
            </div>

            {{-- Right Registration Form --}}
            <div class="lg:col-span-7 p-5 sm:p-8 lg:p-10 bg-white min-w-0">
                <div class="mb-6">
                    <h2 class="text-xl font-bold text-stone-900">Associate Registration Form</h2>
                    <p class="text-sm text-stone-600 mt-1">Create your account under an active sponsor.</p>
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
                                    class="text-xs font-semibold text-emerald-900 hover:underline cursor-pointer"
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
                            <span class="text-xs text-stone-600">Minimum 8 characters with letters &amp; numbers.</span>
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
                                    class="text-xs font-semibold text-emerald-900 hover:underline cursor-pointer"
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

                    <div class="mb-6 rounded-xl border border-[#E5DEC9] bg-[#FAF9F6] p-4">
                        <div class="flex items-start gap-3">
                            <input
                                id="agreement_accepted"
                                name="agreement_accepted"
                                type="checkbox"
                                value="1"
                                @checked(old('agreement_accepted'))
                                required
                                class="mt-1 h-4 w-4 accent-emerald-800 rounded border-stone-400"
                            >
                            <label for="agreement_accepted" class="text-xs sm:text-sm text-stone-700 leading-relaxed">
                                I acknowledge the Associate Agreement and understand that commission is earned strictly on verified plot sales and cleared company brokerage (no joining or recruitment payout).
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
                        class="w-full rounded-xl bg-emerald-900 px-5 py-3.5 text-sm font-bold text-white shadow-sm hover:bg-emerald-950 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-900"
                    >
                        Create Associate Account
                    </button>
                </form>

                <p class="mt-6 text-center text-sm text-stone-600">
                    Already have an account?
                    <a href="{{ route('login') }}" class="font-semibold text-emerald-900 hover:underline">Sign In</a>
                </p>
            </div>
        </div>
    </div>
@endsection
