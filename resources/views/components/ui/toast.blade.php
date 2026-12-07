@props([
    'id' => 'flash-toast-' . uniqid(),
    'type' => 'info',
    'message' => '',
])

@php
    $config = match ($type) {
        'success' => [
            'variant' => 'toast-success',
            'title' => 'Success',
            'iconBg' => 'bg-emerald-500 text-white shadow-emerald-200',
            'titleColor' => 'text-emerald-900',
            'icon' => 'check',
        ],
        'error' => [
            'variant' => 'toast-error',
            'title' => 'Action Blocked',
            'iconBg' => 'bg-rose-500 text-white shadow-rose-200',
            'titleColor' => 'text-rose-900',
            'icon' => 'error',
        ],
        'warning' => [
            'variant' => 'toast-warning',
            'title' => 'Attention',
            'iconBg' => 'bg-amber-500 text-white shadow-amber-200',
            'titleColor' => 'text-amber-900',
            'icon' => 'warning',
        ],
        default => [
            'variant' => 'toast-info',
            'title' => 'Notice',
            'iconBg' => 'bg-sky-500 text-white shadow-sky-200',
            'titleColor' => 'text-sky-900',
            'icon' => 'info',
        ],
    };
@endphp

<div
    id="{{ $id }}"
    popover="manual"
    data-toast-type="{{ $type }}"
    data-toast-message="{{ $message }}"
    class="toast-item {{ $config['variant'] }}"
>
    <div class="flex items-start gap-3 min-w-0 flex-1">
        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl shadow-sm {{ $config['iconBg'] }}" aria-hidden="true">
            @if ($config['icon'] === 'check')
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 6 9 17l-5-5" />
                </svg>
            @elseif ($config['icon'] === 'error')
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10" /><path d="m15 9-6 6" /><path d="m9 9 6 6" />
                </svg>
            @elseif ($config['icon'] === 'warning')
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" /><path d="M12 9v4" /><path d="M12 17h.01" />
                </svg>
            @else
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10" /><path d="M12 16v-4" /><path d="M12 8h.01" />
                </svg>
            @endif
        </span>

        <div class="min-w-0 flex-1 pt-0.5">
            <div class="text-[11px] font-display font-bold uppercase tracking-wider {{ $config['titleColor'] }}">{{ $config['title'] }}</div>
            <p class="mt-0.5 text-[13px] font-medium leading-snug text-slate-800 break-words">{{ $message }}</p>
        </div>
    </div>

    <button
        type="button"
        popovertarget="{{ $id }}"
        popovertargetaction="hide"
        class="shrink-0 inline-flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-200/60 hover:text-slate-800 transition cursor-pointer"
        aria-label="Close notification"
    >
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
            <path d="M18 6 6 18" /><path d="m6 6 12 12" />
        </svg>
    </button>
</div>
