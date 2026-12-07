@php
    /** @var \App\Models\Associate $associate */
    $associate = $node['associate'];
@endphp

<div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
    <details @if ($node['depth'] < 2) open @endif>
        <summary class="cursor-pointer list-none flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <span class="rounded-lg bg-emerald-900 px-2.5 py-1 font-mono text-xs font-bold text-white">
                    {{ $associate->associate_code }}
                </span>
                <div>
                    <div class="font-bold text-sm text-slate-900">{{ $associate->user?->name }}</div>
                    <div class="text-xs text-slate-500">
                        Sponsor: {{ $associate->sponsor?->associate_code ?? 'Root' }} • Joined: {{ $associate->created_at?->format('d M Y') }}
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="rounded-full bg-white border border-slate-200 px-2.5 py-0.5 font-semibold text-slate-700">
                    Direct: {{ $node['direct_count'] }}
                </span>
                <span class="rounded-full bg-white border border-slate-200 px-2.5 py-0.5 font-semibold text-slate-700">
                    Total Team: {{ $node['total_team_count'] }}
                </span>
                <span class="rounded-full px-2.5 py-0.5 font-semibold {{ $associate->kyc_status->value === 'VERIFIED' ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-900' }}">
                    {{ $associate->kyc_status->label() }}
                </span>
                <a href="{{ route('admin.associates.show', $associate) }}" class="font-bold text-emerald-900 hover:underline ml-1">
                    Profile →
                </a>
            </div>
        </summary>

        @if (! empty($node['children']))
            <div class="mt-4 pl-4 sm:pl-6 border-l-2 border-emerald-200 space-y-3">
                @foreach ($node['children'] as $childNode)
                    @include('admin.genealogy.partials.tree-node', ['node' => $childNode])
                @endforeach
            </div>
        @endif
    </details>
</div>
