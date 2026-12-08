@extends('layouts.app')
@section('title', 'New incident report')

@section('content')
<x-page-header title="New incident report" subtitle="Record what happened while it is fresh. This report can be printed for the school file." :back="[route('incidents.index'), 'All incidents']"/>

<form method="POST" action="{{ route('incidents.store') }}" class="mx-auto grid max-w-5xl gap-6 lg:grid-cols-[1.3fr_1fr]">
    @csrf <input type="hidden" name="visit_id" value="{{ $visit?->id ?? old('visit_id') }}">
    <div class="space-y-6">
        <x-section title="Who was hurt?" icon="user-search">
            <x-patient-picker :prefill="$prefill" :required="false" :autofocus="! $prefill" :all="true" hint="Leave empty if the incident did not involve one named student."/>
        </x-section>
        <x-section title="What happened" icon="notebook-pen">
            <div class="space-y-4">
                <x-field label="Description" name="description" type="textarea" :rows="4" required placeholder="What happened, in order"/>
                <x-field label="Witnesses" name="witnesses" type="textarea" :rows="2" placeholder="Names of students or staff who saw it"/>
                <x-field label="Action taken" name="action_taken" type="textarea" :rows="3" placeholder="First aid given, who was informed…"/>
            </div>
        </x-section>
    </div>
    <div class="space-y-6">
        <x-section title="Details" icon="map-pin">
            <div class="space-y-4">
                <x-field label="When" name="occurred_at" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" :max="now()->format('Y-m-d\TH:i')" required/>
                <x-field label="Type" name="type" type="select" :options="\App\Support\Lists::incidentTypes()" value="sports_injury" required/>
                <x-field label="Location" name="location" required placeholder="Sports field, classroom, dormitory…"/>
                <x-field label="Activity" name="activity" placeholder="Football, PE, break time…"/>
                <x-field label="Severity" name="severity" type="select" :options="\App\Support\Lists::severities()" value="minor" required/>
            </div>
        </x-section>
        <x-btn type="submit" icon="save" class="w-full !py-3">Save incident report</x-btn>
    </div>
</form>
@endsection
