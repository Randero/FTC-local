@extends('layouts.app')
@section('title', $supplier->name)

@section('content')
<x-page-header :title="$supplier->name" :subtitle="collect([$supplier->contact_person, $supplier->phone, $supplier->email])->filter()->implode(' · ')" :back="[route('suppliers.index'), 'All suppliers']">
    <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}" data-confirm="Archive this supplier? Purchase history is kept." data-confirm-label="Archive">@csrf @method('DELETE')<x-btn type="submit" variant="ghost" icon="archive" class="text-red-600">Archive</x-btn></form>
</x-page-header>

<div class="grid gap-6 lg:grid-cols-[1fr_1.6fr]">
    <x-section title="Details" icon="pencil">
        <form method="POST" action="{{ route('suppliers.update', $supplier) }}" class="space-y-4">@csrf @method('PUT')
            <x-field label="Name" name="name" :value="$supplier->name" required/><x-field label="Contact person" name="contact_person" :value="$supplier->contact_person"/>
            <div class="grid grid-cols-2 gap-4"><x-field label="Phone" name="phone" :value="$supplier->phone"/><x-field label="Email" name="email" type="email" :value="$supplier->email"/></div>
            <x-field label="Address" name="address" type="textarea" :rows="2" :value="$supplier->address"/>
            <x-field label="Active supplier" name="is_active" type="checkbox" :value="$supplier->is_active"/>
            <x-btn type="submit" icon="save">Save</x-btn>
        </form>
    </x-section>
    <x-card :padded="false">
        <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-semibold text-slate-900">Purchase history</h3></div>
        @if($receipts->isEmpty())<x-empty icon="truck" title="No deliveries from this supplier"/>@else
        <table class="tbl"><thead><tr><th>Receipt</th><th>Date</th><th>Invoice</th><th class="text-right">Lines</th><th class="text-right">Value</th><th></th></tr></thead>
            <tbody>@foreach($receipts as $r)<tr><td class="font-mono text-xs font-semibold">{{ $r->receipt_no }}</td><td>{{ $r->received_on->format('d M Y') }}</td><td>{{ $r->invoice_no ?? '–' }}</td><td class="text-right tabular-nums">{{ $r->batches_count }}</td><td class="text-right font-semibold tabular-nums">₦{{ number_format($r->total_cost) }}</td><td class="text-right"><x-btn :href="route('receipts.show', $r)" size="xs" variant="soft">Open</x-btn></td></tr>@endforeach</tbody></table>
        {{ $receipts->links() }}@endif
    </x-card>
</div>
@endsection
