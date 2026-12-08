@extends('layouts.app')
@section('title', 'Follow-ups')

@section('content')
<x-page-header title="Follow-ups" subtitle="Students asked to come back for review. Overdue ones are flagged."/>

<div class="mb-4 flex flex-wrap gap-2 text-sm">
    @foreach(['open' => 'Open', 'overdue' => 'Overdue', 'done' => 'Done'] as $k => $label)
        <a href="{{ route('followups.index', ['show' => $k]) }}" class="rounded-full px-3.5 py-1.5 font-medium transition {{ $filter === $k ? 'bg-brand-600 text-white shadow-brand' : 'bg-white text-slate-600 shadow-card hover:text-slate-900' }}">{{ $label }}</a>
    @endforeach
</div>

<x-card :padded="false">
    @if($visits->isEmpty())
        <x-empty icon="calendar-check" title="No follow-ups here"/>
    @else
        <div class="overflow-x-auto"><table class="tbl">
            <thead><tr><th>Due</th><th>Student</th><th>Original visit</th><th>Instruction</th><th>Guardian</th><th></th></tr></thead>
            <tbody>
            @foreach($visits as $v)
                @php($overdue = ! $v->follow_up_done_at && $v->follow_up_date->lt(today()))
                @php($g = $v->patient->guardians->firstWhere('is_preferred', true) ?? $v->patient->guardians->first())
                <tr>
                    <td><x-badge :tone="$v->follow_up_done_at ? 'green' : ($overdue ? 'red' : ($v->follow_up_date->isToday() ? 'amber' : 'slate'))">{{ $v->follow_up_done_at ? 'Done' : ($v->follow_up_date->isToday() ? 'Today' : $v->follow_up_date->format('d M Y')) }}</x-badge>@if($overdue)<span class="ml-1 text-xs font-semibold text-red-600">{{ $v->follow_up_date->diffInDays(today()) }}d late</span>@endif</td>
                    <td><x-patient-chip :patient="$v->patient"/></td>
                    <td class="text-slate-600">{{ $v->arrived_at->format('d M Y') }} · {{ $v->hiddenFrom(auth()->user()) ? 'Restricted' : $v->complaint }}</td>
                    <td class="max-w-[16rem] truncate text-slate-600">{{ $v->follow_up_notes ?? '–' }}</td>
                    <td>@if($g?->phone)<a href="tel:{{ $g->dialNumber() }}" class="link text-sm">{{ $g->name }} · {{ $g->phone }}</a>@else<span class="text-slate-400">–</span>@endif</td>
                    <td class="text-right"><div class="flex justify-end gap-2">
                        @unless($v->hiddenFrom(auth()->user()))<x-btn :href="route('visits.show', $v)" size="xs" variant="soft">Visit</x-btn>@endunless
                        @unless($v->follow_up_done_at)<form method="POST" action="{{ route('followups.done', $v) }}">@csrf<x-btn type="submit" size="xs" variant="secondary" icon="check">Done</x-btn></form>@endunless
                    </div></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        {{ $visits->links() }}
    @endif
</x-card>
@endsection
