@extends('layouts.print')
@section('title', 'Incident report '.$incident->incident_no)

@section('content')
@php(\App\Support\Verification::describe('Injury / incident report', $incident->incident_no, 'Injury / incident report', \App\Support\Verification::mask($incident->patient?->full_name).($incident->patient ? ' · '.$incident->patient->class_label : ''), ucfirst($incident->severity).' incident on '.$incident->occurred_at->format('d M Y').' at '.$incident->location, [$incident->description, $incident->action_taken, $incident->severity]))
@include('partials.doc-title', ['title' => 'Injury / Incident Report', 'subtitle' => 'Confidential school health record', 'ref' => $incident->incident_no, 'date' => $incident->occurred_at->format('d F Y')])
<table class="mb-5 w-full border border-slate-300 text-sm">
    @foreach([
        ['Student', $incident->patient?->full_name ?? 'Not specified'], ['Class', $incident->patient?->class_label ?? '–'],
        ['Date and time', $incident->occurred_at->format('l, d F Y, H:i')], ['Type', \App\Support\Lists::incidentTypes()[$incident->type]],
        ['Location', $incident->location], ['Activity', $incident->activity ?? '–'], ['Severity', ucfirst($incident->severity)],
    ] as [$k, $v])
        <tr class="border-b border-slate-200"><td class="w-40 bg-slate-50 px-3 py-2 font-semibold text-slate-600">{{ $k }}</td><td class="px-3 py-2">{{ $v }}</td></tr>
    @endforeach
</table>
@foreach(['Description' => $incident->description, 'Witnesses' => $incident->witnesses, 'Action taken' => $incident->action_taken] as $title => $body)
    <h3 class="doc-h3">{{ $title }}</h3>
    <p class="mb-5 whitespace-pre-line text-sm">{{ $body ?: 'None recorded' }}</p>
@endforeach
<div class="doc-sign">
    <div>Reported by: {{ $incident->reporter?->name }}, signature and date</div>
    <div>Principal / vice principal: signature and date</div>
</div>
@endsection
