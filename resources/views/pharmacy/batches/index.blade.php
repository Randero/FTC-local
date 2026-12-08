@extends('layouts.app')
@section('title', 'Batches and expiry')

@section('content')
<x-page-header title="Batches and expiry" subtitle="Every batch on the shelf. Expired and quarantined batches are blocked from dispensing.">
    @can('pharmacy.adjust')
        @if($expiredCount)
            <form method="POST" action="{{ route('batches.write-off') }}" data-confirm="Write off all {{ $expiredCount }} expired batches? Their stock is removed and recorded as expired." data-confirm-label="Write off">@csrf<x-btn type="submit" variant="danger" icon="trash-2">Write off {{ $expiredCount }} expired</x-btn></form>
        @endif
    @endcan
</x-page-header>

<div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
    @php($tabs = ['' => 'All'] + ['expired' => 'Expired'] + collect($days)->sort()->mapWithKeys(fn ($d) => ['d'.$d => 'Within '.$d.' days'])->all() + ['quarantined' => 'Quarantined'])
    @foreach($tabs as $k => $l)
        <a href="{{ route('batches.index', array_filter(['band' => $k, 'q' => request('q')])) }}" class="rounded-full px-3.5 py-1.5 font-medium transition {{ (string) $band === (string) $k ? 'bg-brand-600 text-white shadow-brand' : 'bg-white text-slate-600 shadow-card hover:text-slate-900' }}">{{ $l }}</a>
    @endforeach
    <form method="GET" class="ml-auto"><input type="hidden" name="band" value="{{ $band }}"><div class="relative"><x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"/><input name="q" value="{{ request('q') }}" placeholder="Item or batch no." class="input !w-56 !py-2 !pl-9"></div></form>
</div>

<x-card :padded="false">
    @if($batches->isEmpty())
        <x-empty icon="calendar-check" title="No batches in this view"/>
    @else
        <div class="overflow-x-auto"><table class="tbl">
            <thead><tr><th>Item</th><th>Batch</th><th>Expires</th><th class="text-right">Left</th><th class="text-right">Value</th><th>Supplier</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach($batches as $b)
                @php($d = $b->daysToExpiry())
                <tr>
                    <td><a href="{{ route('items.show', $b->item_id) }}" class="font-semibold text-slate-800 hover:text-brand-600">{{ $b->item->display_name }}</a></td>
                    <td class="font-mono text-xs">{{ $b->batch_no }}</td>
                    <td>@if($b->expires_on)<x-badge :tone="$d < 0 || $d <= 30 ? 'red' : ($d <= 90 ? 'amber' : 'slate')">{{ $b->expires_on->format('d M Y') }}</x-badge> <span class="ml-1 text-xs text-slate-400">{{ $d < 0 ? abs($d).' days ago' : 'in '.$d.' days' }}</span>@else<span class="text-slate-400">No expiry</span>@endif</td>
                    <td class="text-right font-semibold tabular-nums">{{ rtrim(rtrim(number_format($b->quantity_remaining, 2), '0'), '.') }} <span class="text-xs font-normal text-slate-400">{{ $b->item->unit }}</span></td>
                    <td class="text-right tabular-nums text-slate-600">₦{{ number_format($b->quantity_remaining * $b->unit_cost) }}</td>
                    <td class="text-slate-600">{{ $b->supplier?->name ?? '–' }}</td>
                    <td>@if($b->isExpired())<x-badge tone="red" dot>Expired · blocked</x-badge>@elseif($b->is_quarantined)<x-badge tone="amber" dot>Quarantined</x-badge>@else<x-badge tone="green" dot>Usable</x-badge>@endif</td>
                    <td class="text-right">@can('pharmacy.adjust')<form method="POST" action="{{ route('batches.quarantine', $b) }}">@csrf<x-btn type="submit" size="xs" variant="secondary">{{ $b->is_quarantined ? 'Release' : 'Quarantine' }}</x-btn></form>@endcan</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        {{ $batches->links() }}
    @endif
</x-card>
@endsection
