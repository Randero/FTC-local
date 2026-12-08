@extends('layouts.print')
@section('title', 'Referral letter '.$r->referral_no)

@section('content')
@php($p = $r->patient)
@php(\App\Support\Verification::describe('Referral letter', $r->referral_no, 'Hospital referral letter', \App\Support\Verification::mask($p->full_name).' · '.$p->class_label, 'Referred to '.$r->hospital->name.' ('.ucfirst($r->urgency).') on '.$r->referred_at->format('d M Y'), [$r->reason, $r->findings, $r->treatment_given, $r->hospital_id]))
@include('partials.doc-title', ['title' => 'Referral Letter', 'subtitle' => 'Urgency: '.ucfirst($r->urgency), 'ref' => $r->referral_no, 'date' => $r->referred_at->format('d F Y')])
<div class="mb-5 text-sm"><p class="font-semibold">The Medical Director / Doctor on duty</p><p>{{ $r->hospital->name }}</p><p class="text-slate-600">{{ $r->hospital->address }}</p></div>

<p class="mb-3 text-sm">Dear Doctor,</p>
<h2 class="mb-3 text-base font-extrabold uppercase tracking-wide text-slate-900">Re: {{ $p->full_name }}, {{ $p->age_label }} {{ $p->gender }}, {{ $p->class_label }}</h2>
<p class="mb-4 text-sm leading-relaxed">Kindly see and manage the above-named student, referred from our school clinic.</p>

<table class="mb-5 w-full border border-slate-300 text-sm">
    <tr class="border-b border-slate-200"><td class="w-36 bg-slate-50 px-3 py-2 font-semibold text-slate-600">Date of birth</td><td class="px-3 py-2">{{ $p->date_of_birth?->format('d M Y') ?? '–' }}</td><td class="w-36 bg-slate-50 px-3 py-2 font-semibold text-slate-600">Blood group / genotype</td><td class="px-3 py-2">{{ $p->blood_group ?? '–' }} / {{ $p->genotype ?? '–' }}</td></tr>
    <tr class="border-b border-slate-200"><td class="bg-slate-50 px-3 py-2 font-semibold text-slate-600">Weight</td><td class="px-3 py-2">{{ $p->weight_kg ?? '–' }} kg</td><td class="bg-slate-50 px-3 py-2 font-semibold text-slate-600">Known allergies</td><td class="px-3 py-2 font-semibold {{ $p->allergies->isNotEmpty() ? 'text-red-700' : '' }}">{{ $p->allergies->map(fn ($a) => $a->allergen.' ('.$a->severity.')')->implode(', ') ?: 'None known' }}</td></tr>
    <tr><td class="bg-slate-50 px-3 py-2 font-semibold text-slate-600">Chronic conditions</td><td colspan="3" class="px-3 py-2">{{ $p->conditions->where('is_active', true)->pluck('name')->implode(', ') ?: 'None recorded' }}</td></tr>
</table>

@foreach(['Reason for referral' => $r->reason, 'Clinical findings' => $r->findings, 'Treatment given at the school clinic' => $r->treatment_given] as $title => $body)
    <h3 class="doc-h3">{{ $title }}</h3>
    <p class="mb-4 whitespace-pre-line text-sm leading-relaxed">{{ $body ?: 'Not recorded' }}</p>
@endforeach

<h3 class="doc-h3">Escort and parent contact</h3>
<p class="mb-1 text-sm">Accompanied by: <b>{{ $r->escort?->name ?? $r->escort_name ?? 'Not recorded' }}</b>{{ $r->transport ? ' by '.strtolower(\App\Support\Lists::transports()[$r->transport]) : '' }}</p>
@foreach($p->guardians->take(2) as $g)<p class="text-sm">Guardian: <b>{{ $g->name }}</b> ({{ $g->relationship }}) {{ $g->phone }}</p>@endforeach
<p class="mb-4 text-sm">Parent informed: <b>{{ $r->parent_notified ? 'Yes, '.$r->parent_notified_at?->format('d M H:i') : 'Not yet' }}</b></p>

<p class="mb-10 text-sm leading-relaxed">Please send back a report with your diagnosis, treatment and any follow-up needed. Thank you.</p>
<div class="doc-sign"><div><b class="text-slate-800">{{ $r->referrer?->name }}</b><br>{{ $r->referrer?->role?->name }}, {{ \App\Support\Brand::name() }}<br>Signature and stamp</div><div>Receiving doctor: name, signature, date</div></div>
@endsection
