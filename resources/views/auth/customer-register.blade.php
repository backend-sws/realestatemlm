@extends('layouts.app')

@section('title', 'Customer Registration — ' . ($siteBrand['name'] ?? config('app.name')))

@section('content')
    <section class="bg-mint-band py-8 sm:py-14 lg:py-16">
        <div class="max-w-5xl mx-auto px-3 sm:px-6">
            <div class="grid lg:grid-cols-12 rounded-2xl sm:rounded-3xl overflow-hidden border border-[#001935]/15 bg-white shadow-xl">
                {{-- Left Forest Green Buyer Panel --}}
                <div class="lg:col-span-5 bg-gradient-to-br from-[#034F2F] via-[#045C37] to-[#001935] text-white p-5 sm:p-8 lg:p-10 flex flex-col justify-between gap-6 min-w-0 border-b-4 lg:border-b-0 lg:border-r-4 border-[#EC7308]">
                    <div class="space-y-4">
                        <span class="inline-flex rounded-full bg-[#EC7308] px-3 py-1 text-[11px] font-display font-bold uppercase tracking-wider text-white shadow-xs">
                            Customer Buyer Portal
                        </span>
                        <h1 class="font-display text-2xl sm:text-3xl font-bold leading-snug text-white">
                            Track Your Plot Bookings, Receipts &amp; Invoices
                        </h1>
                        <p class="text-sm text-emerald-50/90 leading-relaxed">
                            Sign up with the mobile number or email used during your plot booking to access digital invoices, payment slips, and registry documents.
                        </p>

                        <ul class="space-y-2.5 pt-2 text-xs text-emerald-50">
                            <li class="flex items-start gap-2">
                                <span class="font-bold text-[#6EE7B7]">✓</span>
                                <span>Download or print official Booking Invoices &amp; Installment Slips anytime.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="font-bold text-[#6EE7B7]">✓</span>
                                <span>Check agreed plot price, discount applied, paid total, and balance due.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span class="font-bold text-[#6EE7B7]">✓</span>
                                <span>Browse live available plots across all our plotted townships.</span>
                            </li>
                        </ul>
                    </div>

                    @if (app()->environment('local'))
                        <div class="rounded-2xl border border-white/20 bg-white/10 p-4 text-xs text-emerald-50">
                            <div class="font-bold text-[#FDE68A] uppercase tracking-wider">Local Demo Buyer Account</div>
                            <div class="mt-1 font-mono font-semibold text-white break-all">customer@realestatemlm.test / Password@123</div>
                        </div>
                    @endif
                </div>

                {{-- Right Crisp White Form --}}
                <div class="lg:col-span-7 p-5 sm:p-8 lg:p-10 bg-white min-w-0">
                    <div class="mb-6">
                        <p class="eyebrow">Buyer Self-Service</p>
                        <h2 class="mt-1 font-display text-2xl font-bold text-[#001935]">Create Customer Account</h2>
                        <p class="text-sm text-[#52606D] mt-1">Use the mobile number &amp; email linked to your plot inquiry or booking.</p>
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
                            hint="Auto-filled if an advisor shared a plot link with you"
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
                            class="mt-2 w-full rounded-xl bg-[#D95F02] hover:bg-[#C25500] px-5 py-3.5 text-sm font-display font-bold uppercase tracking-wider text-white shadow-sm transition cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#D95F02]"
                        >
                            Create Customer Portal Account
                        </button>
                    </form>

                    <p class="mt-6 pt-5 border-t border-slate-100 text-center text-sm text-[#52606D]">
                        Already registered?
                        <a href="{{ route('login') }}" class="font-bold text-[#034F2F] hover:underline">
                            Sign In here
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </section>
@endsection
