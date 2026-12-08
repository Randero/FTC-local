@extends('layouts.app')
@section('title', 'Stock overview')

@section('content')
@php
    $stock = request('stock');
@endphp
<x-page-header title="Stock overview" subtitle="Drugs, consumables and equipment with live balances. Expired and quarantined batches are not counted as usable.">
    @can('pharmacy.requisitions')<x-btn :href="route('requisitions.create', ['from' => 'low'])" variant="secondary" icon="clipboard-list">Request low items</x-btn>@endcan
    @can('pharmacy.receive')<x-btn :href="route('receipts.create')" variant="secondary" icon="package-plus">Receive stock</x-btn>@endcan
    @can('pharmacy.catalogue')<x-btn :href="route('items.create')" icon="plus">Add item</x-btn>@endcan
</x-page-header>

<section class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat icon="package" tone="blue" label="Catalogue items" :value="$counts['all']" :href="route('items.index')"/>
    <x-stat icon="package-minus" tone="amber" label="Below reorder level" :value="$counts['low']" :href="route('items.index', ['stock' => 'low'])"/>
    <x-stat icon="package-x" tone="red" label="Out of stock" :value="$counts['out']" :href="route('items.index', ['stock' => 'out'])"/>
    <x-stat icon="banknote" tone="green" label="Stock value" :value="'₦'.number_format($value)" hint="At cost price"/>
</section>

<x-card :padded="false">
    <form method="GET" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-6">
        <div class="relative lg:col-span-2"><x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"/><input name="q" value="{{ request('q') }}" placeholder="Name, brand, category, class…" class="input !pl-10"></div>
        <x-field name="type" type="select" :options="\App\Support\Lists::itemTypes()" :value="request('type')" optionsPlaceholder="All types"/>
        <x-field name="category" type="select" :options="$categories->combine($categories)->all()" :value="request('category')" optionsPlaceholder="All categories"/>
        <x-field name="stock" type="select" :options="['low' => 'Below reorder level', 'out' => 'Out of stock', 'expiring' => 'Expiring within 90 days', 'ok' => 'Well stocked']" :value="$stock" optionsPlaceholder="Any stock level"/>
        <div class="flex gap-2"><x-btn type="submit" icon="filter" class="flex-1">Filter</x-btn><x-btn :href="route('items.index')" variant="secondary">Clear</x-btn></div>
    </form>

    @if($items->isEmpty())
        <x-empty icon="package-search" title="No items match"/>
    @else
        <div class="overflow-x-auto"><table class="tbl">
            <thead><tr><th>Item</th><th>Type</th><th>Category</th><th class="text-right">Usable stock</th><th class="text-right">Reorder at</th><th>Next expiry</th><th class="text-right">Value</th><th></th></tr></thead>
            <tbody>
            @foreach($items as $i)
                @php
                    $usable = $i->usableQty(); $low = $i->reorder_level > 0 && $usable <= $i->reorder_level;
                    $exp = $i->next_expiry ? \Carbon\Carbon::parse($i->next_expiry) : null;
                    $days = $exp ? (int) today()->diffInDays($exp, false) : null;
                    $pct = $i->reorder_level > 0 ? min(100, ($usable / ($i->reorder_level * 2)) * 100) : 100;
                @endphp
                <tr>
                    <td><a href="{{ route('items.show', $i) }}" class="font-semibold text-slate-800 hover:text-brand-600">{{ $i->display_name }}</a>@if($i->brand_name)<span class="block text-xs text-slate-500">{{ $i->brand_name }}</span>@endif @unless($i->is_active)<x-badge>Inactive</x-badge>@endunless</td>
                    <td><x-badge :tone="$i->type === 'drug' ? 'blue' : ($i->type === 'consumable' ? 'teal' : 'slate')">{{ ucfirst($i->type) }}</x-badge></td>
                    <td class="text-slate-600">{{ $i->category ?? '–' }}</td>
                    <td class="min-w-[9rem] text-right">
                        <b class="tabular-nums {{ $usable <= 0 && $i->reorder_level > 0 ? 'text-red-600' : ($low ? 'text-amber-600' : 'text-slate-800') }}">{{ rtrim(rtrim(number_format($usable, 2), '0'), '.') }}</b> <span class="text-xs text-slate-400">{{ $i->unit }}</span>
                        @if($i->reorder_level > 0)<div class="ml-auto mt-1 h-1.5 w-24 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full {{ $usable <= 0 ? 'bg-red-500' : ($low ? 'bg-amber-500' : 'bg-emerald-500') }}" style="width: {{ max(3, $pct) }}%"></div></div>@endif
                    </td>
                    <td class="text-right tabular-nums text-slate-500">{{ $i->reorder_level > 0 ? rtrim(rtrim(number_format($i->reorder_level, 2), '0'), '.') : '–' }}</td>
                    <td>@if($exp)<x-badge :tone="$days < 0 ? 'red' : ($days <= 30 ? 'red' : ($days <= 90 ? 'amber' : 'slate'))">{{ $days < 0 ? 'Expired' : $exp->format('d M Y') }}</x-badge>@else<span class="text-slate-400">–</span>@endif</td>
                    <td class="text-right tabular-nums text-slate-600">₦{{ number_format($usable * $i->unit_cost) }}</td>
                    <td class="text-right"><x-btn :href="route('items.show', $i)" size="xs" variant="soft">Open</x-btn></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        {{ $items->links() }}
    @endif
</x-card>
@endsection
