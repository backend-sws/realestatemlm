<div class="rounded-xl border {{ $node['depth'] === 0 ? 'border-emerald-300 bg-emerald-50/40' : 'border-slate-200 bg-slate-50/70' }} p-4">
    <details @if ($node['depth'] < 2) open @endif>
        <summary class="cursor-pointer list-none flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <span class="rounded-lg {{ $node['depth'] === 0 ? 'bg-emerald-900 text-white' : 'bg-slate-800 text-white' }} px-2.5 py-1 font-mono text-xs font-bold">
                    {{ $node['associate_code'] }}
                </span>
                <div>
                    <div class="font-bold text-sm text-slate-900">
                        {{ $node['name'] }}
                        @if ($node['depth'] === 0)
                            <span class="ml-1 text-[11px] font-semibold text-emerald-800">(You — Root)</span>
                        @endif
                    </div>
                    <div class="text-xs text-slate-500">
                        {{ $node['depth'] === 0 ? 'Your Team Root' : 'Level ' . $node['depth'] }} &middot; Joined: {{ $node['joined_at'] }}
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
                <span class="rounded-full bg-white border border-slate-200 px-2.5 py-0.5 font-semibold text-slate-800">
                    Self: ₹{{ number_format((float) $node['self_business']) }}
                </span>
                <span class="rounded-full bg-white border border-slate-200 px-2.5 py-0.5 font-semibold text-slate-800">
                    Group: ₹{{ number_format((float) $node['group_business']) }}
                </span>
                <span class="rounded-full px-2.5 py-0.5 font-semibold {{ strtoupper((string) $node['kyc_status']) === 'VERIFIED' ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-900' }}">
                    {{ $node['kyc_status'] }}
                </span>
            </div>
        </summary>

        @if (! empty($node['children']))
            <div class="mt-4 pl-4 sm:pl-6 border-l-2 border-emerald-200 space-y-3">
                @foreach ($node['children'] as $childNode)
                    @include('associate.partials.tree-node', ['node' => $childNode])
                @endforeach
            </div>
        @endif
    </details>
</div>
