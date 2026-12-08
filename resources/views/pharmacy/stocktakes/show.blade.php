@extends('layouts.app')
@section('title', $stocktake->reference)

@section('content')
@php($final = $stocktake->isFinal())
<x-page-header :title="$stocktake->title" :subtitle="$stocktake->reference.' · counted '.$stocktake->counted_on->format('d M Y').($final ? ' · finalised by '.$stocktake->finaliser?->name : '')" :back="[route('stocktakes.index'), 'All stock-takes']">
    <x-btn variant="secondary" icon="printer" onclick="window.print()">Print</x-btn>
</x-page-header>

<section class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat icon="list-checks" tone="blue" label="Counted" :value="$progress['counted'].' / '.$progress['total']"/>
    <x-stat icon="scale" tone="amber" label="Lines with variance" :value="$varianceCount"/>
    <x-stat icon="trending-down" tone="rose" label="Shortage value" :value="'₦'.number_format($shortage)"/>
    <x-stat icon="trending-up" tone="green" label="Surplus value" :value="'₦'.number_format($surplus)"/>
</section>

<form method="POST" action="{{ route('stocktakes.update', $stocktake) }}">
    @csrf @method('PUT')
    <x-card :padded="false">
        <div class="overflow-x-auto"><table class="tbl tbl-compact">
            <thead><tr><th>Item</th><th>Batch</th><th>Expiry</th><th class="text-right">System</th><th class="w-32 text-right">Counted</th><th class="text-right">Variance</th><th class="text-right">Value</th><th>Note</th></tr></thead>
            <tbody>
            @foreach($lines as $l)
                @php($v = $l->counted_qty === null ? null : $l->counted_qty - $l->system_qty)
                <tr class="{{ $v !== null && abs($v) > 0.0001 ? ($v < 0 ? 'bg-red-50/50' : 'bg-emerald-50/50') : '' }}">
                    <td class="font-semibold text-slate-800">{{ $l->item->display_name }}</td>
                    <td class="font-mono text-xs">{{ $l->batch?->batch_no }}</td>
                    <td>{{ $l->batch?->expires_on?->format('M Y') ?? '–' }}</td>
                    <td class="text-right tabular-nums text-slate-600">{{ rtrim(rtrim(number_format($l->system_qty, 2), '0'), '.') }}</td>
                    <td class="text-right">@if($final)<b class="tabular-nums">{{ $l->counted_qty === null ? '–' : rtrim(rtrim(number_format($l->counted_qty, 2), '0'), '.') }}</b>@else<input type="number" step="0.01" min="0" name="counts[{{ $l->id }}]" value="{{ $l->counted_qty }}" class="input !w-28 !py-1.5 text-right tabular-nums" placeholder="–">@endif</td>
                    <td class="text-right font-semibold tabular-nums {{ $v === null ? 'text-slate-300' : ($v < 0 ? 'text-red-600' : ($v > 0 ? 'text-emerald-600' : 'text-slate-400')) }}">{{ $v === null ? '–' : ($v > 0 ? '+' : '').rtrim(rtrim(number_format($v, 2), '0'), '.') }}</td>
                    <td class="text-right tabular-nums text-slate-500">{{ $v === null ? '' : '₦'.number_format(abs($v) * $l->unit_cost) }}</td>
                    <td>@if($final){{ $l->note }}@else<input name="notes[{{ $l->id }}]" value="{{ $l->note }}" class="input !py-1.5" placeholder="Reason for variance"> @endif</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    </x-card>

    @unless($final)
    <div class="no-print sticky bottom-4 mt-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-white p-4 shadow-pop">
        <p class="text-sm text-slate-500">Save as you go. Finalising posts every variance as a stock adjustment and locks this count.</p>
        <div class="flex gap-2">
            <x-btn type="submit" variant="secondary" icon="save">Save counts</x-btn>
            <x-btn type="submit" icon="check" formaction="{{ route('stocktakes.finalise', $stocktake) }}" data-confirm="Finalise this stock-take? Your counts are saved and every variance is posted as a stock adjustment. The count is then locked." data-confirm-label="Finalise" data-confirm-tone="primary" data-keep>Save and finalise</x-btn>
        </div>
    </div>
    @endunless
</form>
@endsection
