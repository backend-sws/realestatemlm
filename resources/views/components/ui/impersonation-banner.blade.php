@if (auth()->check() && session()->has('impersonator_id'))
    <div class="bg-amber-950 text-amber-50 border-b border-amber-800 px-4 py-2 text-xs print:hidden" role="status" aria-live="polite">
        <div class="max-w-[88rem] mx-auto flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="inline-flex h-2 w-2 rounded-full bg-amber-400 animate-pulse" aria-hidden="true"></span>
                <span>
                    <strong>Impersonation Mode:</strong> Viewing panel as
                    <strong class="text-white">{{ auth()->user()->name }}</strong>
                    ({{ auth()->user()->role?->label() }})
                    &middot; Signed in by {{ session('impersonator_name', 'Super Admin') }}
                </span>
            </div>

            <form method="POST" action="{{ route('impersonation.stop') }}">
                @csrf
                <button type="submit" class="rounded-lg bg-amber-400 px-3 py-1 text-[11px] font-bold text-amber-950 hover:bg-amber-300 transition cursor-pointer">
                    Exit Impersonation → Return to Super Admin
                </button>
            </form>
        </div>
    </div>
@endif
