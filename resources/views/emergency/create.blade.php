@extends('layouts.app')
@section('title', 'Record an emergency')

@section('content')
<x-page-header title="Record an emergency" subtitle="Pick the student to see allergies, conditions and contacts at once." :back="[route('emergencies.index'), 'Emergency records']"/>

<form method="POST" action="{{ route('emergencies.store') }}" class="grid gap-6 xl:grid-cols-[1.3fr_1fr]"
      x-data="{ card: null, type: '{{ old('event_type', request('type', 'other')) }}',
        async load(p) { this.card = null; if (!p) return; const r = await fetch('{{ url('emergency/records/patient') }}/' + p.id, { headers: { Accept: 'application/json' }, credentials: 'same-origin' }); if (r.ok) this.card = await r.json(); } }"
      @patient-picked.window="load($event.detail)" x-init="@if($prefill) load({ id: {{ $prefill['id'] }} }) @endif">
    @csrf <input type="hidden" name="visit_id" value="{{ $visit ?? old('visit_id') }}">
    <div class="space-y-6">
        <x-section title="Who is involved?" icon="user-search"><x-patient-picker :prefill="$prefill" :required="false" :autofocus="! $prefill" :all="true" hint="Leave empty if the person is not yet known."/></x-section>
        <x-section title="What happened" icon="siren">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field label="Type of emergency" name="event_type" type="select" :options="\App\Support\Lists::emergencyTypes()" x-model="type" required/>
                <x-field label="When" name="occurred_at" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" :max="now()->format('Y-m-d\TH:i')" required/>
                <x-field class="sm:col-span-2" label="Event" name="event" required placeholder="Short description, e.g. Asthma attack during football"/>
                <x-field class="sm:col-span-2" label="Location" name="location" placeholder="Sports field, dormitory…"/>
                <x-field class="sm:col-span-2" label="Actions taken" name="actions_taken" type="textarea" :rows="4" placeholder="What was done, in order, with times"/>
                <x-field label="Staff present" name="staff_present" type="textarea" :rows="2"/>
                <x-field label="Outcome" name="outcome" type="textarea" :rows="2" placeholder="Recovered, sent to hospital, …"/>
            </div>
        </x-section>
        <div class="flex justify-end gap-3"><x-btn :href="route('emergencies.index')" variant="secondary">Cancel</x-btn><x-btn type="submit" icon="save">Save record</x-btn></div>
    </div>

    <aside class="space-y-6 xl:sticky xl:top-24 xl:self-start">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card" x-show="card" x-cloak>
            <p class="mb-3 text-xs font-bold uppercase tracking-widest text-red-600">Emergency information</p>
            <p class="font-display text-lg font-bold text-slate-900" x-text="card && card.name"></p>
            <p class="text-sm text-slate-500" x-text="card && [card.class, card.age, card.gender, card.blood_group && ('Blood ' + card.blood_group), card.genotype && ('Genotype ' + card.genotype), card.weight && (card.weight + ' kg')].filter(Boolean).join(' · ')"></p>
            <p class="mb-1 mt-4 text-xs font-semibold uppercase tracking-wide text-slate-400">Allergies</p>
            <div class="flex flex-wrap gap-1.5"><template x-for="a in (card ? card.allergies : [])" :key="a.name"><span class="rounded-full px-2.5 py-1 text-xs font-semibold" :class="a.severity === 'severe' ? 'bg-red-600 text-white' : 'bg-amber-100 text-amber-800'" x-text="a.name + (a.reaction ? ' (' + a.reaction + ')' : '')"></span></template><span x-show="card && card.allergies.length === 0" class="text-sm text-emerald-600">None known</span></div>
            <p class="mb-1 mt-4 text-xs font-semibold uppercase tracking-wide text-slate-400">Conditions and medicines</p>
            <div class="flex flex-wrap gap-1.5"><template x-for="c in (card ? card.conditions : [])" :key="c.name"><span class="rounded-full px-2.5 py-1 text-xs font-semibold" :class="c.serious ? 'bg-red-100 text-red-800' : 'bg-slate-100 text-slate-700'" x-text="c.name"></span></template><template x-for="m in (card ? card.medications : [])" :key="m"><span class="rounded-full bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700" x-text="m"></span></template>
                <span x-show="card && card.conditions.length === 0 && card.medications.length === 0" class="text-sm text-slate-500">None recorded</span></div>
            <p class="mb-1 mt-4 text-xs font-semibold uppercase tracking-wide text-slate-400">Call</p>
            <template x-for="c in (card ? card.contacts : [])" :key="c.name"><a :href="'tel:' + c.tel" class="mb-1.5 flex items-center justify-between rounded-xl bg-brand-600 px-4 py-2.5 text-white shadow-brand"><span class="text-sm font-semibold" x-text="c.name + ' (' + (c.relationship || 'guardian') + ')'"></span><span class="text-sm font-bold" x-text="c.phone"></span></a></template>
        </div>
        <x-section title="Protocol for this emergency" icon="siren">
            <div class="grid gap-1.5">@foreach($protocols as $p)<a href="{{ route('protocols.show', $p) }}" target="_blank" class="flex items-center justify-between rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-medium text-slate-700 hover:bg-red-50 hover:text-red-700">{{ $p->title }}<x-icon name="external-link" class="h-4 w-4 text-slate-400"/></a>@endforeach</div>
        </x-section>
    </aside>
</form>
@endsection
