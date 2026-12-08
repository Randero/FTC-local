@extends('layouts.app')
@section('title', $emergency->emergency_no)

@section('content')
<x-page-header :title="'Emergency '.$emergency->emergency_no" :subtitle="\App\Support\Lists::emergencyTypes()[$emergency->event_type].' · '.$emergency->occurred_at->format('d M Y, H:i')" :back="[route('emergencies.index'), 'Emergency records']">
    <x-btn variant="secondary" icon="printer" onclick="window.print()">Print</x-btn>
    @if($emergency->visit_id)<x-btn :href="route('visits.show', $emergency->visit_id)" variant="secondary" icon="stethoscope">Linked visit</x-btn>@endif
</x-page-header>
<div class="grid gap-6 lg:grid-cols-[1.5fr_1fr]">
    <x-section title="What happened" icon="siren">
        <p class="mb-4 text-base font-semibold text-slate-900">{{ $emergency->event }}</p>
        <form method="POST" action="{{ route('emergencies.update', $emergency) }}" class="space-y-4">@csrf @method('PUT')
            <x-field label="Actions taken" name="actions_taken" type="textarea" :rows="4" :value="$emergency->actions_taken"/>
            <div class="grid gap-4 sm:grid-cols-2"><x-field label="Staff present" name="staff_present" type="textarea" :rows="3" :value="$emergency->staff_present"/><x-field label="Outcome" name="outcome" type="textarea" :rows="3" :value="$emergency->outcome"/></div>
            <x-btn type="submit" icon="save" class="no-print">Save changes</x-btn>
        </form>
    </x-section>
    <div class="space-y-6">
        <x-section title="Details" icon="info"><dl class="space-y-2.5 text-sm"><div class="flex justify-between"><dt class="text-slate-500">Location</dt><dd class="font-medium text-slate-800">{{ $emergency->location ?? '–' }}</dd></div><div class="flex justify-between"><dt class="text-slate-500">Recorded by</dt><dd class="font-medium text-slate-800">{{ $emergency->recorder?->name }}</dd></div></dl></x-section>
        @if($patient)<x-section title="Student" icon="user-round"><x-patient-chip :patient="$patient"/>@foreach($patient->guardians->take(2) as $g)<p class="mt-2 text-sm"><b>{{ $g->name }}</b> ({{ $g->relationship }}) <a href="tel:{{ $g->dialNumber() }}" class="link">{{ $g->phone }}</a></p>@endforeach</x-section>@endif
    </div>
</div>
@endsection
