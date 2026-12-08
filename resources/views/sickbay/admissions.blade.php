@extends('layouts.app')
@section('title', 'Sick bay admissions')

@section('content')
<x-page-header title="Sick bay admissions" subtitle="Every admission with length of stay and outcome."/>
<x-card :padded="false">
    <form method="GET" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-5">
        <x-field label="Student" name="q" :value="request('q')"/>
        <x-field label="Status" name="status" type="select" :options="['admitted' => 'Currently admitted', 'discharged' => 'Discharged']" :value="request('status')" optionsPlaceholder="Any"/>
        <x-field label="From" name="from" type="date" :value="request('from')"/><x-field label="To" name="to" type="date" :value="request('to')"/>
        <div class="flex items-end gap-2"><x-btn type="submit" icon="filter" class="flex-1">Filter</x-btn><x-btn :href="route('sickbay.admissions')" variant="secondary">Clear</x-btn></div>
    </form>
    @if($admissions->isEmpty())<x-empty icon="bed-double" title="No admissions found"/>@else
    <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>Admission</th><th>Student</th><th>Bed</th><th>Admitted</th><th>Reason</th><th>Stay</th><th>Outcome</th><th></th></tr></thead>
        <tbody>
        @foreach($admissions as $a)
            <tr><td class="font-mono text-xs">{{ $a->admission_no }}</td><td><x-patient-chip :patient="$a->patient"/></td><td>{{ $a->bed ? $a->bed->ward->name.' '.$a->bed->label : '–' }}</td><td class="whitespace-nowrap">{{ $a->admitted_at->format('d M, H:i') }}</td>
                <td class="max-w-[16rem] truncate text-slate-600">{{ $a->reason }}</td><td>{{ $a->lengthLabel() }}</td>
                <td>@if($a->isActive())<x-badge tone="violet" dot>Admitted</x-badge>@else<x-badge tone="green">{{ \App\Support\Lists::dischargeOutcomes()[$a->discharge_outcome] ?? 'Discharged' }}</x-badge>@endif</td>
                <td class="text-right"><x-btn :href="route('sickbay.show', $a)" size="xs" variant="soft">Open</x-btn></td></tr>
        @endforeach
        </tbody>
    </table></div>
    {{ $admissions->links() }}@endif
</x-card>
@endsection
