@extends('layouts.app')
@section('title', $report['title'])

@section('content')
@php($q = request()->query())
<x-page-header :title="$report['title']" :subtitle="$report['period'].($report['anonymised'] ? ' · anonymised summary' : '')" :back="[route('reports.index'), 'All reports']">
    <x-btn :href="route('reports.show', array_merge($q, ['report' => $key, 'print' => 1]))" variant="secondary" icon="printer" target="_blank">Print on letterhead</x-btn>
    @can('reports.export')
        <x-btn :href="route('reports.export', array_merge($q, ['report' => $key, 'format' => 'pdf']))" variant="secondary" icon="file-text">PDF</x-btn>
        <x-btn :href="route('reports.export', array_merge($q, ['report' => $key, 'format' => 'xlsx']))" variant="secondary" icon="file-spreadsheet">Excel</x-btn>
    @endcan
</x-page-header>

<x-card class="no-print mb-6">
    <form method="GET" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-8">
        <x-field label="From" name="from" type="date" :value="$f['from']->format('Y-m-d')"/>
        <x-field label="To" name="to" type="date" :value="$f['to']->format('Y-m-d')"/>
        <x-field label="Term" name="term" type="select" :options="$terms" :value="$f['term']" optionsPlaceholder="Custom dates"/>
        <x-field label="Class" name="class" type="select" :options="$classes" :value="$f['class']" optionsPlaceholder="All classes"/>
        <x-field label="Gender" name="gender" type="select" :options="['male' => 'Male', 'female' => 'Female']" :value="$f['gender']" optionsPlaceholder="All"/>
        <x-field label="Hostel" name="hostel" type="select" :options="$hostels" :value="$f['hostel']" optionsPlaceholder="All"/>
        @if($key === 'morbidity')<x-field label="Group by" name="period" type="select" :options="['month' => 'Month', 'week' => 'Week']" :value="$f['period']"/>@endif
        @if($key === 'frequent-visitors')<x-field label="Visits at least" name="threshold" type="number" min="2" :value="$f['threshold']"/>@endif
        <div class="flex items-end gap-2"><x-btn type="submit" icon="filter" class="flex-1">Apply</x-btn></div>
    </form>
</x-card>

@include('reports._body', ['printing' => false])
@endsection
