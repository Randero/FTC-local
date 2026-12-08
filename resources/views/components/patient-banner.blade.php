@props(['patient'])
{{-- Medical alert banner. Appears on every screen that has a patient in context, for staff who may see clinical data. --}}
@if($patient->has_alert && auth()->user()->hasAnyPermission('patients.medical', 'pharmacy.dispense', 'prescriptions.create'))
    @php
        $patient->loadMissing(['allergies', 'conditions', 'guardians']);
        $severe = $patient->severeAllergies();
        $serious = $patient->seriousConditions();
        $contact = $patient->guardians->firstWhere('is_preferred', true) ?? $patient->guardians->first();
    @endphp
    <div role="alert" class="no-print mb-5 overflow-hidden rounded-2xl border border-red-200 bg-red-50 text-red-900 shadow-[0_6px_20px_-8px_rgb(220_38_38/0.35)]">
        <div class="flex flex-wrap items-center gap-x-5 gap-y-2 px-4 py-3 sm:px-5">
            <span class="pulse-ring flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-red-600 text-white"><x-icon name="triangle-alert" class="h-5 w-5"/></span>
            <div class="min-w-0 flex-1">
                <p class="text-[0.7rem] font-bold uppercase tracking-[0.16em] text-red-700">Medical alert · {{ $patient->full_name }}</p>
                <div class="mt-1 flex flex-wrap items-center gap-1.5 text-sm">
                    @foreach($severe as $a)
                        <span class="inline-flex items-center gap-1 rounded-full bg-red-600 px-2.5 py-0.5 text-xs font-semibold text-white"><x-icon name="shield-alert" class="h-3 w-3"/> Severe allergy: {{ $a->allergen }}@if($a->reaction) ({{ $a->reaction }})@endif</span>
                    @endforeach
                    @foreach($serious as $c)
                        <span class="inline-flex items-center gap-1 rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-800 ring-1 ring-red-200"><x-icon name="heart-pulse" class="h-3 w-3"/> {{ $c->name }}</span>
                    @endforeach
                    @if($patient->genotype === 'SS')
                        <span class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-800 ring-1 ring-red-200">Genotype SS</span>
                    @endif
                </div>
            </div>
            @if($contact)
                <div class="text-right text-xs leading-tight text-red-800">
                    <p class="font-semibold uppercase tracking-wide text-red-700">Emergency contact</p>
                    <p class="mt-0.5 text-sm font-semibold">{{ $contact->name }} <span class="font-normal opacity-80">({{ $contact->relationship }})</span></p>
                    @if($contact->phone)<a href="tel:{{ $contact->dialNumber() }}" class="text-sm font-bold underline decoration-red-300 underline-offset-2">{{ $contact->phone }}</a>@endif
                </div>
            @endif
        </div>
    </div>
@endif
