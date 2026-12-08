@extends('layouts.app')
@section('title', $requisition->requisition_no)

@section('content')
@php($r = $requisition)
<x-page-header :title="$r->requisition_no" :subtitle="'Requested '.$r->requested_on->format('d F Y').' by '.$r->requester?->name" :back="[route('requisitions.index'), 'All requisitions']">
    <x-badge :tone="\App\Support\Lists::tone($r->status)" dot class="!px-3 !py-1 !text-sm">{{ \App\Support\Lists::requisitionStatuses()[$r->status] }}</x-badge>
    <x-btn variant="secondary" icon="printer" onclick="window.print()">Print</x-btn>
</x-page-header>

<div class="grid gap-6 lg:grid-cols-[1.6fr_1fr]">
    <x-card :padded="false">
        <table class="tbl">
            <thead><tr><th>Item</th><th class="text-right">Quantity</th><th class="text-right">Unit cost</th><th class="text-right">Total</th></tr></thead>
            <tbody>@foreach($r->lines as $l)<tr><td class="font-medium text-slate-800">{{ $l->description }}@if($l->item)<span class="block text-xs text-slate-500">Catalogue: {{ $l->item->unit }}</span>@endif</td><td class="text-right tabular-nums">{{ rtrim(rtrim(number_format($l->quantity, 2), '0'), '.') }}</td><td class="text-right tabular-nums">₦{{ number_format($l->unit_cost, 2) }}</td><td class="text-right font-semibold tabular-nums">₦{{ number_format($l->quantity * $l->unit_cost) }}</td></tr>@endforeach</tbody>
            <tfoot><tr><td colspan="3" class="px-4 py-3 text-right text-sm font-semibold text-slate-500">Estimated total</td><td class="px-4 py-3 text-right text-lg font-bold tabular-nums text-slate-900">₦{{ number_format($r->estimated_total) }}</td></tr></tfoot>
        </table>
    </x-card>

    <div class="space-y-6">
        <x-section title="Request" icon="info">
            <dl class="space-y-2.5 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Needed by</dt><dd class="font-medium text-slate-800">{{ $r->needed_by?->format('d M Y') ?? '–' }}</dd></div>
                <div><dt class="text-slate-500">Justification</dt><dd class="mt-0.5 font-medium text-slate-800">{{ $r->justification ?? '–' }}</dd></div>
                @if($r->decided_at)<div class="border-t border-slate-100 pt-2.5"><dt class="text-slate-500">{{ ucfirst($r->status === 'rejected' ? 'Rejected' : 'Approved') }} by {{ $r->decider?->name }} · {{ $r->decided_at->format('d M Y') }}</dt>@if($r->decision_note)<dd class="mt-0.5 font-medium text-slate-800">{{ $r->decision_note }}</dd>@endif</div>@endif
            </dl>
        </x-section>

        <x-section title="Actions" icon="zap">
            <div class="space-y-3">
                @if($r->status === 'draft')
                    @can('pharmacy.requisitions')<form method="POST" action="{{ route('requisitions.submit', $r) }}">@csrf<x-btn type="submit" icon="send" class="w-full">Submit to the bursar</x-btn></form>@endcan
                @endif
                @if($r->status === 'submitted')
                    @can('pharmacy.approve')
                    <form method="POST" action="{{ route('requisitions.decide', $r) }}" class="space-y-3">@csrf
                        <x-field label="Note (required to reject)" name="decision_note" type="textarea" :rows="2"/>
                        <div class="grid grid-cols-2 gap-2"><x-btn type="submit" name="decision" value="approved" variant="success" icon="check">Approve</x-btn><x-btn type="submit" name="decision" value="rejected" variant="danger" icon="x">Reject</x-btn></div>
                    </form>
                    @else<p class="text-sm text-slate-500">Waiting for the bursar's decision.</p>@endcan
                @endif
                @can('pharmacy.requisitions')
                    @if($r->status === 'approved')<form method="POST" action="{{ route('requisitions.progress', $r) }}">@csrf<input type="hidden" name="to" value="ordered"><x-btn type="submit" icon="shopping-cart" class="w-full">Mark as ordered</x-btn></form>@endif
                    @if(in_array($r->status, ['ordered', 'approved']))<form method="POST" action="{{ route('requisitions.progress', $r) }}">@csrf<input type="hidden" name="to" value="received"><x-btn type="submit" variant="secondary" icon="package-check" class="w-full">Mark as received</x-btn></form>@endif
                    @if(in_array($r->status, ['draft', 'submitted', 'approved']))<form method="POST" action="{{ route('requisitions.progress', $r) }}" data-confirm="Cancel this requisition?" data-confirm-label="Cancel requisition">@csrf<input type="hidden" name="to" value="cancelled"><x-btn type="submit" variant="ghost" class="w-full text-red-600">Cancel requisition</x-btn></form>@endif
                @endcan
                @if(in_array($r->status, ['ordered', 'received']) && auth()->user()->can('pharmacy.receive'))<x-btn :href="route('receipts.create')" variant="soft" icon="package-plus" class="w-full">Record the delivery</x-btn>@endif
            </div>
        </x-section>
    </div>
</div>
@endsection
