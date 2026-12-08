@extends('layouts.app')
@section('title', 'Admit to sick bay')

@section('content')
<x-page-header title="Admit to the sick bay" subtitle="Choose a bed and record why the student is being kept for observation." :back="[route('sickbay.index'), 'Bed board']"/>

<form method="POST" action="{{ route('sickbay.store') }}" class="mx-auto grid max-w-5xl gap-6 lg:grid-cols-[1.3fr_1fr]" x-data="{ bed: '{{ old('bed_id', request('bed')) }}' }">
    @csrf <input type="hidden" name="visit_id" value="{{ $visit?->id ?? old('visit_id') }}">
    <div class="space-y-6">
        <x-section title="Student" icon="user-search"><x-patient-picker :prefill="$prefill" :autofocus="! $prefill"/></x-section>
        <x-section title="Reason for admission" icon="notebook-pen">
            <div class="space-y-4">
                <x-field label="Reason / condition" name="reason" type="textarea" :rows="3" :value="$reason" required placeholder="Fever 39.2°C, vomiting; observe and rehydrate"/>
                <x-field label="Observation interval" name="obs_interval_minutes" type="select" :options="['60' => 'Every hour', '120' => 'Every 2 hours', '240' => 'Every 4 hours', '360' => 'Every 6 hours', '480' => 'Every 8 hours']" value="240" required hint="The bed board flags observations that become overdue."/>
            </div>
        </x-section>
    </div>
    <div class="space-y-6">
        <x-section title="Choose a bed" icon="bed-double">
            @if($beds->isEmpty())
                <x-alert tone="warning">All beds are occupied. You can admit without a bed and move the student later.</x-alert>
            @else
                @foreach($beds as $ward => $list)
                    <p class="mb-2 mt-3 text-xs font-semibold uppercase tracking-wide text-slate-400 first:mt-0">{{ $ward }}</p>
                    <div class="grid grid-cols-4 gap-2">
                        @foreach($list as $b)
                            <label class="cursor-pointer"><input type="radio" name="bed_id" value="{{ $b->id }}" x-model="bed" class="peer sr-only">
                                <span class="flex h-12 items-center justify-center rounded-xl border border-slate-200 font-mono text-sm font-bold text-slate-600 transition hover:bg-slate-50 peer-checked:border-brand-500 peer-checked:bg-brand-600 peer-checked:text-white peer-checked:shadow-brand">{{ $b->label }}</span></label>
                        @endforeach
                    </div>
                @endforeach
            @endif
        </x-section>
        <x-btn type="submit" icon="check" class="w-full !py-3">Admit</x-btn>
    </div>
</form>
@endsection
