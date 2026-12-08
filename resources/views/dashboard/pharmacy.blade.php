@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
@php
    $actions = collect([
        ['label' => 'Receive stock', 'url' => route('receipts.create'), 'icon' => 'package-plus', 'perm' => 'pharmacy.receive'],
        ['label' => 'Dispensing queue', 'url' => route('prescriptions.index'), 'icon' => 'pill', 'perm' => 'pharmacy.dispense'],
        ['label' => 'Stock-take', 'url' => route('stocktakes.index'), 'icon' => 'clipboard-check', 'perm' => 'pharmacy.stocktake'],
    ])->filter(fn ($a) => $user->can($a['perm']))->values()->all();
@endphp
@include('dashboard._header', ['actions' => $actions, 'subtitle' => 'Stock, expiry and dispensing at a glance.'])

<section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6" aria-label="Pharmacy">
    <x-stat icon="package" tone="blue" label="Items in catalogue" :value="$stats['items']" :hint="$drugCount.' drugs'" :href="route('items.index')"/>
    <x-stat icon="package-minus" tone="amber" label="Below reorder level" :value="$stats['low']" :hint="$stats['out'].' out of stock'" :href="route('items.index', ['stock' => 'low'])" :pulse="$stats['low'] > 0"/>
    <x-stat icon="hourglass" tone="rose" label="Expiring in 30 days" :value="$stats['expiring']" hint="Batches with stock" :href="route('batches.index', ['band' => 'd30'])"/>
    <x-stat icon="calendar-x" tone="red" label="Expired, still on shelf" :value="$stats['expired']" hint="Blocked from dispensing" :href="route('batches.index', ['band' => 'expired'])" :pulse="$stats['expired'] > 0"/>
    <x-stat icon="clipboard-list" tone="violet" label="Prescriptions waiting" :value="$stats['pending_rx']" hint="To be dispensed" :href="route('prescriptions.index')"/>
    <x-stat icon="banknote" tone="green" label="Stock value" :value="'₦'.number_format($stats['value'])" hint="At cost price"/>
</section>

<div class="mt-6 grid gap-6 xl:grid-cols-[1.75fr_1fr]">
    <x-card>
        <h3 class="text-base font-semibold text-slate-900">Most dispensed</h3>
        <p class="mb-4 text-sm text-slate-500">Quantity dispensed in the last 30 days</p>
        <x-chart :spec="$topChart" height="h-80" empty="Nothing dispensed in the last 30 days."/>
    </x-card>
    @include('dashboard._alerts')
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-3">
    <x-card>
        <h3 class="mb-3 text-base font-semibold text-slate-900">Running low</h3>
        @if($lowItems->isEmpty())
            <x-empty icon="package-check" title="Everything is above its reorder level"/>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach($lowItems as $i)
                    <li class="flex items-center gap-3 py-2.5">
                        <a href="{{ route('items.show', $i) }}" class="min-w-0 flex-1"><p class="truncate text-sm font-semibold text-slate-800 hover:text-brand-600">{{ $i->display_name }}</p><p class="text-xs text-slate-500">Reorder at {{ rtrim(rtrim(number_format($i->reorder_level, 2), '0'), '.') }}</p></a>
                        <b class="text-sm tabular-nums {{ $i->usableQty() <= 0 ? 'text-red-600' : 'text-amber-600' }}">{{ rtrim(rtrim(number_format($i->usableQty(), 2), '0'), '.') }}</b>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>

    <x-card>
        <h3 class="mb-3 text-base font-semibold text-slate-900">Expiring soon</h3>
        @if($expiringBatches->isEmpty())
            <x-empty icon="calendar-check" title="No batches expire within 90 days"/>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach($expiringBatches as $b)
                    @php($d = $b->daysToExpiry())
                    <li class="flex items-center gap-3 py-2.5">
                        <div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold text-slate-800">{{ $b->item->display_name }}</p><p class="text-xs text-slate-500">Batch {{ $b->batch_no }} · {{ rtrim(rtrim(number_format($b->quantity_remaining, 2), '0'), '.') }} left</p></div>
                        <x-badge :tone="$d < 0 ? 'red' : ($d <= 30 ? 'red' : 'amber')">{{ $d < 0 ? 'Expired' : $b->expires_on->format('d M Y') }}</x-badge>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>

    <x-card>
        <h3 class="mb-3 text-base font-semibold text-slate-900">Recent movements</h3>
        <ul class="divide-y divide-slate-100">
            @forelse($recentMovements as $m)
                <li class="flex items-center gap-3 py-2.5">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $m->quantity > 0 ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-500' }}"><x-icon :name="$m->quantity > 0 ? 'arrow-down-to-line' : 'arrow-up-from-line'" class="h-4 w-4"/></span>
                    <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium text-slate-800">{{ $m->item->display_name }}</p><p class="text-xs text-slate-500">{{ ucfirst($m->type) }} · {{ $m->created_at->diffForHumans() }}</p></div>
                    <b class="text-sm tabular-nums {{ $m->quantity > 0 ? 'text-emerald-600' : 'text-slate-700' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($m->quantity, 2), '0'), '.') }}</b>
                </li>
            @empty
                <x-empty icon="arrow-left-right" title="No movements yet"/>
            @endforelse
        </ul>
    </x-card>
</div>
@endsection
