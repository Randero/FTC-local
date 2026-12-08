@extends('layouts.app')
@section('title', 'Laboratory')

@section('content')
<x-page-header title="Laboratory" subtitle="Test requests waiting for a sample or a result, urgent ones first. Open a request to enter results.">
    @can('lab.request')<x-btn :href="route('lab.create')" icon="plus">New request</x-btn>@endcan
</x-page-header>

<div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
    @foreach(['open' => ['Waiting', $counts['open']], 'completed' => ['Completed', $counts['completed']], 'cancelled' => ['Cancelled', $counts['cancelled']]] as $k => [$l, $n])
        <a href="{{ route('lab.index', ['status' => $k]) }}" class="rounded-full px-3.5 py-1.5 font-medium transition {{ $status === $k ? 'bg-brand-600 text-white shadow-brand' : 'bg-white text-slate-600 shadow-card hover:text-slate-900' }}">{{ $l }} <span class="ml-1 text-xs opacity-80">{{ $n }}</span></a>
    @endforeach
    <form method="GET" class="ml-auto"><input type="hidden" name="status" value="{{ $status }}"><div class="relative"><x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"/><input name="q" value="{{ request('q') }}" placeholder="Student or request no." class="input !py-2 !pl-9 sm:w-64"></div></form>
</div>

@if($requests->isEmpty())
    <x-card><x-empty icon="flask-conical" title="{{ $status === 'open' ? 'No laboratory requests are waiting' : 'Nothing here' }}">{{ $status === 'open' ? 'New requests from the clinic appear here as soon as they are made.' : '' }}</x-empty></x-card>
@else
    <div class="grid gap-4 lg:grid-cols-2">
        @foreach($requests as $r)
            <a href="{{ route('lab.show', $r) }}" class="group block rounded-[var(--radius-card)] bg-white p-5 shadow-card transition hover:-translate-y-0.5 hover:shadow-pop {{ $r->priority === 'urgent' && $r->isOpen() ? 'ring-2 ring-amber-400' : '' }}">
                <div class="mb-3 flex items-start gap-3">
                    <x-patient-chip :patient="$r->patient" :link="false" class="flex-1"/>
                    <div class="text-right">
                        <x-badge :tone="$r->status === 'completed' ? 'green' : ($r->status === 'cancelled' ? 'slate' : ($r->status === 'collected' ? 'blue' : 'amber'))" dot>{{ ['requested' => 'Waiting for sample', 'collected' => 'Sample collected', 'completed' => 'Completed', 'cancelled' => 'Cancelled'][$r->status] }}</x-badge>
                        <p class="mt-1 font-mono text-[0.7rem] text-slate-400">{{ $r->request_no }}</p>
                    </div>
                </div>
                <ul class="space-y-1.5 rounded-xl bg-slate-50/70 p-3 text-sm">
                    @foreach($r->items as $i)
                        <li class="flex items-center justify-between gap-3">
                            <span class="min-w-0 truncate text-slate-700">{{ $i->test->name }}</span>
                            @if($i->resulted_at)<x-badge :tone="$i->isAbnormal() ? 'red' : 'green'">{{ $i->result_value }}{{ $i->test->unit ? ' '.$i->test->unit : '' }}</x-badge>@else<span class="text-xs text-slate-400">no result yet</span>@endif
                        </li>
                    @endforeach
                </ul>
                <div class="mt-3 flex items-center justify-between text-xs text-slate-500">
                    <span>{{ $r->requester->name }} · {{ $r->requested_at->diffForHumans() }}</span>
                    @if($r->priority === 'urgent')<x-badge tone="amber"><x-icon name="zap" class="h-3 w-3"/> Urgent</x-badge>@endif
                </div>
            </a>
        @endforeach
    </div>
    <div class="mt-4">{{ $requests->links() }}</div>
@endif
@endsection
