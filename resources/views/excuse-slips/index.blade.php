@extends('layouts.app')
@section('title', 'Excuse slips')

@section('content')
<x-page-header title="Excuse slips" subtitle="Notes excusing students from class, sports or prep. Teachers see the dates, never the diagnosis."/>

<div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
    @foreach(['current' => 'In force today', 'all' => 'All'] as $k => $l)
        <a href="{{ route('excuse-slips.index', ['show' => $k]) }}" class="rounded-full px-3.5 py-1.5 font-medium transition {{ $filter === $k ? 'bg-brand-600 text-white shadow-brand' : 'bg-white text-slate-600 shadow-card hover:text-slate-900' }}">{{ $l }}</a>
    @endforeach
    <form method="GET" class="ml-auto"><input type="hidden" name="show" value="{{ $filter }}"><div class="relative"><x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"/><input name="q" value="{{ request('q') }}" placeholder="Search student" class="input !w-56 !py-2 !pl-9"></div></form>
</div>

<x-card :padded="false">
    @if($slips->isEmpty())
        <x-empty icon="file-text" title="No excuse slips"/>
    @else
        <div class="overflow-x-auto"><table class="tbl">
            <thead><tr><th>Slip</th><th>Student</th><th>Excused from</th><th>Dates</th><th>Issued by</th><th></th></tr></thead>
            <tbody>
            @foreach($slips as $s)
                <tr>
                    <td class="font-mono text-xs">{{ $s->slip_no }}</td>
                    <td><x-patient-chip :patient="$s->patient"/></td>
                    <td>{{ \App\Support\Lists::excuseTypes()[$s->type] }}</td>
                    <td>{{ $s->from_date->format('d M') }} – {{ $s->to_date->format('d M Y') }} @if($s->isActiveOn())<x-badge tone="green" dot>In force</x-badge>@endif</td>
                    <td class="text-slate-600">{{ $s->issuer?->name }}</td>
                    <td class="text-right"><div class="flex justify-end gap-2"><x-btn :href="route('excuse-slips.print', $s)" size="xs" variant="soft" icon="printer">Print</x-btn>
                        <form method="POST" action="{{ route('excuse-slips.destroy', $s) }}" data-confirm="Withdraw this excuse slip?" data-confirm-label="Withdraw">@csrf @method('DELETE')<button class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Withdraw"><x-icon name="trash-2" class="h-4 w-4"/></button></form></div></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        {{ $slips->links() }}
    @endif
</x-card>
@endsection
