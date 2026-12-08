@php
    $canGuardian = auth()->user()->can('patients.update');
    $canConsent = $medical && auth()->user()->can('patients.medical_edit');
@endphp
<div class="space-y-6" x-data="{ g: {} }">
    <x-section title="Guardians and emergency contacts" icon="users-round" subtitle="The preferred contact is called first">
        @if($canGuardian)<x-slot:actions><x-btn size="sm" icon="plus" @click="$dispatch('open-modal', 'add-guardian')">Add guardian</x-btn></x-slot:actions> @endif
        @if($patient->guardians->isEmpty())
            <x-empty icon="users-round" title="No guardian recorded">Add at least one guardian with a phone number so the clinic can reach someone in an emergency.</x-empty>
        @else
            <div class="grid gap-4 md:grid-cols-2">
                @foreach($patient->guardians as $g)
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/50 p-4">
                        <div class="flex items-start gap-3">
                            <x-avatar :user="null" class="h-10 w-10"/>
                            <div class="min-w-0 flex-1">
                                <p class="flex flex-wrap items-center gap-2 font-semibold text-slate-800">{{ $g->name }} @if($g->is_preferred)<x-badge tone="blue">Preferred contact</x-badge>@endif @if($g->is_emergency_contact)<x-badge tone="red">Emergency</x-badge>@endif</p>
                                <p class="text-sm text-slate-500">{{ $g->relationship ?? 'Guardian' }}</p>
                            </div>
                            @if($canGuardian)
                                <div class="flex shrink-0 items-center">
                                    <button type="button" @click="g = @js($g->only(['id', 'name', 'relationship', 'phone', 'alt_phone', 'email', 'address', 'family_doctor', 'family_hospital', 'is_preferred', 'is_emergency_contact'])); $dispatch('open-modal', 'edit-guardian')" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-brand-600" aria-label="Edit"><x-icon name="pencil" class="h-4 w-4"/></button>
                                    <form method="POST" action="{{ route('patients.guardians.destroy', $g) }}" data-confirm="Remove {{ $g->name }}?" data-confirm-label="Remove">@csrf @method('DELETE')<button class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Remove"><x-icon name="trash-2" class="h-4 w-4"/></button></form>
                                </div>
                            @endif
                        </div>
                        <dl class="mt-3 grid gap-2 text-sm">
                            @if($g->phone)<div class="flex items-center gap-2"><x-icon name="phone" class="h-4 w-4 text-slate-400"/><a href="tel:{{ $g->dialNumber() }}" class="link">{{ $g->phone }}</a>@if($g->alt_phone)<span class="text-slate-400">·</span><a href="tel:{{ $g->dialNumber($g->alt_phone) }}" class="link">{{ $g->alt_phone }}</a>@endif</div>@endif
                            @if($g->email)<div class="flex items-center gap-2"><x-icon name="mail" class="h-4 w-4 text-slate-400"/><a href="mailto:{{ $g->email }}" class="link">{{ $g->email }}</a></div>@endif
                            @if($g->address)<div class="flex items-start gap-2"><x-icon name="map-pin" class="mt-0.5 h-4 w-4 text-slate-400"/><span class="text-slate-600">{{ $g->address }}</span></div>@endif
                            @if($g->family_doctor || $g->family_hospital)<div class="flex items-start gap-2"><x-icon name="stethoscope" class="mt-0.5 h-4 w-4 text-slate-400"/><span class="text-slate-600">{{ collect([$g->family_doctor ? 'Dr '.$g->family_doctor : null, $g->family_hospital])->filter()->implode(' · ') }}</span></div>@endif
                        </dl>
                    </div>
                @endforeach
            </div>
        @endif
    </x-section>

    @if($medical)
    <x-section title="Consent" icon="file-signature" subtitle="Parental consent for treatment, emergency treatment and medication">
        @if($canConsent)<x-slot:actions><x-btn size="sm" icon="plus" @click="$dispatch('open-modal', 'add-consent')">Record consent</x-btn></x-slot:actions> @endif
        <div class="grid gap-3 md:grid-cols-3">
            @foreach($consentTypes as $key => $label)
                @php($latest = $patient->consents->where('type', $key)->sortByDesc('created_at')->first())
                <div class="rounded-2xl border p-4 {{ $latest?->is_granted ? 'border-emerald-200 bg-emerald-50/60' : ($latest ? 'border-red-200 bg-red-50/60' : 'border-dashed border-slate-300') }}">
                    <div class="flex items-center gap-2"><x-icon :name="$latest?->is_granted ? 'circle-check' : ($latest ? 'circle-x' : 'circle-dashed')" class="h-5 w-5 {{ $latest?->is_granted ? 'text-emerald-600' : ($latest ? 'text-red-600' : 'text-slate-400') }}"/><p class="text-sm font-semibold text-slate-800">{{ $label }}</p></div>
                    <p class="mt-1.5 text-xs text-slate-500">{{ $latest ? ($latest->is_granted ? 'Granted' : 'Declined').' by '.($latest->signed_by ?? 'guardian').($latest->signed_on ? ' on '.$latest->signed_on->format('d M Y') : '') : 'No consent on file' }}</p>
                </div>
            @endforeach
        </div>
    </x-section>
    @endif
</div>

@if($canGuardian)
<x-modal name="add-guardian" title="Add a guardian" icon="user-plus" wide>
    <form method="POST" action="{{ route('patients.guardians.store', $patient) }}" class="space-y-4">
        @csrf <input type="hidden" name="_modal" value="add-guardian">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field label="Full name" name="name" required/>
            <x-field label="Relationship" name="relationship" placeholder="Mother, Father, Uncle…"/>
            <x-field label="Phone" name="phone" type="tel"/>
            <x-field label="Alternative phone" name="alt_phone" type="tel"/>
            <x-field label="Email" name="email" type="email"/>
            <x-field label="Address" name="address"/>
            <x-field label="Family doctor" name="family_doctor"/>
            <x-field label="Family hospital" name="family_hospital"/>
            <x-field label="Preferred contact" name="is_preferred" type="checkbox"/>
            <x-field label="Emergency contact" name="is_emergency_contact" type="checkbox" value="1"/>
        </div>
        <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="save">Save guardian</x-btn></div>
    </form>
</x-modal>

<x-modal name="edit-guardian" title="Edit guardian" icon="pencil" wide>
    <form method="POST" :action="'{{ url('patients/guardians') }}/' + g.id" class="space-y-4">
        @csrf @method('PUT') <input type="hidden" name="_modal" value="edit-guardian">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field label="Full name" name="name" required x-model="g.name"/>
            <x-field label="Relationship" name="relationship" x-model="g.relationship"/>
            <x-field label="Phone" name="phone" type="tel" x-model="g.phone"/>
            <x-field label="Alternative phone" name="alt_phone" type="tel" x-model="g.alt_phone"/>
            <x-field label="Email" name="email" type="email" x-model="g.email"/>
            <x-field label="Address" name="address" x-model="g.address"/>
            <x-field label="Family doctor" name="family_doctor" x-model="g.family_doctor"/>
            <x-field label="Family hospital" name="family_hospital" x-model="g.family_hospital"/>
            <x-field label="Preferred contact" name="is_preferred" type="checkbox" x-bind:checked="g.is_preferred"/>
            <x-field label="Emergency contact" name="is_emergency_contact" type="checkbox" x-bind:checked="g.is_emergency_contact"/>
        </div>
        <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="save">Save changes</x-btn></div>
    </form>
</x-modal>
@endif

@if($canConsent)
<x-modal name="add-consent" title="Record parental consent" icon="file-signature">
    <form method="POST" action="{{ route('patients.consents.store', $patient) }}" enctype="multipart/form-data" class="space-y-4">
        @csrf <input type="hidden" name="_modal" value="add-consent">
        <x-field label="Consent for" name="type" type="select" :options="$consentTypes" required/>
        <x-field label="Decision" name="is_granted" type="select" :options="['1' => 'Consent granted', '0' => 'Consent declined']" value="1"/>
        <div class="grid grid-cols-2 gap-4"><x-field label="Signed by" name="signed_by" :value="$patient->guardians->first()?->name"/><x-field label="Date signed" name="signed_on" type="date" :value="today()->toDateString()"/></div>
        <x-field label="Scanned signed form" name="form" type="file" accept=".pdf,image/*" hint="PDF or photo, up to 8 MB"/>
        <x-field label="Notes" name="notes"/>
        <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="save">Save consent</x-btn></div>
    </form>
</x-modal>
@endif
