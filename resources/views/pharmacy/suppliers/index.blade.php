@extends('layouts.app')
@section('title', 'Suppliers')

@section('content')
<x-page-header title="Suppliers" subtitle="Where stock comes from, with purchase history.">
    <x-btn icon="plus" @click="$dispatch('open-modal', 'add-supplier')">Add supplier</x-btn>
</x-page-header>

<x-card :padded="false" x-data="{ s: {} }">
    @if($suppliers->isEmpty())
        <x-empty icon="truck" title="No suppliers yet"/>
    @else
        <div class="overflow-x-auto"><table class="tbl">
            <thead><tr><th>Supplier</th><th>Contact</th><th>Phone / email</th><th class="text-right">Deliveries</th><th class="text-right">Total purchased</th><th></th></tr></thead>
            <tbody>
            @foreach($suppliers as $s)
                <tr><td><a href="{{ route('suppliers.show', $s) }}" class="font-semibold text-slate-800 hover:text-brand-600">{{ $s->name }}</a>@unless($s->is_active)<x-badge>Inactive</x-badge>@endunless</td><td>{{ $s->contact_person ?? '–' }}</td><td class="text-slate-600">{{ $s->phone }}<span class="block text-xs">{{ $s->email }}</span></td>
                    <td class="text-right tabular-nums">{{ $s->receipts_count }}</td><td class="text-right font-semibold tabular-nums">₦{{ number_format($s->spend ?? 0) }}</td>
                    <td class="text-right"><x-btn size="xs" variant="soft" :href="route('suppliers.show', $s)">History</x-btn></td></tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
</x-card>

<x-modal name="add-supplier" title="Add a supplier" icon="truck">
    <form method="POST" action="{{ route('suppliers.store') }}" class="space-y-4">@csrf <input type="hidden" name="_modal" value="add-supplier">
        <x-field label="Name" name="name" required/><x-field label="Contact person" name="contact_person"/>
        <div class="grid grid-cols-2 gap-4"><x-field label="Phone" name="phone" type="tel"/><x-field label="Email" name="email" type="email"/></div>
        <x-field label="Address" name="address" type="textarea" :rows="2"/>
        <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="save">Save supplier</x-btn></div>
    </form>
</x-modal>
@endsection
