@extends('layouts.app')
@section('title', 'Immunisations')

@section('content')
<x-page-header title="Immunisations" subtitle="Doses given at the clinic, in campaigns, and recorded from cards brought from home.">
    <x-btn :href="route('immunisations.due')" variant="secondary" icon="calendar-clock">Due and overdue</x-btn>
    @can('immunisations.manage')<x-btn :href="route('immunisations.create')" icon="plus">Record a dose</x-btn>@endcan
</x-page-header>

<section class="mb-6">
    <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-400">Coverage of {{ number_format($students) }} active students</h3>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach($coverage as $c)
            @php($v = $c['vaccine'])
            <a href="{{ route('immunisations.due', ['vaccine' => $v->id]) }}" class="block rounded-[var(--radius-card)] bg-white p-5 shadow-card transition hover:-translate-y-0.5 hover:shadow-pop">
                <div class="flex items-start justify-between gap-2"><p class="font-semibold text-slate-900">{{ $v->name }}</p>@unless($v->is_routine)<x-badge>Optional</x-badge>@endunless</div>
                <p class="mt-1 text-xs text-slate-500">{{ $v->doses_required }} dose{{ $v->doses_required > 1 ? 's' : '' }} · {{ $v->disease }}</p>
                <div class="mt-3 flex items-end justify-between"><span class="font-display text-3xl font-bold tabular-nums text-slate-900">{{ $c['pct'] }}<span class="text-lg text-slate-400">%</span></span><span class="text-xs text-slate-500">{{ $c['full'] }} complete · {{ $c['started'] }} started</span></div>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full {{ $c['pct'] >= 80 ? 'bg-emerald-500' : ($c['pct'] >= 50 ? 'bg-amber-500' : 'bg-red-500') }}" style="width: {{ max(2, $c['pct']) }}%"></div></div>
            </a>
        @endforeach
    </div>
</section>

<x-card :padded="false">
    <form method="GET" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-4"><x-field label="Student" name="q" :value="request('q')"/><x-field label="Vaccine" name="vaccine" type="select" :options="$vaccines" :value="request('vaccine')" optionsPlaceholder="All vaccines"/><div class="flex items-end gap-2 sm:col-span-2"><x-btn type="submit" icon="filter">Filter</x-btn><x-btn :href="route('immunisations.index')" variant="secondary">Clear</x-btn></div></form>
    @if($records->isEmpty())<x-empty icon="syringe" title="No immunisations recorded yet"/>@else
    <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>Given</th><th>Student</th><th>Vaccine</th><th>Dose</th><th>Batch</th><th>Source</th><th>Given by</th><th>Next due</th></tr></thead>
        <tbody>@foreach($records as $i)<tr><td class="whitespace-nowrap">{{ $i->given_on->format('d M Y') }}</td><td><x-patient-chip :patient="$i->patient"/></td><td class="font-semibold text-slate-800">{{ $i->vaccine->name }}</td><td>{{ $i->dose_number }}/{{ $i->vaccine->doses_required }}</td><td class="font-mono text-xs">{{ $i->batch_no ?? '–' }}</td><td>{{ \App\Support\Lists::immunisationSources()[$i->source] }}</td><td class="text-slate-600">{{ $i->given_by_name }}</td><td>@if($i->next_due_on)<x-badge :tone="$i->next_due_on->isPast() ? 'red' : 'amber'">{{ $i->next_due_on->format('d M Y') }}</x-badge>@else–@endif</td></tr>@endforeach</tbody>
    </table></div>
    {{ $records->links() }}@endif
</x-card>
@endsection
