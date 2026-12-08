@extends('layouts.app')
@section('title', 'Prescribe')

@section('content')
@php($oldItems = old('items', []))
<x-page-header title="Prescribe" :subtitle="$patient->full_name.' · '.$patient->class_label.' · visit '.$visit->visit_no" :back="[route('visits.show', $visit), 'Back to the visit']"/>

<form method="POST" action="{{ route('prescriptions.store') }}" class="grid gap-6 xl:grid-cols-[1fr_22rem]"
      x-data="rxForm({ patientId: {{ $patient->id }}, weight: @js(old('weight_kg', $weight)), drugs: @js($drugs), templates: @js($templates), frequencies: @js($frequencies), checkUrl: '{{ route('prescriptions.check') }}', rows: @js(array_values($oldItems)), override: @js(old('allergy_override_reason', '')) })">
    @csrf <input type="hidden" name="visit_id" value="{{ $visit->id }}">

    <div class="min-w-0 space-y-6">
        <x-section title="Drugs" icon="pill" subtitle="Allergy, duplicate-drug and weight-based dose checks run as you type" :padded="false">
            <div class="mt-4 space-y-4 px-5 pb-5 sm:px-6">
                <template x-for="(r, i) in rows" :key="r.key">
                    <div class="rounded-2xl border p-4 transition" :class="r.warnings.some(w => w.level === 'danger') ? 'border-red-300 bg-red-50/40' : (r.warnings.length ? 'border-amber-300 bg-amber-50/40' : 'border-slate-200 bg-slate-50/50')">
                        <div class="grid gap-3 md:grid-cols-12">
                            <div class="md:col-span-5">
                                <label class="mb-1 block text-xs font-semibold text-slate-600">Drug</label>
                                <select :name="`items[${i}][item_id]`" x-model="r.item_id" @change="touch(r)" class="input" required>
                                    <option value="">Choose a drug…</option>
                                    <template x-for="d in drugs" :key="d.id"><option :value="d.id" :selected="d.id == r.item_id" x-text="d.name + (d.stock <= 0 ? '  ·  OUT OF STOCK' : '  ·  ' + d.stock + ' in stock')"></option></template>
                                </select>
                            </div>
                            <div class="md:col-span-2"><label class="mb-1 block text-xs font-semibold text-slate-600">Dose <span class="font-normal text-slate-400" x-text="drug(r) ? '(' + drug(r).unit + ')' : ''"></span></label>
                                <input type="number" step="0.25" min="0.25" :name="`items[${i}][dose_qty]`" x-model="r.dose_qty" @input="touch(r)" class="input tabular-nums" required></div>
                            <div class="md:col-span-3"><label class="mb-1 block text-xs font-semibold text-slate-600">Frequency</label>
                                <select :name="`items[${i}][frequency]`" x-model="r.frequency" @change="touch(r)" class="input"><template x-for="f in freqs" :key="f.key"><option :value="f.key" :selected="f.key === r.frequency" x-text="f.label"></option></template></select></div>
                            <div class="md:col-span-2"><label class="mb-1 block text-xs font-semibold text-slate-600">Route</label>
                                <select :name="`items[${i}][route]`" x-model="r.route" class="input">@foreach($routes as $rt)<option value="{{ $rt }}">{{ $rt }}</option>@endforeach</select></div>

                            <div class="md:col-span-2"><label class="mb-1 block text-xs font-semibold text-slate-600">Days</label>
                                <input type="number" min="1" max="90" :name="`items[${i}][duration_days]`" x-model="r.duration_days" @input="touch(r)" class="input tabular-nums" required></div>
                            <div class="md:col-span-2"><label class="mb-1 block text-xs font-semibold text-slate-600">Total quantity</label>
                                <input type="number" step="0.01" min="0.01" :name="`items[${i}][quantity]`" x-model="r.quantity" @input="r.manualQty = true" class="input tabular-nums" required></div>
                            <div class="md:col-span-7"><label class="mb-1 block text-xs font-semibold text-slate-600">Instructions</label>
                                <input :name="`items[${i}][instructions]`" x-model="r.instructions" class="input" placeholder="After food, with water…"></div>
                            <div class="flex items-end md:col-span-1"><button type="button" @click="remove(i)" class="w-full rounded-xl p-2.5 text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Remove drug"><x-icon name="trash-2" class="mx-auto h-4 w-4"/></button></div>
                        </div>
                        <p class="mt-2 text-xs font-medium text-amber-600" x-show="low(r)" x-cloak>Only <span x-text="drug(r).stock"></span> <span x-text="drug(r).unit"></span> in stock. The pharmacy may supply part now.</p>
                        <ul class="mt-3 space-y-1.5" x-show="r.warnings.length" x-cloak>
                            <template x-for="w in r.warnings" :key="w.message">
                                <li class="flex items-start gap-2 rounded-lg px-3 py-2 text-sm" :class="w.level === 'danger' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800'">
                                    <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                                    <span><b class="uppercase" x-text="w.type + ': '"></b><span x-text="w.message"></span></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <x-btn variant="secondary" icon="plus" @click="addRow()">Add another drug</x-btn>
            </div>
        </x-section>

        <x-section title="Prescription details" icon="clipboard-pen">
            <div class="grid gap-4 md:grid-cols-3">
                <div><label class="mb-1.5 block text-sm font-medium text-slate-700">Weight used for dose checks (kg)</label><input type="number" step="0.1" min="3" max="300" name="weight_kg" x-model="weightKg" class="input tabular-nums" placeholder="Not recorded"><p class="mt-1 text-xs text-slate-500">Taken from today's vital signs when available.</p></div>
                <x-field class="md:col-span-2" label="Notes to the pharmacist" name="notes" type="textarea" :rows="2"/>
            </div>
            <div x-show="anyDanger" x-cloak class="mt-4 rounded-2xl border border-red-300 bg-red-50 p-4">
                <p class="flex items-center gap-2 text-sm font-semibold text-red-800"><x-icon name="octagon-alert" class="h-5 w-5"/> A drug conflicts with an allergy or exceeds the safe dose</p>
                <p class="mt-1 text-sm text-red-700">Change or remove the drug. If you must prescribe it, write the clinical reason. This is recorded against your name.</p>
                <textarea name="allergy_override_reason" x-model="override" rows="2" class="input mt-3" :required="anyDanger" placeholder="Clinical reason for prescribing despite the warning"></textarea>
                @error('allergy_override_reason')<p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>@enderror
            </div>
        </x-section>

        <div class="flex flex-wrap items-center justify-end gap-3">
            <p class="mr-auto text-sm text-amber-600" x-show="anyWarning && !anyDanger" x-cloak>There are warnings above. Check them before sending.</p>
            <x-btn :href="route('visits.show', $visit)" variant="secondary">Cancel</x-btn>
            <x-btn type="submit" icon="send">Send to the pharmacy</x-btn>
        </div>
    </div>

    <aside class="space-y-6 xl:sticky xl:top-24 xl:self-start">
        <x-section title="Allergies on record" icon="shield-alert">
            @forelse($patient->allergies as $a)
                <div class="mb-2 rounded-xl border px-3.5 py-2.5 {{ $a->severity === 'severe' ? 'border-red-300 bg-red-50' : 'border-slate-200 bg-slate-50/60' }}">
                    <p class="flex items-center justify-between gap-2 text-sm font-semibold text-slate-800">{{ $a->allergen }} <x-badge :tone="\App\Support\Lists::tone($a->severity)" dot>{{ ucfirst($a->severity) }}</x-badge></p>
                    @if($a->reaction)<p class="text-xs text-slate-500">{{ $a->reaction }}</p>@endif
                </div>
            @empty
                <p class="rounded-xl bg-emerald-50 px-3.5 py-2.5 text-sm text-emerald-800">No known allergies.</p>
            @endforelse
            @if($patient->medications->where('is_active', true)->isNotEmpty())
                <p class="mb-1 mt-3 text-xs font-semibold uppercase tracking-wide text-slate-400">Already taking</p>
                @foreach($patient->medications->where('is_active', true) as $m)<x-badge tone="blue" class="mb-1 mr-1">{{ $m->drug_name }}</x-badge>@endforeach
            @endif
        </x-section>

        <x-section title="Dosing templates" icon="wand-sparkles" subtitle="Matched to the weight above">
            <template x-if="usableTemplates.length === 0"><p class="text-sm text-slate-500">No template fits this weight.</p></template>
            <div class="max-h-96 space-y-2 overflow-y-auto">
                <template x-for="t in usableTemplates" :key="t.id">
                    <button type="button" @click="applyTemplate(t)" class="block w-full rounded-xl border border-slate-200 bg-slate-50/60 p-3 text-left transition hover:border-brand-300 hover:bg-brand-50">
                        <span class="block text-sm font-semibold text-slate-800" x-text="t.name"></span>
                        <span class="mt-0.5 block text-xs text-slate-500"><span x-text="t.dose_qty"></span> × <span x-text="t.frequency"></span> for <span x-text="t.days"></span> days · <span x-text="t.item"></span></span>
                    </button>
                </template>
            </div>
        </x-section>
    </aside>
</form>
@endsection
