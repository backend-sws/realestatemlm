@extends('layouts.app')

@section('title', 'Customer Registration — ' . config('app.name'))

@section('content')
    <div class="max-w-5xl mx-auto px-3 sm:px-6 py-6 sm:py-12 lg:py-16">
        <div class="grid lg:grid-cols-12 rounded-2xl sm:rounded-3xl overflow-hidden border border-[#E5DEC9] bg-white shadow-xl">
            {{-- Left Editorial Panel --}}
            <div class="lg:col-span-5 bg-[#F3EFE7] border-b lg:border-b-0 lg:border-r border-[#E5DEC9] text-stone-900 p-5 sm:p-8 lg:p-10 flex flex-col justify-between gap-6 min-w-0">
                <div class="space-y-4">
                    <span class="inline-flex rounded-full bg-emerald-900/10 px-3 py-1 text-xs font-bold uppercase tracking-wider text-emerald-900">
                        Customer Buyer Portal
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-bold leading-snug text-stone-900">
                        Track Your Plot Bookings, Payment Receipts &amp; Invoices
                    </h1>
                    <p class="text-sm text-stone-600 leading-relaxed">
                        Sign up with the same mobile number or email used at the time of plot booking to view your official invoice, installment receipts, and available plots for sale.
                    </p>

                    <ul class="space-y-2.5 pt-2 text-xs text-stone-700">
                        <li class="flex items-start gap-2">
                            <span class="font-bold text-emerald-800">✓</span>
                            <span>Download / print official Booking Invoices &amp; Installment Receipts anytime.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="font-bold text-emerald-800">✓</span>
                            <span>Check total agreed price, discount applied, paid amount, and pending balance.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="font-bold text-emerald-800">✓</span>
                            <span>Explore live available plots across all RERA-listed developments.</span>
                        </li>
                    </ul>
                </div>

                @if (app()->environment('local'))
                    <div class="rounded-2xl border border-[#DFD7C5] bg-white p-4 text-xs text-stone-700">
                        <div class="font-bold text-emerald-900 uppercase tracking-wider">Local Demo Buyer Account</div>
                        <div class="mt-1 font-mono font-semibold">customer@realestatemlm.test / Password@123</div>
                    </div>
                @endif
            </div>

            {{-- Right Form --}}
            <div class="lg:col-span-7 p-5 sm:p-8 lg:p-10 bg-white min-w-0">
                <div class="mb-6">
                    <h2 class="text-xl font-bold text-stone-900">Create Customer Account</h2>
                    <p class="text-sm text-stone-600 mt-1">Use the mobile number &amp; email linked to your plot inquiry or booking.</p>
                </div>

                @if ($errors->has('general') || $errors->has('business_rule'))
                    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                        {{ $errors->first('general') ?: $errors->first('business_rule') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('customer.register.submit') }}" data-validate novalidate>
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
                        name="referral_code"
                        label="Advisor Referral Code (Optional)"
                        type="text"
                        :value="old('referral_code', $prefilledReferral ?? '')"
                        hint="Auto-filled if you opened an Associate's referral link"
                        enterkeyhint="next"
                    />

                    <div class="grid sm:grid-cols-2 gap-x-4">
                        <x-ui.form-field
                            name="password"
                            label="Password"
                            type="password"
                            autocomplete="new-password"
                            hint="Min 8 chars, letters + numbers"
                            enterkeyhint="next"
                            required
                        />

                        <x-ui.form-field
                            name="password_confirmation"
                            label="Confirm Password"
                            type="password"
                            autocomplete="new-password"
                            enterkeyhint="done"
                            required
                        />
                    </div>

                    <button
                        type="submit"
                        class="mt-2 w-full rounded-xl bg-emerald-900 px-5 py-3.5 text-sm font-bold text-white shadow-sm hover:bg-emerald-950 transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-900"
                    >
                        Create Customer Portal Account
                    </button>
                </form>

                <p class="mt-6 text-center text-sm text-stone-600">
                    Already registered?
                    <a href="{{ route('login') }}" class="font-semibold text-emerald-900 hover:underline">
                        Sign In here
                    </a>
                </p>
            </div>
        </div>
    </div>
@endsection
