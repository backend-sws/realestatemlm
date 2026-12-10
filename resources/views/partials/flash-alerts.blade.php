@php
    $flashSuccess = session('status') ?? session('success');
    $flashError = session('error');
@endphp

@if ($flashSuccess)
    <div role="status" class="mb-4 flex items-start justify-between gap-3 rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-xs sm:text-sm text-emerald-950 shadow-2xs">
        <div class="flex items-start gap-2.5">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="shrink-0 text-emerald-600 mt-0.5" aria-hidden="true">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" /><polyline points="22 4 12 14.01 9 11.01" />
            </svg>
            <div class="font-medium">{{ $flashSuccess }}</div>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-950 font-bold px-1 leading-none cursor-pointer" aria-label="Dismiss">&times;</button>
    </div>
@endif

@if ($flashError)
    <div role="alert" class="mb-4 flex items-start justify-between gap-3 rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-xs sm:text-sm text-rose-950 shadow-2xs">
        <div class="flex items-start gap-2.5">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="shrink-0 text-rose-600 mt-0.5" aria-hidden="true">
                <circle cx="12" cy="12" r="10" /><line x1="12" y1="8" x2="12" y2="12" /><line x1="12" y1="16" x2="12.01" y2="16" />
            </svg>
            <div class="font-medium">{{ $flashError }}</div>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-rose-700 hover:text-rose-950 font-bold px-1 leading-none cursor-pointer" aria-label="Dismiss">&times;</button>
    </div>
@endif

@if ($errors->any())
    <div role="alert" class="mb-4 flex items-start justify-between gap-3 rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-xs sm:text-sm text-rose-950 shadow-2xs">
        <div class="flex items-start gap-2.5">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="shrink-0 text-rose-600 mt-0.5" aria-hidden="true">
                <circle cx="12" cy="12" r="10" /><line x1="12" y1="8" x2="12" y2="12" /><line x1="12" y1="16" x2="12.01" y2="16" />
            </svg>
            <div>
                <div class="font-bold">Please fix the following error(s):</div>
                <ul class="mt-1 list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-rose-700 hover:text-rose-950 font-bold px-1 leading-none cursor-pointer" aria-label="Dismiss">&times;</button>
    </div>
@endif
