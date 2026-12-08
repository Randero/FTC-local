@extends('layouts.app')
@section('title', 'Dispensing queue')

@section('content')
<x-page-header title="Dispensing queue" subtitle="Prescriptions waiting at the pharmacy, oldest first. Dispensing deducts from the earliest-expiry batch."/>

<div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
    @foreach(['open' => ['Waiting', ($counts['pending'] ?? 0) + ($counts['partial'] ?? 0)], 'dispensed' => ['Dispensed', $counts['dispensed'] ?? 0], 'cancelled' => ['Cancelled', $counts['cancelled'] ?? 0]] as $k => [$l, $n])
        <a href="{{ route('prescriptions.index', ['status' => $k]) }}" class="rounded-full px-3.5 py-1.5 font-medium transition {{ $status === $k ? 'bg-brand-600 text-white shadow-brand' : 'bg-white text-slate-600 shadow-card hover:text-slate-900' }}">{{ $l }} <span class="ml-1 tabular-nums opacity-80">{{ $n }}</span></a>
    @endforeach
    <form method="GET" class="ml-auto"><input type="hidden" name="status" value="{{ $status }}"><div class="relative"><x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"/><input name="q" value="{{ request('q') }}" placeholder="Student or Rx number" class="input !w-56 !py-2 !pl-9"></div></form>
</div>

@if($prescriptions->isEmpty())
    <x-card><x-empty icon="pill" title="{{ $status === 'open' ? 'No prescriptions are waiting' : 'Nothing here' }}">{{ $status === 'open' ? 'New prescriptions from the clinic appear here at once.' : '' }}</x-empty></x-card>
@else
    <div class="grid gap-4 lg:grid-cols-2">
        @foreach($prescriptions as $rx)
            @php($danger = $rx->items->contains(fn ($i) => collect($i->warnings ?? [])->contains('level', 'danger')))
            <a href="{{ route('prescriptions.show', $rx) }}" class="group block rounded-[var(--radius-card)] bg-white p-5 shadow-card transition hover:-translate-y-0.5 hover:shadow-pop">
                <div class="mb-3 flex items-start gap-3">
                    <x-patient-chip :patient="$rx->patient" :link="false" class="flex-1"/>
                    <div class="text-right"><x-badge :tone="\App\Support\Lists::tone($rx->status)" dot>{{ ucfirst($rx->status) }}</x-badge><p class="mt-1 font-mono text-[0.7rem] text-slate-400">{{ $rx->rx_no }}</p></div>
                </div>
                <ul class="space-y-1.5 rounded-xl bg-slate-50/70 p-3 text-sm">
                    @foreach($rx->items as $pi)
                        <li class="flex items-center justify-between gap-3"><span class="min-w-0 truncate text-slate-700"><b>{{ $pi->item->display_name }}</b> <span class="text-xs text-slate-500">{{ $pi->frequency }} × {{ $pi->duration_days }}d</span></span><span class="shrink-0 text-xs tabular-nums text-slate-500">{{ rtrim(rtrim(number_format($pi->quantity_dispensed, 2), '0'), '.') }}/{{ rtrim(rtrim(number_format($pi->quantity, 2), '0'), '.') }}</span></li>
                    @endforeach
                </ul>
                <div class="mt-3 flex items-center justify-between text-xs text-slate-500">
                    <span>{{ $rx->prescriber->name }} · {{ $rx->created_at->diffForHumans() }}</span>
                    @if($danger)<x-badge tone="red"><x-icon name="triangle-alert" class="h-3 w-3"/> Override recorded</x-badge>@endif
                </div>
            </a>
        @endforeach
    </div>
    <div class="mt-4">{{ $prescriptions->links() }}</div>
@endif
@endsection
