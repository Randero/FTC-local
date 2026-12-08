@extends('layouts.app')
@section('title', 'Record a vaccine dose')

@section('content')
<x-page-header title="Record a vaccine dose" subtitle="Given at the clinic or copied from an immunisation card brought from home." :back="[route('immunisations.index'), 'Immunisations']"/>

<form method="POST" action="{{ route('immunisations.store') }}" enctype="multipart/form-data" class="mx-auto grid max-w-5xl gap-6 lg:grid-cols-[1.2fr_1fr]"
      x-data="{ vaccines: @js($vaccines->mapWithKeys(fn ($v) => [$v->id => ['doses' => $v->doses_required, 'interval' => $v->interval_days]])), vaccine: '{{ old('vaccine_id') }}', dose: {{ (int) old('dose_number', 1) }}, given: '{{ old('given_on', today()->toDateString()) }}', source: '{{ old('source', 'clinic') }}',
        get next() { const v = this.vaccines[this.vaccine]; if (!v || !v.interval || this.dose >= v.doses) return ''; const d = new Date(this.given); d.setDate(d.getDate() + v.interval); return isNaN(d) ? '' : d.toISOString().slice(0, 10); } }">
    @csrf <input type="hidden" name="campaign_id" value="{{ $campaign ?? old('campaign_id') }}">
    <div class="space-y-6">
        <x-section title="Student" icon="user-search"><x-patient-picker :prefill="$prefill" :autofocus="! $prefill"/></x-section>
        <x-section title="Dose" icon="syringe">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field label="Vaccine" name="vaccine_id" type="select" :options="$vaccines->pluck('name', 'id')->all()" x-model="vaccine" optionsPlaceholder="Choose…" required/>
                <x-field label="Dose number" name="dose_number" type="number" min="1" max="10" x-model="dose" required/>
                <x-field label="Date given" name="given_on" type="date" :max="today()->toDateString()" x-model="given" required/>
                <x-field label="Batch number" name="batch_no"/>
                <x-field label="Site" name="site" type="select" :options="['Left arm' => 'Left arm', 'Right arm' => 'Right arm', 'Left thigh' => 'Left thigh', 'Right thigh' => 'Right thigh', 'Oral' => 'Oral']" optionsPlaceholder="–"/>
                <x-field label="Given by" name="given_by_name" :value="auth()->user()->name"/>
            </div>
        </x-section>
    </div>
    <div class="space-y-6">
        <x-section title="Source and follow-up" icon="calendar-clock">
            <div class="space-y-4">
                <x-field label="Where was it given?" name="source" type="select" :options="\App\Support\Lists::immunisationSources()" x-model="source" required/>
                <div><label class="mb-1.5 block text-sm font-medium text-slate-700">Next dose due</label><input type="date" name="next_due_on" :value="next" class="input"><p class="mt-1 text-xs text-slate-500">Filled in from the vaccine's schedule. You can change it.</p></div>
                <x-field label="Notes" name="notes" type="textarea" :rows="2"/>
                <div x-show="source === 'home_card'" x-cloak><x-field label="Photo or scan of the card" name="card" type="file" accept=".pdf,image/*"/></div>
            </div>
        </x-section>
        <x-btn type="submit" icon="check" class="w-full !py-3">Save dose</x-btn>
    </div>
</form>
@endsection
