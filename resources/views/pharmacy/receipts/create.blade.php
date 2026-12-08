@extends('layouts.app')
@section('title', 'Receive stock')

@section('content')
<x-page-header title="Receive stock" subtitle="Record a delivery: supplier, invoice, then each item with its batch number and expiry date." :back="[route('items.index'), 'Stock overview']"/>

@php($oldLines = old('lines', []))
<form method="POST" action="{{ route('receipts.store') }}" x-data="receiveForm({ items: @js($items), lines: @js($oldLines), preselect: @js($preselect) })" class="space-y-6">
    @csrf
    <x-section title="Delivery" icon="truck">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-field label="Supplier" name="supplier_id" type="select" :options="$suppliers" optionsPlaceholder="Choose…"/>
            <x-field label="Invoice / delivery note no." name="invoice_no"/>
            <x-field label="Date received" name="received_on" type="date" :value="today()->toDateString()" :max="today()->toDateString()" required/>
            <x-field label="Notes" name="notes"/>
        </div>
    </x-section>

    <x-section title="Items received" icon="package-plus" :padded="false">
        <div class="mt-4 overflow-x-auto">
            <table class="tbl tbl-compact min-w-[56rem]">
                <thead><tr><th class="w-[26%]">Item</th><th>Batch no.</th><th>Manufactured</th><th>Expires</th><th class="w-24">Quantity</th><th class="w-28">Unit cost ₦</th><th class="w-28 text-right">Line total</th><th class="w-10"></th></tr></thead>
                <tbody>
                <template x-for="(l, i) in lines" :key="l.key">
                    <tr class="align-top">
                        <td>
                            <select :name="`lines[${i}][item_id]`" x-model="l.item_id" @change="picked(l)" class="input" required><option value="">Choose item…</option>
                                <template x-for="it in items" :key="it.id"><option :value="it.id" x-text="it.name" :selected="it.id == l.item_id"></option></template></select>
                            <p class="mt-1 text-[0.7rem] text-slate-400" x-show="unit(l)" x-text="'Counted in ' + unit(l)"></p>
                        </td>
                        <td><input :name="`lines[${i}][batch_no]`" x-model="l.batch_no" class="input font-mono" required></td>
                        <td><input type="date" :name="`lines[${i}][manufactured_on]`" x-model="l.manufactured_on" class="input"></td>
                        <td><input type="date" :name="`lines[${i}][expires_on]`" x-model="l.expires_on" :required="needsExpiry(l)" :min="new Date().toISOString().slice(0, 10)" class="input"><p class="mt-1 text-[0.7rem] text-slate-400" x-show="needsExpiry(l)">Required for this item</p></td>
                        <td><input type="number" step="0.01" min="0.01" :name="`lines[${i}][quantity]`" x-model.number="l.quantity" class="input tabular-nums" required></td>
                        <td><input type="number" step="0.01" min="0" :name="`lines[${i}][unit_cost]`" x-model.number="l.unit_cost" class="input tabular-nums"></td>
                        <td class="text-right font-semibold tabular-nums text-slate-700" x-text="'₦' + ((l.quantity || 0) * (l.unit_cost || 0)).toLocaleString()"></td>
                        <td><button type="button" @click="remove(i)" class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Remove line"><x-icon name="trash-2" class="h-4 w-4"/></button></td>
                    </tr>
                </template>
                </tbody>
            </table>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4">
            <x-btn variant="secondary" icon="plus" @click="add()">Add another item</x-btn>
            <p class="text-sm text-slate-500">Total value <b class="ml-1 text-lg tabular-nums text-slate-900" x-text="'₦' + total().toLocaleString()"></b></p>
        </div>
    </x-section>

    <div class="flex justify-end gap-3"><x-btn :href="route('items.index')" variant="secondary">Cancel</x-btn><x-btn type="submit" icon="check">Receive stock</x-btn></div>
</form>

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('receiveForm', ({ items, lines, preselect }) => ({
            items, lines: [], n: 0,
            init() {
                (lines.length ? lines : [{ item_id: preselect || '' }]).forEach((l) => this.add(l));
                this.lines.forEach((l) => l.item_id && !l.unit_cost && this.picked(l));
            },
            add(l = {}) { this.lines.push({ key: ++this.n, item_id: l.item_id || '', batch_no: l.batch_no || '', manufactured_on: l.manufactured_on || '', expires_on: l.expires_on || '', quantity: l.quantity || '', unit_cost: l.unit_cost ?? '' }); },
            remove(i) { if (this.lines.length > 1) this.lines.splice(i, 1); },
            find(l) { return this.items.find((x) => x.id == l.item_id); },
            unit(l) { return this.find(l)?.unit; },
            needsExpiry(l) { return !!this.find(l)?.expiry; },
            picked(l) { const it = this.find(l); if (it && (l.unit_cost === '' || l.unit_cost === undefined)) l.unit_cost = it.cost; },
            total() { return this.lines.reduce((s, l) => s + (l.quantity || 0) * (l.unit_cost || 0), 0); },
        }));
    });
</script>
@endpush
@endsection
