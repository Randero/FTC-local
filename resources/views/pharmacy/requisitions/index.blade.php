@extends('layouts.app')
@section('title', 'Requisitions')

@section('content')
<x-page-header title="Purchase requisitions" subtitle="Requests to the bursar for drugs and supplies, with approval status.">
    @can('pharmacy.requisitions')
        <x-btn :href="route('requisitions.create', ['from' => 'low'])" variant="secondary" icon="package-minus">From low stock</x-btn>
        <x-btn :href="route('requisitions.create')" icon="plus">New requisition</x-btn>
    @endcan
</x-page-header>

<div class="mb-4 flex flex-wrap gap-2 text-sm">
    <a href="{{ route('requisitions.index') }}" class="rounded-full px-3.5 py-1.5 font-medium {{ ! request('status') ? 'bg-brand-600 text-white shadow-brand' : 'bg-white text-slate-600 shadow-card' }}">All</a>
    @foreach(\App\Support\Lists::requisitionStatuses() as $k => $l)
        <a href="{{ route('requisitions.index', ['status' => $k]) }}" class="rounded-full px-3.5 py-1.5 font-medium {{ request('status') === $k ? 'bg-brand-600 text-white shadow-brand' : 'bg-white text-slate-600 shadow-card' }}">{{ $l }} @if(($counts[$k] ?? 0) > 0)<span class="ml-1 tabular-nums opacity-80">{{ $counts[$k] }}</span>@endif</a>
    @endforeach
</div>

<x-card :padded="false">
    @if($requisitions->isEmpty())
        <x-empty icon="clipboard-list" title="No requisitions"/>
    @else
        <div class="overflow-x-auto"><table class="tbl">
            <thead><tr><th>Number</th><th>Requested</th><th>By</th><th class="text-right">Items</th><th class="text-right">Estimate</th><th>Needed by</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach($requisitions as $r)
                <tr><td class="font-mono text-xs font-semibold">{{ $r->requisition_no }}</td><td>{{ $r->requested_on->format('d M Y') }}</td><td>{{ $r->requester?->name }}</td><td class="text-right tabular-nums">{{ $r->lines_count }}</td>
                    <td class="text-right tabular-nums">₦{{ number_format($r->estimated_total) }}</td><td>{{ $r->needed_by?->format('d M Y') ?? '–' }}</td>
                    <td><x-badge :tone="\App\Support\Lists::tone($r->status)" dot>{{ \App\Support\Lists::requisitionStatuses()[$r->status] }}</x-badge></td>
                    <td class="text-right"><x-btn :href="route('requisitions.show', $r)" size="xs" variant="soft">Open</x-btn></td></tr>
            @endforeach
            </tbody>
        </table></div>
        {{ $requisitions->links() }}
    @endif
</x-card>
@endsection
