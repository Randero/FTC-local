@extends('layouts.app')
@section('title', 'Sick bay')

@section('content')
<x-page-header title="Sick bay" subtitle="Beds, who is in them, and which observations are due.">
    <x-btn :href="route('handovers.index')" variant="secondary" icon="repeat-2">Shift handover</x-btn>
    <x-btn :href="route('sickbay.admit')" icon="bed-single">Admit a student</x-btn>
</x-page-header>

<div x-data="livePanel({ url: '{{ route('sickbay.fragment') }}', every: 30000 })">
    <div x-ref="body">@include('sickbay._board')</div>
    <p class="mt-3 text-right text-xs text-slate-400">Refreshes every 30 seconds · last update <span x-text="updated.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })"></span></p>
</div>
@endsection
