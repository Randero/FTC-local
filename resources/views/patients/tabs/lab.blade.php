<x-section title="Laboratory results" icon="flask-conical" subtitle="Every test ordered for this student, newest first">
    @can('lab.request')<x-slot:actions><x-btn :href="route('lab.create', ['patient' => $patient->id])" size="sm" icon="plus">Order tests</x-btn></x-slot:actions> @endcan
    @if($labRequests->isEmpty())
        <x-empty icon="flask-conical" title="No laboratory tests yet">Tests ordered from a clinic visit or from the Laboratory menu appear here with their results.</x-empty>
    @else
        <div class="space-y-4">
            @foreach($labRequests as $lr)
                <div class="rounded-xl border border-slate-200">
                    <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 bg-slate-50/70 px-4 py-2.5">
                        <a href="{{ route('lab.show', $lr) }}" class="font-mono text-xs font-semibold text-brand-600 hover:underline">{{ $lr->request_no }}</a>
                        <span class="text-xs text-slate-500">{{ $lr->requested_at->format('d M Y, H:i') }}</span>
                        <x-badge :tone="$lr->status === 'completed' ? 'green' : ($lr->status === 'cancelled' ? 'slate' : 'amber')" dot>{{ ['requested' => 'Waiting for sample', 'collected' => 'Sample collected', 'completed' => 'Completed', 'cancelled' => 'Cancelled'][$lr->status] }}</x-badge>
                        @if($lr->items->contains(fn ($i) => $i->resulted_at))<a href="{{ route('lab.print', $lr) }}" target="_blank" class="ml-auto inline-flex items-center gap-1 text-xs font-semibold text-slate-500 hover:text-brand-600"><x-icon name="printer" class="h-3.5 w-3.5"/> Print</a>@endif
                    </div>
                    <table class="tbl tbl-compact">
                        <tbody>
                        @foreach($lr->items as $i)
                            <tr>
                                <td class="font-medium text-slate-800">{{ $i->test->name }}</td>
                                <td class="tabular-nums">@if($i->resulted_at)<b>{{ $i->result_value }}</b> <span class="text-xs text-slate-500">{{ $i->test->unit }}</span>@else<span class="text-slate-400">pending</span>@endif</td>
                                <td class="text-xs text-slate-500">{{ $i->test->referenceLabel() }}</td>
                                <td class="text-right">@if($i->flag)<x-badge :tone="$i->isAbnormal() ? 'red' : 'green'" dot>{{ ucfirst($i->flag) }}</x-badge>@endif</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>
    @endif
</x-section>
