@props([
    'sourcePage' => 'landing',
    'plotCorridors',
    'plotDimensionOptions',
    'inquiryTypeOptions',
    'prefilledArea' => '',
    'prefilledSize' => '',
    'prefilledPlot' => '',
])

<div class="rounded-2xl border border-[#001935]/15 bg-white p-5 sm:p-8 shadow-sm">
    <div class="mb-5">
        <span class="inline-flex rounded-full bg-[#EAF7F0] px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-[#034F2F]">
            Free Guided Site Visit
        </span>
        <h3 class="mt-2 font-display text-xl font-bold text-[#001935]">Schedule a Callback or Site Tour</h3>
        <p class="text-xs text-[#52606D] mt-1">
            Share your preferred location and plot size. Our property advisor will arrange your site visit and share layout details.
            @if ($prefilledPlot !== '')
                <span class="block mt-1 font-semibold text-[#C25500]">Selected Plot Reference: {{ $prefilledPlot }}</span>
            @endif
        </p>
    </div>

    <form method="POST" action="{{ route('landing.inquiry') }}" data-validate novalidate>
        @csrf
        <input type="hidden" name="source_page" value="{{ $sourcePage }}">

        <x-ui.form-field
            name="full_name"
            label="Full Name"
            type="text"
            autocomplete="name"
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
                required
            />

            <div class="form-field">
                <label for="field-preferred_area-{{ $sourcePage }}">Preferred Corridor / Location <span class="text-red-700" aria-hidden="true">*</span></label>
                <select id="field-preferred_area-{{ $sourcePage }}" name="preferred_area" class="form-control" required>
                    @foreach ($plotCorridors as $corridor)
                        <option
                            value="{{ $corridor->name }}"
                            @selected(old('preferred_area', $prefilledArea) === $corridor->name)
                        >
                            {{ $corridor->name }}
                        </option>
                    @endforeach
                </select>
                @if ($errors->has('preferred_area'))
                    <span class="text-xs font-medium text-red-700" role="alert">{{ $errors->first('preferred_area') }}</span>
                @endif
            </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-x-4">
            <div class="form-field">
                <label for="field-plot_dimension-{{ $sourcePage }}">Plot Size</label>
                <select id="field-plot_dimension-{{ $sourcePage }}" name="plot_dimension" class="form-control">
                    @foreach ($plotDimensionOptions as $opt)
                        <option value="{{ $opt->value }}" @selected(old('plot_dimension', $prefilledSize) === $opt->value)>{{ $opt->label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="form-field">
                <label for="field-inquiry_type-{{ $sourcePage }}">Inquiry Purpose <span class="text-red-700" aria-hidden="true">*</span></label>
                <select id="field-inquiry_type-{{ $sourcePage }}" name="inquiry_type" class="form-control" required>
                    @foreach ($inquiryTypeOptions as $opt)
                        <option value="{{ $opt->value }}" @selected(old('inquiry_type') === $opt->value)>{{ $opt->label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mb-6 flex items-start gap-3">
            <input id="privacy_accepted-{{ $sourcePage }}" name="privacy_accepted" type="checkbox" value="1" required class="mt-1 h-4 w-4 accent-[#034F2F] rounded border-stone-400">
            <label for="privacy_accepted-{{ $sourcePage }}" class="text-xs text-[#52606D] leading-relaxed">
                I agree to the <a href="{{ route('policy.privacy') }}" class="font-semibold text-[#034F2F] underline">Privacy Policy</a> and consent to a callback regarding available plots.
            </label>
        </div>
        @if ($errors->has('privacy_accepted'))
            <p class="mb-4 text-xs font-medium text-red-700" role="alert">{{ $errors->first('privacy_accepted') }}</p>
        @endif

        <button type="submit" class="w-full rounded-lg bg-[#D95F02] hover:bg-[#C25500] px-6 py-4 text-xs font-display font-bold uppercase tracking-[0.14em] text-white shadow-sm transition cursor-pointer">
            Book Free Site Visit / Request Callback
        </button>
    </form>
</div>
