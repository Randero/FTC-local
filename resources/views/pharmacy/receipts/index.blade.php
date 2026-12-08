@extends('layouts.app')
@section('title', 'Stock received')

@section('content')
<x-page-header title="Goods received" subtitle="Purchase history: every delivery with supplier, invoice and value.">
    @can('pharmacy.receive')<x-btn :href="route('receipts.create')" icon="package-plus">Receive stock</x-btn>@endcan
</x-page-header>
<x-card :padded="false">
    @if($receipts->isEmpty())
        <x-empty icon="truck" title="No deliveries recorded yet"/>
    @else
        <div class="overflow-x-auto"><table class="tbl">
            <thead><tr><th>Receipt</th><th>Date</th><th>Supplier</th><th>Invoice</th><th class="text-right">Lines</th><th class="text-right">Value</th><th>Received by</th><th></th></tr></thead>
            <tbody>
            @foreach($receipts as $r)
                <tr>
                    <td class="font-mono text-xs font-semibold">{{ $r->receipt_no }}</td><td>{{ $r->received_on->format('d M Y') }}</td><td>{{ $r->supplier?->name ?? '–' }}</td><td>{{ $r->invoice_no ?? '–' }}</td>
                    <td class="text-right tabular-nums">{{ $r->batches_count }}</td><td class="text-right font-semibold tabular-nums">₦{{ number_format($r->total_cost) }}</td><td class="text-slate-600">{{ $r->receiver?->name }}</td>
                    <td class="text-right"><x-btn :href="route('receipts.show', $r)" size="xs" variant="soft">Open</x-btn></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        {{ $receipts->links() }}
    @endif
</x-card>
@endsection
