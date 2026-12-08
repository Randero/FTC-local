@extends('layouts.app')
@section('title', 'Stock-take')

@section('content')
<x-page-header title="Stock-take" subtitle="Count what is physically on the shelf and compare it with the system. Variances are posted when you finalise."/>

<div class="grid gap-6 lg:grid-cols-[1fr_1.6fr]">
    <x-section title="Start a stock-take" icon="clipboard-check">
        @if($hasDraft)<x-alert tone="warning" class="mb-4">A stock-take is still open. Finish it before starting another, otherwise counts will disagree.</x-alert>@endif
        <form method="POST" action="{{ route('stocktakes.store') }}" class="space-y-4">@csrf
            <x-field label="Title" name="title" :value="'Stock-take '.now()->format('F Y')" required/>
            <x-field label="Count date" name="counted_on" type="date" :value="today()->toDateString()" required/>
            <x-field label="Notes" name="notes" type="textarea" :rows="2"/>
            <x-btn type="submit" icon="play" class="w-full" :disabled="$hasDraft">Start counting</x-btn>
            <p class="text-xs text-slate-500">A list of every batch with stock is created. You enter the quantity you count; nothing changes until you finalise.</p>
        </form>
    </x-section>

    <x-card :padded="false">
        <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-semibold text-slate-900">Previous counts</h3></div>
        @if($stocktakes->isEmpty())
            <x-empty icon="clipboard-check" title="No stock-takes yet"/>
        @else
            <table class="tbl">
                <thead><tr><th>Reference</th><th>Title</th><th>Date</th><th class="text-right">Lines</th><th>Status</th><th></th></tr></thead>
                <tbody>@foreach($stocktakes as $s)
                    <tr><td class="font-mono text-xs font-semibold">{{ $s->reference }}</td><td class="font-medium text-slate-800">{{ $s->title }}</td><td>{{ $s->counted_on->format('d M Y') }}</td><td class="text-right tabular-nums">{{ $s->lines_count }}</td>
                        <td><x-badge :tone="$s->isFinal() ? 'green' : 'amber'" dot>{{ $s->isFinal() ? 'Finalised' : 'In progress' }}</x-badge></td><td class="text-right"><x-btn :href="route('stocktakes.show', $s)" size="xs" variant="soft">{{ $s->isFinal() ? 'Report' : 'Continue' }}</x-btn></td></tr>
                @endforeach</tbody>
            </table>
            {{ $stocktakes->links() }}
        @endif
    </x-card>
</div>
@endsection
