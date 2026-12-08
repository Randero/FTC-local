@extends('layouts.print')
@section('title', 'Laboratory report '.$lab->request_no)

@section('content')
@php($p = $lab->patient)
@php(\App\Support\Verification::describe('Laboratory report', $lab->request_no, 'Laboratory report', \App\Support\Verification::mask($p->full_name).' · '.$p->class_label, $lab->items->count().' test(s), '.ucfirst($lab->status), $lab->items->map(fn ($i) => [$i->lab_test_id, $i->result_value, $i->flag])->all()))
@include('partials.doc-title', ['title' => 'Laboratory Report', 'subtitle' => 'Results released by the school clinic laboratory', 'ref' => $lab->request_no, 'date' => ($lab->completed_at ?? $lab->requested_at)->format('d F Y')])

<table class="mb-5 w-full border border-slate-300 text-sm">
    <tr class="border-b border-slate-200"><td class="w-32 bg-slate-50 px-3 py-2 font-semibold text-slate-600">Student</td><td class="px-3 py-2 font-medium">{{ $p->full_name }}</td><td class="w-32 bg-slate-50 px-3 py-2 font-semibold text-slate-600">Class</td><td class="px-3 py-2">{{ $p->class_label }}</td></tr>
    <tr class="border-b border-slate-200"><td class="bg-slate-50 px-3 py-2 font-semibold text-slate-600">Age / gender</td><td class="px-3 py-2">{{ $p->age_label }} · {{ ucfirst($p->gender ?? '-') }}</td><td class="bg-slate-50 px-3 py-2 font-semibold text-slate-600">Clinic no.</td><td class="px-3 py-2">{{ $p->clinic_no }}</td></tr>
    <tr><td class="bg-slate-50 px-3 py-2 font-semibold text-slate-600">Requested by</td><td class="px-3 py-2">{{ $lab->requester->name }}, {{ $lab->requested_at->format('d M Y, H:i') }}</td><td class="bg-slate-50 px-3 py-2 font-semibold text-slate-600">Sample</td><td class="px-3 py-2">{{ $lab->collected_at ? $lab->collected_at->format('d M Y, H:i') : 'Not recorded' }}</td></tr>
</table>
@if($lab->clinical_notes)<p class="mb-4 text-sm"><b>Clinical notes:</b> {{ $lab->clinical_notes }}</p>@endif

<table class="rp-table">
    <thead><tr><th>Test</th><th>Result</th><th>Unit</th><th>Normal range</th><th>Flag</th></tr></thead>
    <tbody>
    @foreach($lab->items as $i)
        <tr>
            <td><b>{{ $i->test->name }}</b>@if($i->comment)<span class="block text-[11px] text-slate-500">{{ $i->comment }}</span>@endif</td>
            <td class="{{ $i->isAbnormal() ? 'font-bold' : '' }}">{{ $i->resulted_at ? $i->result_value : 'Pending' }}</td>
            <td>{{ $i->test->unit }}</td>
            <td>{{ $i->test->referenceLabel() ?: '-' }}</td>
            <td class="{{ $i->isAbnormal() ? 'font-bold' : '' }}">{{ $i->flag ? strtoupper($i->flag === 'normal' ? 'Normal' : $i->flag) : '' }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
<p class="mt-3 text-[11px] text-slate-500">Results must be read together with the clinical picture by the school nurse or doctor.</p>

<div class="doc-sign">
    <div>Tested by: {{ $lab->items->pluck('resulter.name')->filter()->unique()->implode(', ') ?: '............................' }}<br>Signature and date</div>
    <div>Reviewed by (nurse / doctor): name, signature, date</div>
</div>
@endsection
