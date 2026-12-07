@props([
    'id' => 'flash-toast-' . uniqid(),
    'type' => 'info',
    'message' => '',
])

@php
    $accent = match ($type) {
        'success' => 'border-l-4 border-l-emerald-600',
        'error' => 'border-l-4 border-l-red-600',
        'warning' => 'border-l-4 border-l-amber-600',
        default => 'border-l-4 border-l-slate-600',
    };
@endphp

<div
    id="{{ $id }}"
    popover="manual"
    data-toast-message="{{ $message }}"
    class="toast-item {{ $accent }}"
>
    <p class="text-sm font-medium text-slate-900">{{ $message }}</p>
    <button
        type="button"
        popovertarget="{{ $id }}"
        popovertargetaction="hide"
        class="shrink-0 rounded px-2 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-100"
        aria-label="Close notification"
    >
        Dismiss
    </button>
</div>
