@extends('layouts.app')
@section('title', 'New laboratory request')

@section('content')
<x-page-header title="New laboratory request" subtitle="Choose the student and tick the tests to be done." :back="[$visit ? route('visits.show', $visit) : route('lab.index'), $visit ? 'Back to the visit' : 'Laboratory']"/>

@if($tests->isEmpty())
    <x-alert tone="warning" title="The test list is empty">Ask the administrator to add tests in Administration, then Master lists, then Laboratory tests.</x-alert>
@else
<form method="POST" action="{{ route('lab.store') }}" class="grid gap-6 xl:grid-cols-[1fr_22rem]" x-data="{ picked: [] }">
    @csrf
    @if($visit)<input type="hidden" name="visit_id" value="{{ $visit->id }}">@endif
    <div class="min-w-0 space-y-6">
        <x-section title="Student" icon="user-round">
            @if($patient)
                <input type="hidden" name="patient_id" value="{{ $patient->id }}">
                <x-patient-chip :patient="$patient" :link="false"/>
                @if($visit)<p class="mt-2 text-xs text-slate-500">For visit {{ $visit->visit_no }} on {{ $visit->arrived_at->format('d M Y, H:i') }}</p>@endif
            @else
                <x-patient-picker name="patient_id" label="Find the student"/>
            @endif
            @error('patient_id')<p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
        </x-section>

        <x-section title="Tests" icon="flask-conical">
            @error('tests')<p class="mb-3 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
            <div class="space-y-5">
                @foreach($tests as $category => $group)
                    <div>
                        <h4 class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-400">{{ $category }}</h4>
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach($group as $t)
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 transition hover:bg-slate-50 has-[:checked]:border-brand-300 has-[:checked]:bg-brand-50">
                                    <input type="checkbox" name="tests[]" value="{{ $t->id }}" x-model="picked" @checked(in_array($t->id, old('tests', []))) class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-200">
                                    <span class="min-w-0 text-sm"><span class="font-medium text-slate-800">{{ $t->name }}</span>@if($t->specimen)<span class="block text-xs text-slate-500">{{ $t->specimen }}</span>@endif</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </x-section>
    </div>

    <div class="space-y-6">
        <x-section title="Details" icon="clipboard-list">
            <div class="space-y-4">
                <x-field label="Priority" name="priority" type="select" :options="['routine' => 'Routine', 'urgent' => 'Urgent']" :value="old('priority', 'routine')" required/>
                <x-field label="Clinical notes for the laboratory" name="clinical_notes" type="textarea" :rows="4" placeholder="Fever for 3 days, suspected malaria"/>
            </div>
        </x-section>
        <x-btn type="submit" icon="send" class="w-full !py-3" x-bind:disabled="picked.length === 0">Send request (<span x-text="picked.length"></span> test<span x-show="picked.length !== 1">s</span>)</x-btn>
    </div>
</form>
@endif
@endsection
