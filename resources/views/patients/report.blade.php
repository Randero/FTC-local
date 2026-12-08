@extends('layouts.print')
@section('title', 'Health report · '.$patient->full_name)

@section('content')
@php(\App\Support\Verification::describe('Individual student health report', $patient->clinic_no, 'Individual student health report', \App\Support\Verification::mask($patient->full_name).' · '.$patient->class_label, 'Complete clinic history printed '.now()->format('d M Y'), [$patient->updated_at?->timestamp, $visits->count(), $visits->max('updated_at')]))
@include('partials.doc-title', ['title' => 'Individual Student Health Report', 'subtitle' => $patient->full_name.' · complete clinic history for parent, transfer or graduation', 'ref' => $patient->clinic_no])

<table class="mb-5 w-full text-[13px]">
    @foreach([
        ['Name', $patient->full_name, 'Clinic no.', $patient->clinic_no],
        ['Admission no.', $patient->admission_no ?? '–', 'Class', $patient->class_label],
        ['Date of birth', $patient->date_of_birth?->format('d M Y') ?? '–', 'Gender', ucfirst($patient->gender ?? '–')],
        ['Blood group', $patient->blood_group ?? '–', 'Genotype', $patient->genotype ?? '–'],
    ] as [$a, $b, $c, $d])
        <tr class="border-b border-slate-200"><td class="w-28 py-1.5 font-semibold text-slate-500">{{ $a }}</td><td class="py-1.5 font-medium">{{ $b }}</td><td class="w-28 py-1.5 font-semibold text-slate-500">{{ $c }}</td><td class="py-1.5 font-medium">{{ $d }}</td></tr>
    @endforeach
</table>

<div class="mb-5 grid grid-cols-2 gap-x-6 gap-y-3 text-[13px]">
    <section><h3 class="doc-h3">Allergies</h3>
        @forelse($patient->allergies as $a)<p>{{ $a->allergen }} ({{ $a->severity }})</p>@empty<p class="text-slate-500">None recorded</p>@endforelse</section>
    <section><h3 class="doc-h3">Chronic conditions</h3>
        @forelse($patient->conditions as $c)<p>{{ $c->name }}{{ $c->is_active ? '' : ' (resolved)' }}</p>@empty<p class="text-slate-500">None recorded</p>@endforelse</section>
</div>

<h3 class="doc-h3">Clinic visits ({{ $visits->count() }})</h3>
@if($visits->isEmpty())
    <p class="mb-5 text-sm text-slate-500">No clinic visits on record.</p>
@else
    <table class="mb-5 w-full text-[12px]">
        <thead><tr class="border-b-2 border-slate-400 text-left text-[10px] uppercase tracking-wider text-slate-500"><th class="py-1 pr-2">Date</th><th class="pr-2">Complaint</th><th class="pr-2">Diagnosis</th><th class="pr-2">Treatment / drugs</th><th>Outcome</th></tr></thead>
        <tbody>
        @foreach($visits as $v)
            <tr class="border-b border-slate-200 align-top">
                <td class="whitespace-nowrap py-1.5 pr-2">{{ $v->arrived_at->format('d M Y') }}</td>
                <td class="pr-2">{{ $v->complaint }}</td>
                <td class="pr-2">{{ $v->visitDiagnoses->map(fn ($d) => $d->diagnosis->name)->implode('; ') ?: '–' }}</td>
                <td class="pr-2">{{ $v->prescriptions->flatMap->items->map(fn ($i) => $i->item->display_name)->unique()->implode('; ') ?: ($v->treatments->pluck('description')->implode('; ') ?: '–') }}</td>
                <td>{{ $v->outcome_label ?? '–' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif

@if($admissions->isNotEmpty() || $referrals->isNotEmpty())
<div class="mb-5 grid grid-cols-2 gap-6 text-[12px]">
    <section><h3 class="doc-h3">Sick bay admissions</h3>
        @forelse($admissions as $a)<p>{{ $a->admitted_at->format('d M Y') }}: {{ $a->reason }} ({{ $a->lengthLabel() }})</p>@empty<p class="text-slate-500">None</p>@endforelse</section>
    <section><h3 class="doc-h3">Hospital referrals</h3>
        @forelse($referrals as $r)<p>{{ $r->referred_at->format('d M Y') }}: {{ $r->hospital->name }}. {{ $r->reason }}</p>@empty<p class="text-slate-500">None</p>@endforelse</section>
</div>
@endif

<h3 class="doc-h3">Immunisations</h3>
<p class="mb-6 text-[12px]">{{ $patient->immunisations->map(fn ($i) => $i->vaccine->name.' (dose '.$i->dose_number.', '.$i->given_on->format('M Y').')')->implode(' · ') ?: 'None recorded' }}</p>

<div class="doc-sign">
    <div>School nurse / doctor (name, signature, stamp)</div>
    <div>Date</div>
</div>
@endsection
