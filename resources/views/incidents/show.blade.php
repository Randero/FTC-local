@extends('layouts.app')
@section('title', 'Incident '.$incident->incident_no)

@section('content')
<x-page-header :title="'Incident '.$incident->incident_no" :subtitle="\App\Support\Lists::incidentTypes()[$incident->type].' · '.$incident->occurred_at->format('d M Y, H:i')" :back="[route('incidents.index'), 'All incidents']">
    <x-btn :href="route('incidents.print', $incident)" variant="secondary" icon="printer">Print</x-btn>
    @if($incident->visit_id)<x-btn :href="route('visits.show', $incident->visit_id)" variant="secondary" icon="stethoscope">Linked visit</x-btn>@endif
</x-page-header>

<div class="grid gap-6 lg:grid-cols-[1.4fr_1fr]">
    <x-section title="Account of the incident" icon="notebook-pen">
        <dl class="space-y-5 text-sm">
            <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Description</dt><dd class="mt-1 whitespace-pre-line text-slate-800">{{ $incident->description }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Witnesses</dt><dd class="mt-1 whitespace-pre-line text-slate-800">{{ $incident->witnesses ?: 'None recorded' }}</dd></div>
            <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Action taken</dt><dd class="mt-1 whitespace-pre-line text-slate-800">{{ $incident->action_taken ?: 'None recorded' }}</dd></div>
        </dl>
    </x-section>
    <div class="space-y-6">
        <x-section title="Details" icon="map-pin">
            <dl class="space-y-2.5 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Severity</dt><dd><x-badge :tone="\App\Support\Lists::tone($incident->severity)" dot>{{ ucfirst($incident->severity) }}</x-badge></dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Location</dt><dd class="font-medium text-slate-800">{{ $incident->location }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Activity</dt><dd class="font-medium text-slate-800">{{ $incident->activity ?? '–' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Reported by</dt><dd class="font-medium text-slate-800">{{ $incident->reporter?->name }}</dd></div>
            </dl>
        </x-section>
        @if($incident->patient)
            <x-section title="Student" icon="user-round"><x-patient-chip :patient="$incident->patient"/></x-section>
        @endif
    </div>
</div>
@endsection
