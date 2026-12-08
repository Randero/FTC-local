@extends('layouts.app')
@section('title', 'Injuries and incidents')

@section('content')
<x-page-header title="Injuries and incidents" subtitle="Sports injuries, fights, falls and burns with location, witnesses and action taken.">
    <x-btn :href="route('incidents.create')" icon="plus">New incident report</x-btn>
</x-page-header>

<x-card :padded="false">
    <form method="GET" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-4">
        <x-field label="Type" name="type" type="select" :options="\App\Support\Lists::incidentTypes()" :value="request('type')" optionsPlaceholder="Any type"/>
        <x-field label="Severity" name="severity" type="select" :options="\App\Support\Lists::severities()" :value="request('severity')" optionsPlaceholder="Any severity"/>
        <x-field label="Location" name="location" :value="request('location')" placeholder="Sports field, dormitory…"/>
        <div class="flex items-end gap-2"><x-btn type="submit" icon="filter" class="flex-1">Filter</x-btn><x-btn :href="route('incidents.index')" variant="secondary">Clear</x-btn></div>
    </form>
    @if($incidents->isEmpty())
        <x-empty icon="triangle-alert" title="No incidents recorded"/>
    @else
        <div class="overflow-x-auto"><table class="tbl">
            <thead><tr><th>Report</th><th>When</th><th>Student</th><th>Type</th><th>Location</th><th>Severity</th><th></th></tr></thead>
            <tbody>
            @foreach($incidents as $i)
                <tr>
                    <td class="font-mono text-xs">{{ $i->incident_no }}</td>
                    <td class="whitespace-nowrap">{{ $i->occurred_at->format('d M Y, H:i') }}</td>
                    <td>@if($i->patient)<x-patient-chip :patient="$i->patient"/>@else<span class="text-slate-400">Not specified</span>@endif</td>
                    <td>{{ \App\Support\Lists::incidentTypes()[$i->type] }}</td>
                    <td>{{ $i->location }}@if($i->activity)<span class="block text-xs text-slate-500">{{ $i->activity }}</span>@endif</td>
                    <td><x-badge :tone="\App\Support\Lists::tone($i->severity)" dot>{{ ucfirst($i->severity) }}</x-badge></td>
                    <td class="text-right"><x-btn :href="route('incidents.show', $i)" size="xs" variant="soft">Open</x-btn></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        {{ $incidents->links() }}
    @endif
</x-card>
@endsection
