@extends('layouts.app')
@section('title', $receipt->receipt_no)

@section('content')
<x-page-header :title="$receipt->receipt_no" :subtitle="'Received '.$receipt->received_on->format('d F Y').' from '.($receipt->supplier?->name ?? 'unknown supplier')" :back="[route('receipts.index'), 'Goods received']">
    <x-btn variant="secondary" icon="printer" onclick="window.print()">Print</x-btn>
</x-page-header>

<x-card :padded="false">
    <div class="grid gap-4 border-b border-slate-100 p-5 sm:grid-cols-4 text-sm">
        <div><p class="text-xs text-slate-400">Supplier</p><p class="font-medium text-slate-800">{{ $receipt->supplier?->name ?? '–' }}</p></div>
        <div><p class="text-xs text-slate-400">Invoice</p><p class="font-medium text-slate-800">{{ $receipt->invoice_no ?? '–' }}</p></div>
        <div><p class="text-xs text-slate-400">Received by</p><p class="font-medium text-slate-800">{{ $receipt->receiver?->name }}</p></div>
        <div><p class="text-xs text-slate-400">Total value</p><p class="text-lg font-bold tabular-nums text-slate-900">₦{{ number_format($receipt->total_cost) }}</p></div>
    </div>
    <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>Item</th><th>Batch</th><th>Manufactured</th><th>Expires</th><th class="text-right">Quantity</th><th class="text-right">Unit cost</th><th class="text-right">Line total</th></tr></thead>
        <tbody>
        @foreach($receipt->batches as $b)
            <tr><td class="font-semibold text-slate-800">{{ $b->item->display_name }}</td><td class="font-mono text-xs">{{ $b->batch_no }}</td><td>{{ $b->manufactured_on?->format('M Y') ?? '–' }}</td><td>{{ $b->expires_on?->format('d M Y') ?? '–' }}</td>
                <td class="text-right tabular-nums">{{ rtrim(rtrim(number_format($b->quantity_received, 2), '0'), '.') }} {{ $b->item->unit }}</td><td class="text-right tabular-nums">₦{{ number_format($b->unit_cost, 2) }}</td><td class="text-right font-semibold tabular-nums">₦{{ number_format($b->quantity_received * $b->unit_cost) }}</td></tr>
        @endforeach
        </tbody>
    </table></div>
    @if($receipt->notes)<p class="border-t border-slate-100 px-5 py-4 text-sm text-slate-600"><b>Notes:</b> {{ $receipt->notes }}</p>@endif
</x-card>
@endsection
