@extends('layouts.app')
@section('title', 'Visit queue')

@section('content')
<x-page-header title="Visit queue" subtitle="Emergencies first, then urgent, then routine. Longest wait first within each level.">
    @can('visits.create')<x-btn :href="route('visits.create')" icon="plus">Sign in a student</x-btn>@endcan
</x-page-header>

<div x-data="livePanel({ url: '{{ route('visits.queue.fragment') }}', every: 20000 })">
    <div x-ref="body">@include('visits._queue')</div>
    <p class="mt-3 flex items-center justify-end gap-2 text-xs text-slate-400">
        <span class="relative flex h-2 w-2"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-60"></span><span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span></span>
        Live: refreshes every 20 seconds · last update <span x-text="updated.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' })"></span>
        <button type="button" @click="refresh()" class="font-medium text-brand-600 hover:underline">Refresh now</button>
    </p>
</div>
@endsection
