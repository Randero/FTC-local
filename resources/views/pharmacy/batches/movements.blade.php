@extends('layouts.app')
@section('title', 'Stock movements')

@section('content')
<x-page-header title="Stock movements" subtitle="Every receipt, dispensing, adjustment and write-off, with the user who made it."/>

<x-card :padded="false">
    <form method="GET" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-5">
        <x-field label="Item" name="item" type="select" :options="$items" :value="request('item')" optionsPlaceholder="All items"/>
        <x-field label="Type" name="type" type="select" :options="\App\Support\Lists::movementTypes()" :value="request('type')" optionsPlaceholder="All types"/>
        <x-field label="From" name="from" type="date" :value="request('from')"/>
        <x-field label="To" name="to" type="date" :value="request('to')"/>
        <div class="flex items-end gap-2"><x-btn type="submit" icon="filter" class="flex-1">Filter</x-btn><x-btn :href="route('movements.index')" variant="secondary">Clear</x-btn></div>
    </form>
    <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>When</th><th>Item</th><th>Type</th><th class="text-right">Quantity</th><th class="text-right">Balance after</th><th>Batch</th><th>Reason</th><th>By</th></tr></thead>
        <tbody>
        @forelse($movements as $m)
            <tr>
                <td class="whitespace-nowrap text-slate-600">{{ $m->created_at->format('d M Y, H:i') }}</td>
                <td><a href="{{ route('items.show', $m->item_id) }}" class="font-semibold text-slate-800 hover:text-brand-600">{{ $m->item->display_name }}</a></td>
                <td><x-badge :tone="$m->quantity > 0 ? 'green' : ($m->type === 'dispensed' ? 'blue' : 'amber')">{{ \App\Support\Lists::movementTypes()[$m->type] ?? $m->type }}</x-badge></td>
                <td class="text-right font-semibold tabular-nums {{ $m->quantity > 0 ? 'text-emerald-600' : 'text-slate-700' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($m->quantity, 2), '0'), '.') }}</td>
                <td class="text-right tabular-nums text-slate-500">{{ rtrim(rtrim(number_format($m->balance_after ?? 0, 2), '0'), '.') }}</td>
                <td class="font-mono text-xs">{{ $m->batch?->batch_no ?? '–' }}</td>
                <td class="max-w-[18rem] truncate text-slate-600">{{ $m->reason ?? '–' }}</td>
                <td class="text-slate-500">{{ $m->user?->name }}</td>
            </tr>
        @empty
            <tr><td colspan="8"><x-empty icon="arrow-left-right" title="No movements match"/></td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $movements->links() }}
</x-card>
@endsection
