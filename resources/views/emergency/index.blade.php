@extends('layouts.app')
@section('title', 'Emergency records')

@section('content')
<x-page-header title="Emergency records" subtitle="Every emergency: time, event, actions taken and staff present.">
    <x-btn :href="route('protocols.index')" variant="secondary" icon="siren">Protocols</x-btn>
    <x-btn :href="route('emergencies.create')" variant="danger" icon="plus">Record an emergency</x-btn>
</x-page-header>
<x-card :padded="false">
    <form method="GET" class="flex flex-wrap items-end gap-3 border-b border-slate-100 p-4"><div class="w-60"><x-field label="Type" name="type" type="select" :options="\App\Support\Lists::emergencyTypes()" :value="request('type')" optionsPlaceholder="All emergencies"/></div><x-btn type="submit" icon="filter">Filter</x-btn></form>
    @if($emergencies->isEmpty())<x-empty icon="siren" title="No emergencies recorded"/>@else
    <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>Record</th><th>When</th><th>Event</th><th>Student</th><th>Location</th><th>Recorded by</th><th></th></tr></thead>
        <tbody>
        @foreach($emergencies as $e)
            <tr><td class="font-mono text-xs font-semibold">{{ $e->emergency_no }}</td><td class="whitespace-nowrap">{{ $e->occurred_at->format('d M Y, H:i') }}</td><td><x-badge tone="red">{{ \App\Support\Lists::emergencyTypes()[$e->event_type] }}</x-badge><span class="block text-sm text-slate-600">{{ $e->event }}</span></td>
                <td>@if($e->patient)<x-patient-chip :patient="$e->patient"/>@else<span class="text-slate-400">Not specified</span>@endif</td><td>{{ $e->location ?? '–' }}</td><td class="text-slate-600">{{ $e->recorder?->name }}</td><td class="text-right"><x-btn :href="route('emergencies.show', $e)" size="xs" variant="soft">Open</x-btn></td></tr>
        @endforeach
        </tbody>
    </table></div>
    {{ $emergencies->links() }}@endif
</x-card>
@endsection
