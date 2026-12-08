@extends('layouts.print')
@section('title', 'Excuse slip '.$slip->slip_no)

@section('content')
@php($p = $slip->patient)
@php(\App\Support\Verification::describe('Excuse slip', $slip->slip_no, 'Excuse slip', \App\Support\Verification::mask($p->full_name).' · '.$p->class_label, 'Excused from '.(\App\Support\Lists::excuseTypes()[$slip->type] ?? $slip->type).': '.$slip->from_date->format('d M Y').($slip->to_date->ne($slip->from_date) ? ' to '.$slip->to_date->format('d M Y') : ''), [$slip->type, $slip->from_date, $slip->to_date, $slip->reason]))
@include('partials.doc-title', ['title' => 'Excuse Slip', 'subtitle' => 'Medical excuse issued by the school clinic', 'ref' => $slip->slip_no, 'date' => $slip->created_at->format('d F Y')])

<p class="mb-1 text-sm">To: <b>The Class Teacher / House Master / Games Master</b></p>
<p class="mb-5 text-sm leading-relaxed">Please excuse the student named below from the activity stated for the period given. The student was seen at the school clinic.</p>

<table class="mb-6 w-full border border-slate-300 text-sm">
    @foreach([['Student', $p->full_name], ['Class', $p->class_label], ['Admission no.', $p->admission_no ?? '–'], ['House', $p->house?->name ?? '–'], ['Excused from', \App\Support\Lists::excuseTypes()[$slip->type]], ['Period', $slip->from_date->format('l, d F Y').($slip->to_date->ne($slip->from_date) ? ' to '.$slip->to_date->format('l, d F Y') : '')], ['Reason', $slip->reason]] as [$k, $v])
        <tr class="border-b border-slate-200"><td class="w-40 bg-slate-50 px-3 py-2 font-semibold text-slate-600">{{ $k }}</td><td class="px-3 py-2 font-medium">{{ $v }}</td></tr>
    @endforeach
</table>

<div class="doc-sign">
    <div><b class="text-slate-800">{{ $slip->issuer?->name }}</b><br>{{ $slip->issuer?->role?->name }}, {{ \App\Support\Brand::name() }}<br>Signature and stamp</div>
    <div>Received by (teacher): name, signature, date</div>
</div>
<p class="mt-8 text-center text-[11px] italic text-slate-500">Valid only for the dates shown. For medical advice please contact the school clinic.</p>
@endsection
