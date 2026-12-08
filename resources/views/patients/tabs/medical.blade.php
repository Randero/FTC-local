@php($canEdit = auth()->user()->can('patients.medical_edit'))
<div class="space-y-6">
    {{-- basic profile --}}
    <x-section title="Medical profile" icon="clipboard-list" subtitle="Blood group, genotype, measurements and special needs">
        <form method="POST" action="{{ route('patients.medical.update', $patient) }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @csrf @method('PUT')
            <x-field label="Blood group" name="blood_group" type="select" :options="array_combine(config('clinic.blood_groups'), config('clinic.blood_groups'))" :value="$patient->blood_group" optionsPlaceholder="Unknown" :disabled="! $canEdit"/>
            <x-field label="Genotype" name="genotype" type="select" :options="array_combine(config('clinic.genotypes'), config('clinic.genotypes'))" :value="$patient->genotype" optionsPlaceholder="Unknown" :disabled="! $canEdit"/>
            <x-field label="Height (cm)" name="height_cm" type="number" step="0.1" :value="$patient->height_cm" :disabled="! $canEdit"/>
            <x-field label="Weight (kg)" name="weight_kg" type="number" step="0.1" :value="$patient->weight_kg" :disabled="! $canEdit"/>
            <x-field class="sm:col-span-2" label="Disabilities" name="disabilities" type="textarea" :rows="2" :value="$patient->disabilities" :disabled="! $canEdit"/>
            <x-field class="sm:col-span-2" label="Special needs" name="special_needs" type="textarea" :rows="2" :value="$patient->special_needs" :disabled="! $canEdit"/>
            @if($canEdit)<div class="sm:col-span-2 lg:col-span-4"><x-btn type="submit" icon="save">Save profile</x-btn></div>@endif
        </form>
    </x-section>

    {{-- allergies --}}
    <x-section title="Allergies" icon="shield-alert" subtitle="Drug allergies are checked automatically when prescribing">
        @if($canEdit)<x-slot:actions><x-btn size="sm" icon="plus" @click="$dispatch('open-modal', 'add-allergy')">Add allergy</x-btn></x-slot:actions> @endif
        @if($patient->allergies->isEmpty())
            <x-empty icon="shield-check" title="No known allergies">If the student has none, this is the answer to confirm with the parent.</x-empty>
        @else
            <div class="overflow-x-auto rounded-xl border border-slate-200"><table class="tbl">
                <thead><tr><th>Allergen</th><th>Type</th><th>Severity</th><th>Reaction</th><th>Recorded</th><th></th></tr></thead>
                <tbody>
                @foreach($patient->allergies as $a)
                    <tr>
                        <td class="font-semibold text-slate-800">{{ $a->allergen }}</td>
                        <td>{{ ucfirst($a->type) }}</td>
                        <td><x-badge :tone="\App\Support\Lists::tone($a->severity)" dot>{{ ucfirst($a->severity) }}</x-badge></td>
                        <td>{{ $a->reaction ?? '–' }}</td>
                        <td class="text-xs text-slate-500">{{ $a->created_at->format('d M Y') }}@if($a->recorder) · {{ $a->recorder->name }}@endif</td>
                        <td class="text-right">@if($canEdit)<form method="POST" action="{{ route('patients.allergies.destroy', $a) }}" data-confirm="Remove the {{ $a->allergen }} allergy from this record?" data-confirm-label="Remove">@csrf @method('DELETE')<button class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Remove"><x-icon name="trash-2" class="h-4 w-4"/></button></form>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </x-section>

    {{-- conditions --}}
    <x-section title="Chronic conditions" icon="activity" subtitle="Serious conditions raise the medical alert banner">
        @if($canEdit)<x-slot:actions><x-btn size="sm" icon="plus" @click="$dispatch('open-modal', 'add-condition')">Add condition</x-btn></x-slot:actions> @endif
        @if($patient->conditions->isEmpty())
            <x-empty icon="heart" title="No chronic conditions recorded"/>
        @else
            <div class="overflow-x-auto rounded-xl border border-slate-200"><table class="tbl">
                <thead><tr><th>Condition</th><th>Category</th><th>Alert</th><th>Since</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @foreach($patient->conditions as $c)
                    <tr>
                        <td class="font-semibold text-slate-800">{{ $c->name }}@if($c->notes)<span class="block text-xs font-normal text-slate-500">{{ $c->notes }}</span>@endif</td>
                        <td>{{ \App\Support\Lists::conditionCategories()[$c->category] ?? $c->category }}</td>
                        <td>@if($c->is_serious)<x-badge tone="red" dot>Serious</x-badge>@else<span class="text-slate-400">–</span>@endif</td>
                        <td>{{ $c->since_year ?? '–' }}</td>
                        <td><x-badge :tone="$c->is_active ? 'green' : 'slate'">{{ $c->is_active ? 'Active' : 'Resolved' }}</x-badge></td>
                        <td class="text-right">@if($canEdit)<form method="POST" action="{{ route('patients.conditions.destroy', $c) }}" data-confirm="Remove {{ $c->name }} from this record?" data-confirm-label="Remove">@csrf @method('DELETE')<button class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Remove"><x-icon name="trash-2" class="h-4 w-4"/></button></form>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </x-section>

    {{-- long-term medications --}}
    <x-section title="Long-term medicines" icon="pill" subtitle="Used to warn about duplicate drugs when prescribing">
        @if($canEdit)<x-slot:actions><x-btn size="sm" icon="plus" @click="$dispatch('open-modal', 'add-medication')">Add medicine</x-btn></x-slot:actions> @endif
        @if($patient->medications->isEmpty())
            <x-empty icon="pill" title="Not on any long-term medicine"/>
        @else
            <div class="overflow-x-auto rounded-xl border border-slate-200"><table class="tbl">
                <thead><tr><th>Medicine</th><th>Dose</th><th>Frequency</th><th>For</th><th>Since</th><th></th></tr></thead>
                <tbody>
                @foreach($patient->medications as $m)
                    <tr>
                        <td class="font-semibold text-slate-800">{{ $m->drug_name }}</td><td>{{ $m->dose ?? '–' }}</td><td>{{ $m->frequency ?? '–' }}</td><td>{{ $m->indication ?? '–' }}</td><td>{{ $m->started_on?->format('M Y') ?? '–' }}</td>
                        <td class="text-right">@if($canEdit)<form method="POST" action="{{ route('patients.medications.destroy', $m) }}" data-confirm="Remove {{ $m->drug_name }} from this record?" data-confirm-label="Remove">@csrf @method('DELETE')<button class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Remove"><x-icon name="trash-2" class="h-4 w-4"/></button></form>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </x-section>
</div>

@if($canEdit)
<x-modal name="add-allergy" title="Add an allergy" icon="shield-alert">
    <form method="POST" action="{{ route('patients.allergies.store', $patient) }}" class="space-y-4">
        @csrf <input type="hidden" name="_modal" value="add-allergy">
        <x-field label="Allergen" name="allergen" placeholder="Penicillin, groundnut, bee sting…" required/>
        <div class="grid grid-cols-2 gap-4">
            <x-field label="Type" name="type" type="select" :options="\App\Support\Lists::allergyTypes()" value="drug" required/>
            <x-field label="Severity" name="severity" type="select" :options="\App\Support\Lists::severities()" value="moderate" required hint="Severe raises the alert banner"/>
        </div>
        <x-field label="Reaction" name="reaction" placeholder="Rash, swelling, difficulty breathing…"/>
        <x-field label="Notes" name="notes" type="textarea" :rows="2"/>
        <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="save">Save allergy</x-btn></div>
    </form>
</x-modal>

<x-modal name="add-condition" title="Add a chronic condition" icon="activity">
    <form method="POST" action="{{ route('patients.conditions.store', $patient) }}" class="space-y-4">
        @csrf <input type="hidden" name="_modal" value="add-condition">
        <div class="grid grid-cols-2 gap-4">
            <x-field label="Category" name="category" type="select" :options="\App\Support\Lists::conditionCategories()" required/>
            <x-field label="Name / detail" name="name" placeholder="e.g. Sickle cell disease (SS)" required/>
        </div>
        <div class="grid grid-cols-2 gap-4">
            <x-field label="Since (year)" name="since_year" type="number" :max="now()->year"/>
            <x-field label="Status" name="is_active" type="select" :options="['1' => 'Active', '0' => 'Resolved']" value="1"/>
        </div>
        <x-field label="Serious: show a medical alert banner" name="is_serious" type="checkbox" hint="Use for asthma, sickle cell, epilepsy, diabetes, heart disease and similar."/>
        <x-field label="Notes" name="notes" type="textarea" :rows="2"/>
        <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="save">Save condition</x-btn></div>
    </form>
</x-modal>

<x-modal name="add-medication" title="Add a long-term medicine" icon="pill">
    <form method="POST" action="{{ route('patients.medications.store', $patient) }}" class="space-y-4">
        @csrf <input type="hidden" name="_modal" value="add-medication">
        <x-field label="Medicine" name="drug_name" placeholder="e.g. Folic acid 5 mg" required/>
        <div class="grid grid-cols-2 gap-4"><x-field label="Dose" name="dose" placeholder="1 tablet"/><x-field label="Frequency" name="frequency" placeholder="Once daily"/></div>
        <div class="grid grid-cols-2 gap-4"><x-field label="Used for" name="indication"/><x-field label="Since" name="started_on" type="date"/></div>
        <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="save">Save medicine</x-btn></div>
    </form>
</x-modal>
@endif
