@extends('layouts.print')
@section('title', 'Health summary card · '.$patient->full_name)

@section('content')
@php(\App\Support\Verification::describe('Student health summary card', $patient->clinic_no, 'Student health summary card', \App\Support\Verification::mask($patient->full_name).' · '.$patient->class_label, 'Summary printed '.now()->format('d M Y'), [$patient->updated_at?->timestamp, $patient->allergies->count(), $patient->conditions->count()]))
@include('partials.doc-title', ['title' => 'Student Health Summary Card', 'subtitle' => $patient->full_name.' · '.$patient->class_label, 'ref' => $patient->clinic_no])

<div class="mb-5 flex gap-5">
    <div class="flex h-32 w-28 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-300 bg-slate-50">
        @if($patient->photoUrl())<img src="{{ $patient->photoUrl() }}" alt="" class="h-full w-full object-cover">@else<span class="text-3xl font-bold text-slate-300">{{ $patient->initials }}</span>@endif
    </div>
    <table class="w-full text-[13px]">
        @foreach([
            ['Name', $patient->full_name, 'Clinic no.', $patient->clinic_no],
            ['Admission no.', $patient->admission_no ?? $patient->staff_no ?? '–', 'Class', $patient->class_label],
            ['Date of birth', $patient->date_of_birth?->format('d M Y').' ('.$patient->age_label.')', 'Gender', ucfirst($patient->gender ?? '–')],
            ['Blood group', $patient->blood_group ?? '–', 'Genotype', $patient->genotype ?? '–'],
            ['House', $patient->house?->name ?? '–', 'Boarding / day', ucfirst($patient->residence).($patient->hostel ? ' · '.$patient->hostel->name : '')],
            ['Height / weight', ($patient->height_cm ?? '–').' cm / '.($patient->weight_kg ?? '–').' kg', 'BMI', $patient->bmi ?? '–'],
        ] as [$a, $b, $c, $d])
            <tr class="border-b border-slate-200"><td class="w-28 py-1.5 font-semibold text-slate-500">{{ $a }}</td><td class="py-1.5 font-medium">{{ $b }}</td><td class="w-28 py-1.5 font-semibold text-slate-500">{{ $c }}</td><td class="py-1.5 font-medium">{{ $d }}</td></tr>
        @endforeach
    </table>
</div>

@if($patient->has_alert)
    <div class="mb-4 rounded-lg border-2 border-red-600 bg-red-50 p-3" style="background:#fef2f2;color:#7f1d1d">
        <p class="text-xs font-extrabold uppercase tracking-widest">⚠ Medical alert</p>
        <p class="mt-1 text-sm font-semibold">
            @foreach($patient->severeAllergies() as $a)Severe allergy: {{ $a->allergen }}{{ $a->reaction ? ' ('.$a->reaction.')' : '' }}. @endforeach
            @foreach($patient->seriousConditions() as $c){{ $c->name }}. @endforeach
        </p>
    </div>
@endif

<div class="grid grid-cols-2 gap-x-6 gap-y-4 text-[13px]">
    <section>
        <h3 class="doc-h3">Allergies</h3>
        @forelse($patient->allergies as $a)<p>{{ $a->allergen }} <span class="text-slate-500">({{ $a->severity }}{{ $a->reaction ? ', '.$a->reaction : '' }})</span></p>@empty<p class="text-slate-500">None recorded</p>@endforelse
    </section>
    <section>
        <h3 class="doc-h3">Chronic conditions</h3>
        @forelse($patient->conditions->where('is_active', true) as $c)<p>{{ $c->name }}{{ $c->is_serious ? ' ★' : '' }}</p>@empty<p class="text-slate-500">None recorded</p>@endforelse
    </section>
    <section>
        <h3 class="doc-h3">Long-term medicines</h3>
        @forelse($patient->medications->where('is_active', true) as $m)<p>{{ $m->drug_name }} <span class="text-slate-500">{{ collect([$m->dose, $m->frequency])->filter()->implode(', ') }}</span></p>@empty<p class="text-slate-500">None</p>@endforelse
    </section>
    <section>
        <h3 class="doc-h3">Disability / special needs</h3>
        <p>{{ $patient->disabilities ?: 'None recorded' }}</p>@if($patient->special_needs)<p>{{ $patient->special_needs }}</p>@endif
    </section>
    <section class="col-span-2">
        <h3 class="doc-h3">Guardians and emergency contacts</h3>
        <table class="w-full">
            @foreach($patient->guardians as $g)
                <tr><td class="py-0.5 font-semibold">{{ $g->name }}{{ $g->is_preferred ? ' ★' : '' }}</td><td>{{ $g->relationship }}</td><td>{{ $g->phone }}{{ $g->alt_phone ? ' / '.$g->alt_phone : '' }}</td><td class="text-slate-500">{{ $g->family_hospital }}</td></tr>
            @endforeach
        </table>
    </section>
    <section>
        <h3 class="doc-h3">Consent on file</h3>
        @foreach(\App\Support\Lists::consentTypes() as $k => $label)
            @php($c = $patient->consents->where('type', $k)->sortByDesc('created_at')->first())
            <p>{{ $c?->is_granted ? '☑' : '☐' }} {{ $label }}</p>
        @endforeach
    </section>
    <section>
        <h3 class="doc-h3">Immunisations</h3>
        @forelse($patient->immunisations as $i)<p>{{ $i->vaccine->name }} · dose {{ $i->dose_number }} · {{ $i->given_on->format('d M Y') }}</p>@empty<p class="text-slate-500">None recorded</p>@endforelse
    </section>
</div>

<div class="doc-sign">
    <div>Nurse / doctor signature and date</div>
    <div>Parent / guardian signature and date</div>
</div>
@endsection
