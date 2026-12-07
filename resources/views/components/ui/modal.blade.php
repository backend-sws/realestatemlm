@props([
    'id',
    'title',
    'closedby' => 'closerequest',
])

<dialog id="{{ $id }}" class="ui-modal" aria-labelledby="{{ $id }}-title" closedby="{{ $closedby }}">
    <div class="p-6">
        <div class="flex items-start justify-between gap-4 border-b border-slate-200 pb-3 mb-4">
            <h1 id="{{ $id }}-title" class="text-lg font-bold text-slate-900">{{ $title }}</h1>
            <form method="dialog">
                <button
                    type="submit"
                    value="cancel"
                    class="rounded-md px-2.5 py-1 text-sm font-medium text-slate-600 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-emerald-700"
                    aria-label="Close dialog"
                >
                    Close
                </button>
            </form>
        </div>

        <div>
            {{ $slot }}
        </div>
    </div>
</dialog>
