@extends('layouts.print')
@section('title', $report['title'])

@section('content')
@php(\App\Support\Verification::describe('Report', null, $report['title'], null, $report['period'], collect($report['sections'])->map(fn ($s) => [$s['title'], $s['rows']])->all()))
@php($filters = collect([$f['class'] ? ($classes[$f['class']] ?? null) : null, $f['gender'] ? ucfirst($f['gender']) : null, $f['hostel'] ? ($hostels[$f['hostel']] ?? null) : null])->filter()->implode(', '))
@include('partials.doc-title', [
    'title' => $report['title'],
    'subtitle' => $report['period'].($filters ? ' · '.$filters : '').($report['anonymised'] ? ' · anonymised summary, no names or clinical notes' : ''),
])
@include('reports._print_body')
@endsection
