@extends('layouts.app')
@section('title', $kit->name)

@section('content')
<x-page-header :title="$kit->name" :subtitle="$kit->location.($kit->custodian ? ' · '.$kit->custodian : '')" :back="[route('kits.index'), 'All kits']"/>

<div class="grid gap-6 xl:grid-cols-[1.7fr_1fr]">
    <form method="POST" action="{{ route('kits.restock', $kit) }}">@csrf
        <x-card :padded="false">
            <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-semibold text-slate-900">Check and restock</h3><p class="text-sm text-slate-500">Enter what is in the box now and the earliest expiry date. Saving records a check.</p></div>
            <div class="overflow-x-auto"><table class="tbl tbl-compact">
                <thead><tr><th>Item</th><th class="text-right">Should have</th><th class="w-28">In box now</th><th class="w-40">Expires</th><th></th></tr></thead>
                <tbody>
                @foreach($kit->items as $i)
                    @php($short = $i->current_qty < $i->expected_qty)
                    @php($expired = $i->expires_on && $i->expires_on->lte(today()->addDays(60)))
                    <tr><td class="font-medium text-slate-800">{{ $i->name }}</td><td class="text-right tabular-nums text-slate-500">{{ $i->expected_qty }}</td>
                        <td><input type="number" min="0" name="qty[{{ $i->id }}]" value="{{ $i->current_qty }}" class="input !py-1.5 tabular-nums {{ $short ? '!border-amber-400' : '' }}"></td>
                        <td><input type="date" name="expires[{{ $i->id }}]" value="{{ $i->expires_on?->format('Y-m-d') }}" class="input !py-1.5 {{ $expired ? '!border-red-400' : '' }}"></td>
                        <td>@if($short)<x-badge tone="amber">Short by {{ $i->expected_qty - $i->current_qty }}</x-badge>@endif @if($expired)<x-badge tone="red">{{ $i->expires_on->isPast() ? 'Expired' : 'Expires soon' }}</x-badge>@endif</td></tr>
                @endforeach
                </tbody>
            </table></div>
            <div class="flex flex-wrap items-end gap-3 border-t border-slate-100 p-5"><div class="min-w-[14rem] flex-1"><x-field label="Notes" name="notes" placeholder="Replaced bandages and gloves"/></div><x-btn type="submit" icon="check">Save check</x-btn></div>
        </x-card>
    </form>

    <div class="space-y-6">
        <x-section title="Details" icon="pencil">
            <form method="POST" action="{{ route('kits.update', $kit) }}" class="space-y-3">@csrf @method('PUT')
                <x-field label="Name" name="name" :value="$kit->name" required/><x-field label="Location" name="location" :value="$kit->location" required/><x-field label="Custodian" name="custodian" :value="$kit->custodian"/>
                <div class="grid grid-cols-3 gap-3 border-t border-slate-100 pt-3"><x-field class="col-span-2" label="Add an item" name="new_item" placeholder="Burn gel"/><x-field label="Should have" name="new_expected" type="number" min="1"/></div>
                <x-btn type="submit" variant="secondary" icon="save">Save</x-btn>
            </form>
        </x-section>
        <x-section title="Check history" icon="history">
            @forelse($kit->restocks->take(8) as $r)<div class="mb-2 border-b border-slate-100 pb-2 text-sm last:border-0"><p class="font-medium text-slate-800">{{ $r->restocked_on->format('d M Y') }} <span class="font-normal text-slate-500">· {{ $r->restocker?->name }}</span></p>@if($r->notes)<p class="whitespace-pre-line text-xs text-slate-500">{{ $r->notes }}</p>@endif</div>@empty<p class="text-sm text-slate-500">Never checked.</p>@endforelse
        </x-section>
    </div>
</div>
@endsection
