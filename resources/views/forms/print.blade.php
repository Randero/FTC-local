@extends('layouts.print')
@section('title', $title)

@section('content')
@php
    $line = '<span class="inline-block h-5 min-w-[8rem] flex-1 border-b border-slate-500 align-bottom"></span>';
    $box = '<span class="inline-block h-4 w-4 border border-slate-600 align-middle"></span>';
@endphp
@php(\App\Support\Verification::describe('Blank clinic form', null, $title))
@include('partials.doc-title', ['title' => $title, 'date' => '____ / ____ / ________'])

@switch($form)
    @case('visit-sheet')
        <div class="space-y-3 text-[12px]">
            <div class="flex gap-4"><div class="flex flex-1 items-end gap-2">Student name {!! $line !!}</div><div class="flex w-40 items-end gap-2">Class {!! $line !!}</div></div>
            <div class="flex gap-4"><div class="flex flex-1 items-end gap-2">Clinic / admission no. {!! $line !!}</div><div class="flex flex-1 items-end gap-2">Arrived (date and time) {!! $line !!}</div></div>
            <div class="flex gap-4"><div class="flex flex-1 items-end gap-2">Sent by {!! $box !!} self {!! $box !!} teacher {!! $box !!} house master {!! $box !!} parent</div><div class="flex items-end gap-2">Priority {!! $box !!} emergency {!! $box !!} urgent {!! $box !!} routine</div></div>
            <div class="flex items-end gap-2">Complaint {!! $line !!}</div>
            <p class="border-b border-slate-400 pt-2 text-[10px] font-bold uppercase tracking-wider text-slate-500">Vital signs</p>
            <table class="w-full border border-slate-400 text-center"><thead><tr class="bg-slate-100 text-[10px] uppercase"><th class="border border-slate-400 py-1">Time</th><th class="border border-slate-400">Temp °C</th><th class="border border-slate-400">BP</th><th class="border border-slate-400">Pulse</th><th class="border border-slate-400">Resp</th><th class="border border-slate-400">SpO₂ %</th><th class="border border-slate-400">Glucose</th><th class="border border-slate-400">Pain /10</th><th class="border border-slate-400">Weight kg</th></tr></thead>
                <tbody>@foreach(range(1, 3) as $r)<tr class="h-7">@foreach(range(1, 9) as $c)<td class="border border-slate-400"></td>@endforeach</tr>@endforeach</tbody></table>
            @foreach(['History of presenting complaint', 'Examination findings', 'Assessment / diagnosis (ICD-10 if known)', 'Tests done (malaria RDT, urinalysis, glucose, pregnancy where policy allows)', 'Treatment given and drugs prescribed (name, dose, frequency, days, quantity)'] as $label)
                <div><p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ $label }}</p><div class="h-12 border-b border-slate-400"></div><div class="h-6 border-b border-slate-400"></div></div>
            @endforeach
            <p class="text-[11px]">Allergy check done {!! $box !!} &nbsp; Outcome: {!! $box !!} back to class {!! $box !!} rest in hostel {!! $box !!} sick bay {!! $box !!} sent home {!! $box !!} referred</p>
            <div class="flex gap-4"><div class="flex flex-1 items-end gap-2">Follow-up date {!! $line !!}</div><div class="flex flex-1 items-end gap-2">Parent informed (how / who) {!! $line !!}</div></div>
            <div class="mt-4 flex gap-8 text-[11px] text-slate-500"><div class="flex-1 border-t border-slate-500 pt-1">Nurse / doctor: name and signature</div><div class="w-40 border-t border-slate-500 pt-1">Time seen</div></div>
        </div>
    @break

    @case('queue-log')
        <table class="w-full border border-slate-400 text-[11px]"><thead><tr class="bg-slate-100 text-[10px] uppercase"><th class="w-8 border border-slate-400 py-1">#</th><th class="w-16 border border-slate-400">Time in</th><th class="border border-slate-400">Student name</th><th class="w-16 border border-slate-400">Class</th><th class="border border-slate-400">Complaint</th><th class="w-24 border border-slate-400">Sent by</th><th class="w-16 border border-slate-400">E / U / R</th><th class="w-16 border border-slate-400">Seen</th></tr></thead>
            <tbody>@foreach(range(1, 24) as $r)<tr class="h-8"><td class="border border-slate-400 text-center text-slate-400">{{ $r }}</td>@foreach(range(1, 7) as $c)<td class="border border-slate-400"></td>@endforeach</tr>@endforeach</tbody></table>
        <p class="mt-2 text-[10px] text-slate-500">E = emergency (seen first), U = urgent, R = routine. Date: ____________________</p>
    @break

    @case('medication-chart')
        <div class="mb-3 flex gap-4 text-[12px]"><div class="flex flex-1 items-end gap-2">Student {!! $line !!}</div><div class="flex w-40 items-end gap-2">Class {!! $line !!}</div><div class="flex w-48 items-end gap-2">Allergies {!! $line !!}</div></div>
        <table class="w-full border border-slate-400 text-[11px]"><thead><tr class="bg-slate-100 text-[10px] uppercase"><th class="border border-slate-400 py-1">Medicine and strength</th><th class="border border-slate-400">Dose / route</th><th class="border border-slate-400">Times</th>@foreach(range(1, 5) as $d)<th class="w-16 border border-slate-400">Day {{ $d }}<br>date ___</th>@endforeach</tr></thead>
            <tbody>@foreach(range(1, 8) as $r)<tr class="h-10"><td class="border border-slate-400"></td><td class="border border-slate-400"></td><td class="border border-slate-400"></td>@foreach(range(1, 5) as $d)<td class="border border-slate-400"></td>@endforeach</tr>@endforeach</tbody></table>
        <p class="mt-2 text-[10px] text-slate-500">Write G (given), M (missed) or R (refused) with your initials. Give the reason for M or R on the back.</p>
    @break

    @case('observation-chart')
        <div class="mb-3 flex gap-4 text-[12px]"><div class="flex flex-1 items-end gap-2">Student {!! $line !!}</div><div class="flex w-32 items-end gap-2">Bed {!! $line !!}</div><div class="flex w-44 items-end gap-2">Admitted {!! $line !!}</div></div>
        <table class="w-full border border-slate-400 text-center text-[11px]"><thead><tr class="bg-slate-100 text-[10px] uppercase"><th class="border border-slate-400 py-1">Date / time</th><th class="border border-slate-400">Temp</th><th class="border border-slate-400">BP</th><th class="border border-slate-400">Pulse</th><th class="border border-slate-400">Resp</th><th class="border border-slate-400">SpO₂</th><th class="border border-slate-400">Pain</th><th class="border border-slate-400">Meal</th><th class="border border-slate-400">Fluids mL</th><th class="border border-slate-400">Nurse note and initials</th></tr></thead>
            <tbody>@foreach(range(1, 14) as $r)<tr class="h-8">@foreach(range(1, 10) as $c)<td class="border border-slate-400"></td>@endforeach</tr>@endforeach</tbody></table>
        <div class="mt-3 grid grid-cols-2 gap-4 text-[11px]"><div><p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Shift handover notes</p><div class="h-16 border border-slate-400"></div></div><div><p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Discharge summary and outcome</p><div class="h-16 border border-slate-400"></div></div></div>
    @break

    @case('excuse-slip')
        @foreach(range(1, 2) as $copy)
            <div class="mb-8 rounded-lg border border-dashed border-slate-500 p-5 text-[13px] {{ $copy === 2 ? 'break-inside-avoid' : '' }}">
                <p class="mb-3 text-center text-sm font-extrabold uppercase tracking-widest">Excuse slip</p>
                <p class="mb-2">To: the class teacher / house master / games master</p>
                <div class="mb-2 flex items-end gap-2">Please excuse {!! $line !!} of class {!! $line !!}</div>
                <p class="mb-2">from {!! $box !!} class {!! $box !!} sports {!! $box !!} prep {!! $box !!} all activities, from ______ / ______ / ______ to ______ / ______ / ______. The student was seen at the school clinic.</p>
                <div class="mt-6 flex gap-8 text-[11px] text-slate-500"><div class="flex-1 border-t border-slate-500 pt-1">Nurse / doctor: name, signature, date</div><div class="flex-1 border-t border-slate-500 pt-1">Received by (teacher)</div></div>
            </div>
        @endforeach
    @break

    @case('referral-letter')
        <div class="space-y-3 text-[12px]">
            <div class="flex gap-4"><div class="flex flex-1 items-end gap-2">To (hospital / doctor) {!! $line !!}</div><div class="flex w-44 items-end gap-2">Date {!! $line !!}</div></div>
            <div class="flex gap-4"><div class="flex flex-1 items-end gap-2">Re: student {!! $line !!}</div><div class="flex w-24 items-end gap-2">Age {!! $line !!}</div><div class="flex w-32 items-end gap-2">Class {!! $line !!}</div></div>
            <div class="flex gap-4"><div class="flex flex-1 items-end gap-2">Blood group / genotype {!! $line !!}</div><div class="flex flex-1 items-end gap-2">Weight {!! $line !!}</div><div class="flex flex-1 items-end gap-2 font-semibold text-red-700">Allergies {!! $line !!}</div></div>
            <p>Urgency: {!! $box !!} routine &nbsp; {!! $box !!} urgent &nbsp; {!! $box !!} emergency</p>
            @foreach(['Reason for referral', 'Clinical findings and vital signs', 'Treatment already given (drugs, doses, times)'] as $label)
                <div><p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ $label }}</p><div class="h-14 border-b border-slate-400"></div><div class="h-6 border-b border-slate-400"></div></div>
            @endforeach
            <div class="flex gap-4"><div class="flex flex-1 items-end gap-2">Escort {!! $line !!}</div><div class="flex flex-1 items-end gap-2">Transport {!! $line !!}</div></div>
            <div class="flex gap-4"><div class="flex flex-1 items-end gap-2">Parent / guardian informed (name, phone, time) {!! $line !!}</div></div>
            <p class="mt-4">Please send back your diagnosis, treatment and follow-up. Thank you.</p>
            <div class="mt-6 flex gap-8 text-[11px] text-slate-500"><div class="flex-1 border-t border-slate-500 pt-1">Referring nurse / doctor: name, signature, stamp</div><div class="flex-1 border-t border-slate-500 pt-1">Receiving doctor: name, signature, date</div></div>
        </div>
    @break

    @case('incident-report')
        <div class="space-y-3 text-[12px]">
            <div class="flex gap-4"><div class="flex flex-1 items-end gap-2">Student {!! $line !!}</div><div class="flex w-32 items-end gap-2">Class {!! $line !!}</div></div>
            <div class="flex gap-4"><div class="flex flex-1 items-end gap-2">Date and time {!! $line !!}</div><div class="flex flex-1 items-end gap-2">Location {!! $line !!}</div><div class="flex flex-1 items-end gap-2">Activity {!! $line !!}</div></div>
            <p>Type: {!! $box !!} sports injury &nbsp; {!! $box !!} fight &nbsp; {!! $box !!} fall &nbsp; {!! $box !!} burn &nbsp; {!! $box !!} other &nbsp;&nbsp;&nbsp; Severity: {!! $box !!} minor &nbsp; {!! $box !!} moderate &nbsp; {!! $box !!} serious</p>
            @foreach(['What happened', 'Witnesses (names)', 'Action taken and first aid given'] as $label)
                <div><p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ $label }}</p><div class="h-14 border-b border-slate-400"></div><div class="h-6 border-b border-slate-400"></div></div>
            @endforeach
            <div class="mt-6 flex gap-8 text-[11px] text-slate-500"><div class="flex-1 border-t border-slate-500 pt-1">Reported by: name and signature</div><div class="flex-1 border-t border-slate-500 pt-1">Principal / vice principal</div></div>
        </div>
    @break
@endswitch
@endsection
