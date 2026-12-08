@extends('layouts.app')
@section('title', $item->generic_name)

@section('content')
@php($canAdjust = auth()->user()->can('pharmacy.adjust'))
<x-page-header :title="$item->display_name" :subtitle="collect([$item->brand_name, ucfirst($item->type), $item->category])->filter()->implode(' · ')" :back="[route('items.index'), 'Stock overview']">
    @can('pharmacy.receive')<x-btn :href="route('receipts.create', ['item' => $item->id])" variant="secondary" icon="package-plus">Receive</x-btn>@endcan
    @can('pharmacy.requisitions')<x-btn :href="route('requisitions.create', ['item' => $item->id])" variant="secondary" icon="clipboard-list">Request</x-btn>@endcan
    @can('pharmacy.catalogue')<x-btn :href="route('items.edit', $item)" icon="pencil">Edit</x-btn>@endcan
</x-page-header>

<section class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat icon="package-check" :tone="$usable <= 0 ? 'red' : ($usable <= $item->reorder_level ? 'amber' : 'green')" label="Usable stock" :value="rtrim(rtrim(number_format($usable, 2), '0'), '.').' '.$item->unit" :hint="$item->reorder_level > 0 ? 'Reorder at '.rtrim(rtrim(number_format($item->reorder_level, 2), '0'), '.') : 'No reorder level set'"/>
    <x-stat icon="warehouse" tone="blue" label="On the shelf" :value="rtrim(rtrim(number_format($onHand, 2), '0'), '.')" :hint="$onHand > $usable ? rtrim(rtrim(number_format($onHand - $usable, 2), '0'), '.').' expired or quarantined' : 'All usable'"/>
    <x-stat icon="banknote" tone="violet" label="Stock value" :value="'₦'.number_format($usable * $item->unit_cost)" :hint="'₦'.number_format($item->unit_cost, 2).' per '.$item->unit"/>
    <x-stat icon="map-pin" tone="teal" label="Shelf location" :value="$item->shelf_location ?? '–'" :hint="$item->track_expiry ? 'Expiry tracked' : 'No expiry tracking'"/>
</section>

<div class="grid gap-6 xl:grid-cols-[1.7fr_1fr]" x-data="{ b: {} }">
    <div class="space-y-6">
        <x-section title="Batches" icon="layers" subtitle="Dispensing uses the earliest expiry first" :padded="false">
            @if($batches->isEmpty())
                <x-empty icon="layers" title="No stock received yet"/>
            @else
                <div class="mt-4 overflow-x-auto"><table class="tbl">
                    <thead><tr><th>Batch</th><th>Expiry</th><th class="text-right">Received</th><th class="text-right">Left</th><th>Supplier</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @foreach($batches as $b)
                        @php($band = $b->expiryBand())
                        <tr class="{{ $b->quantity_remaining <= 0 ? 'opacity-50' : '' }}">
                            <td class="font-mono text-xs font-semibold">{{ $b->batch_no }}</td>
                            <td>@if($b->expires_on)<x-badge :tone="$band === 'expired' || $band === 'd30' ? 'red' : ($band === 'ok' ? 'slate' : 'amber')">{{ $b->expires_on->format('d M Y') }}</x-badge>@else–@endif</td>
                            <td class="text-right tabular-nums text-slate-500">{{ rtrim(rtrim(number_format($b->quantity_received, 2), '0'), '.') }}</td>
                            <td class="text-right font-semibold tabular-nums">{{ rtrim(rtrim(number_format($b->quantity_remaining, 2), '0'), '.') }}</td>
                            <td class="text-slate-600">{{ $b->supplier?->name ?? '–' }}</td>
                            <td>@if($b->quantity_remaining <= 0)<x-badge>Used up</x-badge>@elseif($b->isExpired())<x-badge tone="red" dot>Expired · blocked</x-badge>@elseif($b->is_quarantined)<x-badge tone="amber" dot>Quarantined</x-badge>@else<x-badge tone="green" dot>Usable</x-badge>@endif</td>
                            <td class="text-right">@if($canAdjust && $b->quantity_remaining > 0)<x-btn size="xs" variant="secondary" @click="b = { id: {{ $b->id }}, no: '{{ $b->batch_no }}', left: {{ $b->quantity_remaining }} }; $dispatch('open-modal', 'adjust')">Adjust</x-btn>@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
            @endif
        </x-section>

        <x-section title="Recent movements" icon="arrow-left-right" :padded="false">
            <div class="mt-4 overflow-x-auto"><table class="tbl tbl-compact">
                <thead><tr><th>When</th><th>Type</th><th class="text-right">Qty</th><th class="text-right">Balance</th><th>Batch</th><th>Reason</th><th>By</th></tr></thead>
                <tbody>
                @forelse($movements as $m)
                    <tr>
                        <td class="whitespace-nowrap text-slate-600">{{ $m->created_at->format('d M, H:i') }}</td>
                        <td><x-badge :tone="$m->quantity > 0 ? 'green' : 'slate'">{{ \App\Support\Lists::movementTypes()[$m->type] ?? $m->type }}</x-badge></td>
                        <td class="text-right font-semibold tabular-nums {{ $m->quantity > 0 ? 'text-emerald-600' : 'text-slate-700' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($m->quantity, 2), '0'), '.') }}</td>
                        <td class="text-right tabular-nums text-slate-500">{{ rtrim(rtrim(number_format($m->balance_after ?? 0, 2), '0'), '.') }}</td>
                        <td class="font-mono text-xs">{{ $m->batch?->batch_no ?? '–' }}</td>
                        <td class="max-w-[16rem] truncate text-slate-600">{{ $m->reason ?? '–' }}</td>
                        <td class="text-slate-500">{{ $m->user?->name }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty icon="arrow-left-right" title="No movements yet"/></td></tr>
                @endforelse
                </tbody>
            </table></div>
        </x-section>
    </div>

    <div class="space-y-6">
        <x-section title="Use over six months" icon="trending-down"><x-chart :spec="$chart" height="h-56" empty="Not dispensed in the last six months."/></x-section>
        <x-section title="Details" icon="info">
            <dl class="space-y-2.5 text-sm">
                @foreach([['Form', ucfirst($item->form ?? '–')], ['Strength', $item->strength ?? '–'], ['Stock unit', $item->unit], ['Drug class', $item->drug_class ?? '–'], ['Active ingredient', $item->strength_mg ? $item->strength_mg.' mg per '.$item->unit : '–'], ['Max single dose', $item->max_single_mg_per_kg ? $item->max_single_mg_per_kg.' mg/kg' : '–'], ['Max daily dose', $item->max_daily_mg_per_kg ? $item->max_daily_mg_per_kg.' mg/kg/day' : '–']] as [$k, $v])
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">{{ $k }}</dt><dd class="text-right font-medium text-slate-800">{{ $v }}</dd></div>
                @endforeach
            </dl>
        </x-section>
    </div>

    @if($canAdjust)
    <x-modal name="adjust" title="Adjust stock" icon="sliders-horizontal">
        <form method="POST" :action="'{{ url('pharmacy/batches') }}/' + b.id + '/adjust'" class="space-y-4" x-data="{ type: 'damaged' }">
            @csrf <input type="hidden" name="_modal" value="adjust">
            <p class="rounded-xl bg-slate-50 px-3.5 py-2.5 text-sm text-slate-600">Batch <b class="font-mono" x-text="b.no"></b> · <b x-text="b.left"></b> {{ $item->unit }} left</p>
            <x-field label="What happened" name="type" type="select" :options="['damaged' => 'Damaged / spilled', 'expired' => 'Expired: write off', 'returned' => 'Returned to supplier', 'transferred' => 'Transferred (e.g. to a first-aid kit)', 'adjusted' => 'Correction']" x-model="type" required/>
            <div x-show="type === 'adjusted'" x-cloak><x-field label="Correction" name="direction" type="select" :options="['out' => 'Remove from stock', 'in' => 'Add to stock']"/></div>
            <x-field label="Quantity" name="quantity" type="number" step="0.01" min="0.01" required/>
            <x-field label="Reason" name="reason" required placeholder="Required for the audit trail"/>
            <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="save">Save adjustment</x-btn></div>
        </form>
    </x-modal>
    @endif
</div>
@endsection
