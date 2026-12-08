@extends('layouts.app')
@section('title', 'Due and overdue immunisations')

@section('content')
<x-page-header title="Due and overdue" subtitle="Students who still need a dose of the chosen vaccine." :back="[route('immunisations.index'), 'Immunisations']">
    <x-btn variant="secondary" icon="printer" onclick="window.print()">Print list</x-btn>
</x-page-header>

@if(! $vaccine)
    <x-card><x-empty icon="syringe" title="No vaccines are set up">Add vaccines under Administration › Master lists.</x-empty></x-card>
@else
<form method="GET" class="no-print mb-5 flex flex-wrap items-end gap-3">
    <div class="w-64"><x-field label="Vaccine" name="vaccine" type="select" :options="$vaccines->pluck('name', 'id')->all()" :value="$vaccine->id"/></div>
    <div class="w-44"><x-field label="Class" name="class" type="select" :options="$classes" :value="request('class')" optionsPlaceholder="All classes"/></div>
    <label class="flex items-center gap-2 pb-2.5 text-sm text-slate-600"><input type="checkbox" name="all" value="1" @checked(request()->boolean('all')) class="h-4 w-4 rounded border-slate-300 text-brand-600"> Include not yet due</label>
    <x-btn type="submit" icon="filter">Show</x-btn>
</form>

<section class="mb-5 grid gap-4 sm:grid-cols-3">
    <x-stat icon="calendar-x" tone="red" label="Overdue" :value="$counts['overdue']" hint="Next dose date has passed"/>
    <x-stat icon="calendar-clock" tone="amber" label="Due within 30 days" :value="$counts['due']"/>
    <x-stat icon="circle-dashed" tone="blue" label="Not started" :value="$counts['not_started']" hint="No dose recorded"/>
</section>

<x-card :padded="false">
    @if($rows->isEmpty())<x-empty icon="circle-check" title="Nobody needs a dose of {{ $vaccine->name }} right now"/>@else
    <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>Student</th><th>Class</th><th>Doses</th><th>Last dose</th><th>Next due</th><th>Status</th><th>Guardian</th><th class="no-print"></th></tr></thead>
        <tbody>
        @foreach($rows as $r)
            @php($p = $r['patient'])
            @php($g = $p->guardians->firstWhere('is_preferred', true) ?? $p->guardians->first())
            <tr><td><x-patient-chip :patient="$p"/></td><td>{{ $p->class_label }}</td><td class="tabular-nums">{{ $r['doses'] }}/{{ $vaccine->doses_required }}</td><td>{{ $r['last']?->format('d M Y') ?? '–' }}</td><td>{{ $r['next']?->format('d M Y') ?? '–' }}</td>
                <td>@if($r['status'] === 'overdue')<x-badge tone="red" dot>Overdue</x-badge>@elseif($r['status'] === 'due')<x-badge tone="amber" dot>Due soon</x-badge>@elseif($r['status'] === 'not_started')<x-badge tone="blue" dot>Not started</x-badge>@else<x-badge>In progress</x-badge>@endif</td>
                <td>@if($g?->phone)<a href="tel:{{ $g->dialNumber() }}" class="link text-sm">{{ $g->name }} · {{ $g->phone }}</a>@else–@endif</td>
                <td class="no-print text-right">@can('immunisations.manage')<x-btn :href="route('immunisations.create', ['patient' => $p->id])" size="xs" variant="soft" icon="syringe">Record</x-btn>@endcan</td></tr>
        @endforeach
        </tbody>
    </table></div>@endif
</x-card>
@endif
@endsection
