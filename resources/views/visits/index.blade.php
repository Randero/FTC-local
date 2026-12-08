@extends('layouts.app')
@section('title', 'Visit register')

@section('content')
@php($isToday = $from === $to && $from === today()->toDateString())
<x-page-header :title="$isToday ? 'Daily clinic register' : 'Visit register'" :subtitle="$isToday ? 'Every student seen today, with complaint, treatment and outcome.' : \Carbon\Carbon::parse($from)->format('d M Y').' to '.\Carbon\Carbon::parse($to)->format('d M Y')">
    <x-btn variant="secondary" icon="printer" onclick="window.print()">Print</x-btn>
    @can('reports.view')<x-btn :href="route('reports.show', ['report' => 'daily-register', 'from' => $from, 'to' => $to])" variant="secondary" icon="file-spreadsheet">Export</x-btn>@endcan
    @can('visits.create')<x-btn :href="route('visits.create')" icon="plus">Sign in a student</x-btn>@endcan
</x-page-header>

<x-card :padded="false">
    <form method="GET" class="no-print grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-7">
        <x-field label="From" name="from" type="date" :value="$from"/>
        <x-field label="To" name="to" type="date" :value="$to"/>
        <x-field label="Class" name="class" type="select" :options="$classes" :value="request('class')" optionsPlaceholder="All classes"/>
        <x-field label="Status" name="status" type="select" :options="\App\Support\Lists::visitStatuses()" :value="request('status')" optionsPlaceholder="Any status"/>
        <x-field label="Outcome" name="outcome" type="select" :options="\App\Support\Lists::outcomes()" :value="request('outcome')" optionsPlaceholder="Any outcome"/>
        <x-field label="Search" name="q" :value="request('q')" placeholder="Student or complaint"/>
        <div class="flex items-end gap-2"><x-btn type="submit" icon="filter" class="flex-1">Filter</x-btn><x-btn :href="route('visits.index')" variant="secondary">Today</x-btn></div>
    </form>

    @if($visits->isEmpty())
        <x-empty icon="clipboard-list" title="No visits in this period"/>
    @else
        <div class="overflow-x-auto">
            <table class="tbl">
                <thead><tr><th>Time</th><th>Student</th><th>Complaint</th><th>Diagnosis</th><th>Priority</th><th>Outcome</th><th>Seen by</th><th class="no-print"></th></tr></thead>
                <tbody>
                @foreach($visits as $v)
                    @php($hidden = $v->hiddenFrom($user))
                    <tr>
                        <td class="whitespace-nowrap tabular-nums text-slate-600">{{ $v->arrived_at->format($isToday ? 'H:i' : 'd M, H:i') }}</td>
                        <td><x-patient-chip :patient="$v->patient"/></td>
                        <td class="max-w-[14rem] truncate">{{ $hidden ? 'Restricted visit' : $v->complaint }}</td>
                        <td class="max-w-[14rem] truncate text-slate-600">{{ $hidden ? '–' : ($v->primary_diagnosis ?? '–') }}</td>
                        <td><x-badge :tone="\App\Support\Lists::tone($v->priority)" dot>{{ ucfirst($v->priority) }}</x-badge></td>
                        <td>@if($v->outcome)<x-badge :tone="$v->outcome === 'referred' ? 'red' : ($v->outcome === 'admitted' ? 'violet' : 'green')">{{ $v->outcome_label }}</x-badge>@else<x-badge :tone="\App\Support\Lists::tone($v->status)">{{ \App\Support\Lists::visitStatuses()[$v->status] }}</x-badge>@endif</td>
                        <td class="text-slate-600">{{ $v->attendedBy?->name ?? '–' }}</td>
                        <td class="no-print text-right">@unless($hidden)<x-btn :href="route('visits.show', $v)" size="xs" variant="soft">Open</x-btn>@endunless</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $visits->links() }}
    @endif
</x-card>
@endsection
